<?php

namespace App\Services;

use App\Models\Brand;
use App\Models\Category;
use App\Models\Product;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class ProductCatalogBranchSync
{
    /** @var array<int, string>|null */
    private ?array $productColumns = null;

    /** @var array<string, int|null> */
    private array $categoryIdCache = [];

    /** @var array<string, int|null> */
    private array $brandIdCache = [];

    /**
     * Shared catalog fields only (not branch-local GST / batch / stock / prices).
     *
     * @return array<int, string>
     */
    public static function sharedCatalogKeys(): array
    {
        return [
            'name',
            'name_hindi',
            'description',
            'images',
            'video',
            'unit_id',
            'hsn_code',
            'product_code',
            'barcode',
            'barcode_type',
            'supplier_code',
            'international_code',
            'capacity',
            'voltage',
            'warranty',
            'item_type',
        ];
    }

    /**
     * @return array<int, string>
     */
    private function productColumns(): array
    {
        if ($this->productColumns === null) {
            $this->productColumns = Schema::getColumnListing('products');
        }

        return $this->productColumns;
    }

    /**
     * @param  array<string, mixed>  $payload
     * @return array<string, mixed>
     */
    private function filterExistingColumns(array $payload): array
    {
        $columns = array_flip($this->productColumns());

        return array_filter(
            $payload,
            static fn ($value, $key) => isset($columns[$key]),
            ARRAY_FILTER_USE_BOTH
        );
    }

    private function normalizeComparable($value): string
    {
        if ($value === null) {
            return '';
        }
        if (is_array($value) || is_object($value)) {
            return md5(json_encode($value));
        }

        return mb_strtolower(trim((string) $value));
    }

    private function normalizeImagesValue($images): string
    {
        return Product::normalizeImagesJson($images);
    }

    private function normalizeVideoValue($video): ?string
    {
        $path = Product::normalizeMediaPath($video === null ? null : (string) $video);

        return $path === '' ? null : $path;
    }

    /**
     * @param  array<string, mixed>  $payload
     */
    private function payloadDiffersFromProduct(array $payload, object $other): bool
    {
        foreach ($payload as $key => $value) {
            if ($key === 'updated_at') {
                continue;
            }

            $current = data_get($other, $key);

            if ($key === 'images') {
                $current = $this->normalizeImagesValue($current);
                $value = $this->normalizeImagesValue($value);
            } elseif ($key === 'video') {
                $current = (string) ($this->normalizeVideoValue($current) ?? '');
                $value = (string) ($this->normalizeVideoValue($value) ?? '');
            }

            if ($this->normalizeComparable($current) !== $this->normalizeComparable($value)) {
                return true;
            }
        }

        return false;
    }

    /**
     * Push shared catalog fields from one product to its copies in other branches.
     * Images / video are shared path references (same file for all branches).
     *
     * @param  \Illuminate\Support\Collection<int, Product>|null  $preloadedOthers
     * @return array{updated:int, unchanged:int}
     */
    public function syncOne(Product $product, bool $onlyDifferent = false, $preloadedOthers = null): array
    {
        $sku = trim((string) ($product->SKU ?? ''));
        $barcode = trim((string) ($product->barcode ?? ''));
        if ($sku === '' && $barcode === '') {
            return ['updated' => 0, 'unchanged' => 0];
        }

        $product->loadMissing(['category', 'brand']);

        if ($preloadedOthers !== null) {
            $others = $preloadedOthers;
        } else {
            $others = Product::query()
                ->where('branch_id', '!=', $product->branch_id)
                ->where('isDeleted', 0)
                ->when(
                    $sku !== '',
                    fn ($q) => $q->where('SKU', $sku),
                    fn ($q) => $q->where('barcode', $barcode)
                )
                ->get();
        }

        if ($others->isEmpty()) {
            return ['updated' => 0, 'unchanged' => 0];
        }

        $updated = 0;
        $unchanged = 0;
        $sharedImages = $this->normalizeImagesValue($product->images);
        $sharedVideo = $this->normalizeVideoValue($product->video);

        foreach ($others as $other) {
            $targetBranchId = (int) $other->branch_id;

            $categoryId = $this->resolveCategoryForBranch(
                $product->category_id,
                $targetBranchId,
                $product->category
            );
            if (empty($categoryId)) {
                $categoryId = $other->category_id;
            }

            $brandId = $this->resolveBrandForBranch(
                $product->brand_id,
                $targetBranchId,
                $product->brand
            );
            if ($brandId === null && empty($product->brand_id)) {
                $brandId = null;
            } elseif ($brandId === null) {
                $brandId = $other->brand_id;
            }

            $payload = $this->filterExistingColumns([
                'name' => $product->name,
                'name_hindi' => $product->name_hindi,
                'description' => $product->description,
                'category_id' => $categoryId,
                'brand_id' => $brandId,
                // Same storage path for every branch — do not copy/upload a new file.
                'images' => $sharedImages,
                'video' => $sharedVideo,
                'unit_id' => $product->unit_id,
                'hsn_code' => $product->hsn_code,
                'product_code' => $product->product_code,
                'barcode' => $product->barcode,
                'barcode_type' => $product->barcode_type ?? 'barcode',
                'supplier_code' => $product->supplier_code,
                'international_code' => $product->international_code,
                'capacity' => $product->capacity ?? null,
                'voltage' => $product->voltage ?? null,
                'warranty' => $product->warranty ?? null,
                'item_type' => $product->item_type,
                'updated_at' => now(),
            ]);

            if ($payload === []) {
                continue;
            }

            $newBarcode = trim((string) ($product->barcode ?? ''));
            $oldBarcode = trim((string) ($other->barcode ?? ''));
            if (
                $newBarcode !== ''
                && $newBarcode !== $oldBarcode
                && array_key_exists('barcode', $payload)
            ) {
                $barcodeTaken = Product::query()
                    ->where('branch_id', $targetBranchId)
                    ->where('isDeleted', 0)
                    ->where('id', '!=', $other->id)
                    ->where('barcode', $newBarcode)
                    ->exists();
                if ($barcodeTaken) {
                    unset($payload['barcode']);
                }
            }

            if ($onlyDifferent && ! $this->payloadDiffersFromProduct($payload, $other)) {
                $unchanged++;
                continue;
            }

            DB::table('products')->where('id', $other->id)->update($payload);
            $updated++;
        }

        return ['updated' => $updated, 'unchanged' => $unchanged];
    }

    /**
     * Process a small chunk to avoid gateway timeouts.
     *
     * @return array{
     *   done:bool,
     *   after_id:int,
     *   processed:int,
     *   updated_copies:int,
     *   unchanged:int,
     *   skipped:int,
     *   failed:int,
     *   total:int,
     *   remaining:int
     * }
     */
    public function syncChunk(
        int $sourceBranchId,
        int $afterId = 0,
        int $limit = 80,
        bool $onlyDifferent = true
    ): array {
        $limit = max(10, min(150, $limit));

        // Count once per run (first chunk). Later chunks skip this expensive scan.
        $total = $afterId <= 0
            ? Product::query()
                ->where('branch_id', $sourceBranchId)
                ->where('isDeleted', 0)
                ->count()
            : 0;

        $sources = Product::query()
            ->where('branch_id', $sourceBranchId)
            ->where('isDeleted', 0)
            ->where('id', '>', $afterId)
            ->with(['category', 'brand'])
            ->orderBy('id')
            ->limit($limit)
            ->get();

        $skus = $sources
            ->map(fn (Product $p) => trim((string) ($p->SKU ?? '')))
            ->filter()
            ->unique()
            ->values()
            ->all();

        $barcodes = $sources
            ->filter(fn (Product $p) => trim((string) ($p->SKU ?? '')) === '')
            ->map(fn (Product $p) => trim((string) ($p->barcode ?? '')))
            ->filter()
            ->unique()
            ->values()
            ->all();

        $othersBySku = collect();
        $othersByBarcode = collect();

        if ($skus !== []) {
            $othersBySku = Product::query()
                ->where('branch_id', '!=', $sourceBranchId)
                ->where('isDeleted', 0)
                ->whereIn('SKU', $skus)
                ->get()
                ->groupBy(fn (Product $p) => trim((string) $p->SKU));
        }

        if ($barcodes !== []) {
            $othersByBarcode = Product::query()
                ->where('branch_id', '!=', $sourceBranchId)
                ->where('isDeleted', 0)
                ->whereIn('barcode', $barcodes)
                ->get()
                ->groupBy(fn (Product $p) => trim((string) $p->barcode));
        }

        $lastId = $afterId;
        $processed = 0;
        $updated = 0;
        $unchanged = 0;
        $skipped = 0;
        $failed = 0;

        foreach ($sources as $product) {
            $lastId = (int) $product->id;
            $processed++;

            $sku = trim((string) ($product->SKU ?? ''));
            $barcode = trim((string) ($product->barcode ?? ''));
            if ($sku === '' && $barcode === '') {
                $skipped++;
                continue;
            }

            try {
                $preloaded = $sku !== ''
                    ? ($othersBySku->get($sku) ?? collect())
                    : ($othersByBarcode->get($barcode) ?? collect());

                $result = $this->syncOne($product, $onlyDifferent, $preloaded);
                $updated += (int) ($result['updated'] ?? 0);
                $unchanged += (int) ($result['unchanged'] ?? 0);
            } catch (\Throwable $e) {
                $failed++;
                report($e);
            }
        }

        $done = $sources->count() < $limit;

        return [
            'done' => $done,
            'after_id' => $lastId,
            'processed' => $processed,
            'updated_copies' => $updated,
            'unchanged' => $unchanged,
            'skipped' => $skipped,
            'failed' => $failed,
            'total' => $total,
            'remaining' => 0,
        ];
    }

    /**
     * @return array{sources:int, updated_copies:int, skipped:int, failed:int, unchanged:int}
     */
    public function syncAllFromBranch(int $sourceBranchId, bool $onlyDifferent = false): array
    {
        $afterId = 0;
        $sources = 0;
        $updated = 0;
        $unchanged = 0;
        $skipped = 0;
        $failed = 0;

        do {
            $chunk = $this->syncChunk($sourceBranchId, $afterId, 100, $onlyDifferent);
            $afterId = (int) $chunk['after_id'];
            $sources += (int) $chunk['processed'];
            $updated += (int) $chunk['updated_copies'];
            $unchanged += (int) $chunk['unchanged'];
            $skipped += (int) $chunk['skipped'];
            $failed += (int) $chunk['failed'];
        } while (! $chunk['done']);

        return [
            'sources' => $sources,
            'updated_copies' => $updated,
            'unchanged' => $unchanged,
            'skipped' => $skipped,
            'failed' => $failed,
        ];
    }

    public function resolveCategoryForBranch($sourceCategoryId, int $targetBranchId, $sourceCategory = null): ?int
    {
        if (empty($sourceCategoryId) && ! $sourceCategory) {
            return null;
        }

        $source = $sourceCategory ?: Category::find($sourceCategoryId);
        if (! $source) {
            return null;
        }

        $name = trim((string) $source->name);
        if ($name === '') {
            return null;
        }

        $cacheKey = $targetBranchId . '|c|' . mb_strtolower($name);
        if (array_key_exists($cacheKey, $this->categoryIdCache)) {
            return $this->categoryIdCache[$cacheKey];
        }

        $existing = Category::query()
            ->where('branch_id', $targetBranchId)
            ->where('isDeleted', 0)
            ->whereRaw('LOWER(TRIM(name)) = ?', [mb_strtolower($name)])
            ->first();

        if ($existing) {
            return $this->categoryIdCache[$cacheKey] = (int) $existing->id;
        }

        $created = Category::create([
            'name' => $source->name,
            'image' => $source->image,
            'branch_id' => $targetBranchId,
            'isDeleted' => 0,
        ]);

        return $this->categoryIdCache[$cacheKey] = (int) $created->id;
    }

    public function resolveBrandForBranch($sourceBrandId, int $targetBranchId, $sourceBrand = null): ?int
    {
        if (empty($sourceBrandId) && ! $sourceBrand) {
            return null;
        }

        $source = $sourceBrand ?: Brand::find($sourceBrandId);
        if (! $source) {
            return null;
        }

        $name = trim((string) $source->name);
        if ($name === '') {
            return null;
        }

        $cacheKey = $targetBranchId . '|b|' . mb_strtolower($name);
        if (array_key_exists($cacheKey, $this->brandIdCache)) {
            return $this->brandIdCache[$cacheKey];
        }

        $existing = Brand::query()
            ->where('branch_id', $targetBranchId)
            ->where('isDeleted', 0)
            ->whereRaw('LOWER(TRIM(name)) = ?', [mb_strtolower($name)])
            ->first();

        if ($existing) {
            return $this->brandIdCache[$cacheKey] = (int) $existing->id;
        }

        $created = Brand::create([
            'name' => $source->name,
            'logo' => $source->logo,
            'email' => $source->email,
            'phone' => $source->phone,
            'branch_id' => $targetBranchId,
            'isDeleted' => 0,
        ]);

        return $this->brandIdCache[$cacheKey] = (int) $created->id;
    }
}
