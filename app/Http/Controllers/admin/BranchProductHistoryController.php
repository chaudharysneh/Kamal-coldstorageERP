<?php

namespace App\Http\Controllers\admin;

use App\Http\Controllers\Controller;
use App\Models\Brand;
use App\Models\Category;
use App\Models\Product;
use App\Models\ProductVariant;
use App\Models\Unit;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Symfony\Component\HttpFoundation\StreamedResponse;

class BranchProductHistoryController extends Controller
{
    private function ensureAdmin(Request $request): void
    {
        $user = auth()->user();
        if (! $user || strtolower((string) $user->role) !== 'admin') {
            if ($request->expectsJson() || $request->ajax()) {
                abort(response()->json([
                    'status' => false,
                    'message' => 'Only Admin can access Branch Product History.',
                ], 403));
            }

            abort(redirect()->route('auth.dashboard')->with('error', 'Only Admin can access Branch Product History.'));
        }
    }

    private function getBranches(): Collection
    {
        return User::query()
            ->whereIn('role', ['admin', 'sub-admin'])
            ->where('isDeleted', 0)
            ->orderByRaw("CASE WHEN LOWER(role) = 'admin' THEN 0 ELSE 1 END")
            ->orderBy('name')
            ->get(['id', 'name', 'role', 'email', 'phone']);
    }

    private function getBranchMap(): array
    {
        return $this->getBranches()
            ->keyBy('id')
            ->map(fn ($b) => [
                'id' => (int) $b->id,
                'name' => $b->name ?: ('Branch #' . $b->id),
                'role' => strtolower((string) $b->role),
            ])
            ->all();
    }

    /**
     * Main Branch Product History page.
     */
    public function index(Request $request)
    {
        $this->ensureAdmin($request);

        $branches = $this->getBranches();
        $branchIds = $branches->pluck('id')->all();

        $rawStats = Product::query()
            ->selectRaw("
                branch_id,
                COUNT(*) as total_products,
                SUM(CASE WHEN COALESCE(quantity, 0) > 0 THEN 1 ELSE 0 END) as in_stock_count,
                SUM(CASE WHEN COALESCE(quantity, 0) <= 0 THEN 1 ELSE 0 END) as out_of_stock_count,
                SUM(CASE WHEN COALESCE(minimum_stock_qty, 0) > 0 AND COALESCE(quantity, 0) > 0 AND COALESCE(quantity, 0) <= COALESCE(minimum_stock_qty, 0) THEN 1 ELSE 0 END) as low_stock_count,
                SUM(CASE WHEN barcode IS NOT NULL AND TRIM(barcode) != '' THEN 1 ELSE 0 END) as with_barcode_count,
                SUM(COALESCE(quantity, 0)) as total_qty,
                SUM(COALESCE(quantity, 0) * COALESCE(price, 0)) as total_sale_value,
                SUM(COALESCE(quantity, 0) * COALESCE(purchase_price, 0)) as total_purchase_value
            ")
            ->where('isDeleted', 0)
            ->whereIn('branch_id', $branchIds)
            ->groupBy('branch_id')
            ->get()
            ->keyBy('branch_id');

        $invCounts = DB::table('product_inventory as pi')
            ->join('products as p', 'p.id', '=', 'pi.product_id')
            ->selectRaw('p.branch_id, COUNT(*) as cnt')
            ->where('p.isDeleted', 0)
            ->whereIn('p.branch_id', $branchIds)
            ->groupBy('p.branch_id')
            ->pluck('cnt', 'branch_id');

        $barcodeHistoryCounts = DB::table('product_barcode_histories as pbh')
            ->join('products as p', 'p.id', '=', 'pbh.product_id')
            ->selectRaw('p.branch_id, COUNT(*) as cnt')
            ->where('p.isDeleted', 0)
            ->whereIn('p.branch_id', $branchIds)
            ->groupBy('p.branch_id')
            ->pluck('cnt', 'branch_id');

        $branchSummaries = $branches->map(function ($b) use ($rawStats, $invCounts, $barcodeHistoryCounts) {
            $stat = $rawStats->get($b->id);

            return [
                'id' => (int) $b->id,
                'name' => $b->name ?: ('Branch #' . $b->id),
                'role' => strtolower((string) $b->role),
                'total_products' => (int) ($stat->total_products ?? 0),
                'in_stock_count' => (int) ($stat->in_stock_count ?? 0),
                'low_stock_count' => (int) ($stat->low_stock_count ?? 0),
                'out_of_stock_count' => (int) ($stat->out_of_stock_count ?? 0),
                'with_barcode_count' => (int) ($stat->with_barcode_count ?? 0),
                'total_qty' => round((float) ($stat->total_qty ?? 0), 2),
                'total_sale_value' => round((float) ($stat->total_sale_value ?? 0), 2),
                'total_purchase_value' => round((float) ($stat->total_purchase_value ?? 0), 2),
                'inventory_log_count' => (int) ($invCounts[$b->id] ?? 0),
                'barcode_log_count' => (int) ($barcodeHistoryCounts[$b->id] ?? 0),
            ];
        })->values();

        // Default base branch = branch with most products so all items are represented nicely
        $defaultBaseBranchId = (int) ($branchSummaries->sortByDesc('total_products')->first()['id'] ?? ($branchIds[0] ?? 0));

        $categories = Category::query()
            ->where('isDeleted', 0)
            ->whereIn('branch_id', $branchIds)
            ->orderBy('name')
            ->get(['id', 'name', 'branch_id']);

        $brands = Brand::query()
            ->where('isDeleted', 0)
            ->whereIn('branch_id', $branchIds)
            ->orderBy('name')
            ->get(['id', 'name', 'branch_id']);

        $transferCount = DB::table('stock_transfers')->count();

        return view('inventory.branch_product_history', [
            'branches' => $branches,
            'branchSummaries' => $branchSummaries,
            'defaultBaseBranchId' => $defaultBaseBranchId,
            'categories' => $categories,
            'brands' => $brands,
            'transferCount' => $transferCount,
        ]);
    }

    /**
     * Unified Branch-Wise Qty, Price & Barcode Comparison API.
     */
    public function compare(Request $request)
    {
        $this->ensureAdmin($request);

        $branchMap = $this->getBranchMap();
        $branchIds = array_keys($branchMap);

        if (empty($branchIds)) {
            return response()->json([
                'status' => true,
                'branches' => [],
                'data' => [],
                'pagination' => ['current_page' => 1, 'last_page' => 1, 'per_page' => 15, 'total' => 0, 'from' => 0, 'to' => 0],
            ]);
        }

        $baseBranchId = (int) $request->query('base_branch_id', $branchIds[0]);
        if (! isset($branchMap[$baseBranchId])) {
            $baseBranchId = $branchIds[0];
        }

        $search = trim((string) $request->query('search', ''));
        $categoryName = trim((string) $request->query('category_name', ''));
        $brandName = trim((string) $request->query('brand_name', ''));
        $stockFilter = trim((string) $request->query('stock_filter', 'all'));
        $hasBarcode = trim((string) $request->query('has_barcode', 'all'));
        $sort = trim((string) $request->query('sort', 'id_desc'));
        $perPage = max(10, min(100, (int) $request->query('per_page', 15)));
        $page = max(1, (int) $request->query('page', 1));

        $unitMap = Unit::pluck('unit_name', 'id')->all();
        $categoryMap = Category::whereIn('branch_id', $branchIds)->pluck('name', 'id')->all();
        $brandMap = Brand::whereIn('branch_id', $branchIds)->pluck('name', 'id')->all();

        $catIds = $this->resolveCategoryIds($categoryName, $branchIds);
        $brandIds = $this->resolveBrandIds($brandName, $branchIds);

        // Cross-branch diff / search / in-stock modes operate across ALL branches in SQL
        $crossBranchFilters = ['price_differs', 'qty_differs', 'any_diff', 'in_any', 'missing_in_branch'];

        if ($search !== '' || in_array($stockFilter, $crossBranchFilters, true)) {
            $result = $this->queryCrossBranchComparison(
                $branchIds,
                $branchMap,
                $baseBranchId,
                $search,
                $catIds,
                $brandIds,
                $hasBarcode,
                $stockFilter,
                $sort,
                $perPage,
                $page,
                $categoryMap,
                $brandMap,
                $unitMap
            );

            return response()->json($result);
        }

        // Fast indexed pagination from base branch
        $baseQuery = DB::table('products')
            ->select($this->productSelectCols())
            ->where('isDeleted', 0)
            ->where('branch_id', $baseBranchId);

        $this->applyCommonProductFilters($baseQuery, $catIds, $brandIds, $hasBarcode);

        if ($stockFilter === 'base_in_stock') {
            $baseQuery->where('quantity', '>', 0);
        } elseif ($stockFilter === 'base_out_of_stock') {
            $baseQuery->where(function ($q) {
                $q->where('quantity', '<=', 0)->orWhereNull('quantity');
            });
        }

        $this->applySortToQuery($baseQuery, $sort);

        $paginated = $baseQuery->paginate($perPage, ['*'], 'page', $page);
        $items = collect($paginated->items());

        $matrix = $this->hydrateComparisonRows($items, $branchIds, $branchMap, $categoryMap, $brandMap, $unitMap);

        return response()->json([
            'status' => true,
            'branches' => array_values($branchMap),
            'base_branch_id' => $baseBranchId,
            'data' => $matrix,
            'pagination' => $this->paginationMeta($paginated),
        ]);
    }

    /**
     * Backward-compatible single-branch products endpoint.
     */
    public function products(Request $request)
    {
        return $this->compare($request);
    }

    /**
     * Chronological Activity & History Logs across branches.
     */
    public function logs(Request $request)
    {
        $this->ensureAdmin($request);

        $branchMap = $this->getBranchMap();
        $branchIds = array_keys($branchMap);
        $logType = trim((string) $request->query('log_type', 'inventory'));
        $branchId = $request->query('branch_id');
        $search = trim((string) $request->query('search', ''));
        $startDate = trim((string) $request->query('start_date', ''));
        $endDate = trim((string) $request->query('end_date', ''));
        $perPage = max(10, min(100, (int) $request->query('per_page', 15)));
        $page = max(1, (int) $request->query('page', 1));

        if ($logType === 'barcode') {
            $query = DB::table('product_barcode_histories as pbh')
                ->join('products as p', 'p.id', '=', 'pbh.product_id')
                ->leftJoin('users as actor', 'actor.id', '=', 'pbh.changed_by')
                ->select([
                    'pbh.*',
                    'p.branch_id as product_branch_id',
                    'p.name as product_name',
                    'p.SKU as product_sku',
                    'p.product_code',
                    'p.barcode as current_barcode',
                    'actor.name as actor_name',
                ])
                ->where('p.isDeleted', 0)
                ->whereIn('p.branch_id', $branchIds);

            if (! empty($branchId)) {
                $query->where('p.branch_id', (int) $branchId);
            }
            if ($startDate !== '') {
                $query->whereDate('pbh.created_at', '>=', $startDate);
            }
            if ($endDate !== '') {
                $query->whereDate('pbh.created_at', '<=', $endDate);
            }
            if ($search !== '') {
                $like = '%' . addcslashes($search, '%_\\') . '%';
                $query->where(function ($q) use ($like) {
                    $q->where('p.name', 'like', $like)
                        ->orWhere('p.SKU', 'like', $like)
                        ->orWhere('p.barcode', 'like', $like)
                        ->orWhere('pbh.old_barcode', 'like', $like)
                        ->orWhere('pbh.new_barcode', 'like', $like)
                        ->orWhere('pbh.old_batch_no', 'like', $like)
                        ->orWhere('pbh.new_batch_no', 'like', $like);
                });
            }

            $paginated = $query->orderByDesc('pbh.id')->paginate($perPage, ['*'], 'page', $page);
            $rows = collect($paginated->items())->map(function ($r) use ($branchMap) {
                $bName = $branchMap[$r->product_branch_id]['name'] ?? ('Branch #' . $r->product_branch_id);

                return [
                    'id' => (int) $r->id,
                    'product_id' => (int) $r->product_id,
                    'branch_id' => (int) $r->product_branch_id,
                    'branch_name' => $bName,
                    'product_name' => $r->product_name,
                    'SKU' => $r->product_sku,
                    'product_code' => $r->product_code,
                    'old_barcode' => $r->old_barcode,
                    'new_barcode' => $r->new_barcode,
                    'old_price' => $r->old_price,
                    'new_price' => $r->new_price,
                    'old_mrp' => $r->old_mrp,
                    'new_mrp' => $r->new_mrp,
                    'old_batch_no' => $r->old_batch_no,
                    'new_batch_no' => $r->new_batch_no,
                    'old_label_code' => $r->old_label_code,
                    'new_label_code' => $r->new_label_code,
                    'old_label_reference' => $r->old_label_reference,
                    'new_label_reference' => $r->new_label_reference,
                    'old_qty' => $r->old_qty,
                    'new_qty' => $r->new_qty,
                    'old_unit' => $r->old_unit,
                    'new_unit' => $r->new_unit,
                    'actor_name' => $r->actor_name ?: 'System',
                    'date' => $r->created_at ? Carbon::parse($r->created_at)->format('d-M-Y h:i A') : 'N/A',
                ];
            })->values();

            return response()->json([
                'status' => true,
                'log_type' => 'barcode',
                'data' => $rows,
                'pagination' => $this->paginationMeta($paginated),
            ]);
        }

        if ($logType === 'transfer') {
            $query = DB::table('stock_transfers as st')
                ->leftJoin('products as p', 'p.id', '=', 'st.product_id')
                ->leftJoin('users as fb', 'fb.id', '=', 'st.from_branch_id')
                ->leftJoin('users as tb', 'tb.id', '=', 'st.to_branch_id')
                ->leftJoin('users as actor', 'actor.id', '=', 'st.user_id')
                ->select([
                    'st.*',
                    'p.name as product_name',
                    'p.SKU as product_sku',
                    'p.barcode as product_barcode',
                    'fb.name as from_branch_name',
                    'tb.name as to_branch_name',
                    'actor.name as actor_name',
                ]);

            if (! empty($branchId)) {
                $bid = (int) $branchId;
                $query->where(function ($q) use ($bid) {
                    $q->where('st.from_branch_id', $bid)->orWhere('st.to_branch_id', $bid);
                });
            }
            if ($startDate !== '') {
                $query->whereDate('st.date', '>=', $startDate);
            }
            if ($endDate !== '') {
                $query->whereDate('st.date', '<=', $endDate);
            }
            if ($search !== '') {
                $like = '%' . addcslashes($search, '%_\\') . '%';
                $query->where(function ($q) use ($like) {
                    $q->where('p.name', 'like', $like)
                        ->orWhere('p.SKU', 'like', $like)
                        ->orWhere('p.barcode', 'like', $like)
                        ->orWhere('st.remarks', 'like', $like);
                });
            }

            $paginated = $query->orderByDesc('st.id')->paginate($perPage, ['*'], 'page', $page);
            $rows = collect($paginated->items())->map(function ($r) {
                return [
                    'id' => (int) $r->id,
                    'product_id' => (int) $r->product_id,
                    'product_name' => $r->product_name ?: ('Product #' . $r->product_id),
                    'SKU' => $r->product_sku,
                    'barcode' => $r->product_barcode,
                    'from_branch_id' => (int) $r->from_branch_id,
                    'from_branch_name' => $r->from_branch_name ?: ('Branch #' . $r->from_branch_id),
                    'to_branch_id' => (int) $r->to_branch_id,
                    'to_branch_name' => $r->to_branch_name ?: ('Branch #' . $r->to_branch_id),
                    'quantity' => (float) $r->quantity,
                    'remarks' => $r->remarks,
                    'actor_name' => $r->actor_name ?: 'System',
                    'date' => $r->date ? Carbon::parse($r->date)->format('d-M-Y') : ($r->created_at ? Carbon::parse($r->created_at)->format('d-M-Y') : 'N/A'),
                ];
            })->values();

            return response()->json([
                'status' => true,
                'log_type' => 'transfer',
                'data' => $rows,
                'pagination' => $this->paginationMeta($paginated),
            ]);
        }

        // Default: inventory movements (product_inventory)
        $query = DB::table('product_inventory as pi')
            ->join('products as p', 'p.id', '=', 'pi.product_id')
            ->leftJoin('users as actor', 'actor.id', '=', 'pi.create_by')
            ->leftJoin('product_variants as pv', 'pv.id', '=', 'pi.product_variant_id')
            ->select([
                'pi.*',
                'p.branch_id as product_branch_id',
                'p.name as product_name',
                'p.SKU as product_sku',
                'p.product_code',
                'p.barcode as product_barcode',
                'actor.name as actor_name',
                'pv.size as variant_size',
                'pv.color as variant_color',
            ])
            ->where('p.isDeleted', 0)
            ->whereIn('p.branch_id', $branchIds);

        if (! empty($branchId)) {
            $bid = (int) $branchId;
            $query->where(function ($q) use ($bid) {
                $q->where('pi.branch_id', $bid)->orWhere('p.branch_id', $bid);
            });
        }
        if ($startDate !== '') {
            $query->whereRaw('COALESCE(pi.date, DATE(pi.created_at)) >= ?', [$startDate]);
        }
        if ($endDate !== '') {
            $query->whereRaw('COALESCE(pi.date, DATE(pi.created_at)) <= ?', [$endDate]);
        }
        if ($search !== '') {
            $like = '%' . addcslashes($search, '%_\\') . '%';
            $query->where(function ($q) use ($like) {
                $q->where('p.name', 'like', $like)
                    ->orWhere('p.SKU', 'like', $like)
                    ->orWhere('p.barcode', 'like', $like)
                    ->orWhere('pi.type', 'like', $like)
                    ->orWhere('pi.remarks', 'like', $like);
            });
        }

        $paginated = $query->orderByDesc('pi.id')->paginate($perPage, ['*'], 'page', $page);
        $rows = collect($paginated->items())->map(function ($r) use ($branchMap) {
            $effBranchId = (int) ($r->branch_id ?: $r->product_branch_id);
            $bName = $branchMap[$effBranchId]['name'] ?? ('Branch #' . $effBranchId);
            $initial = (float) ($r->initial_stock ?? 0);
            $current = (float) ($r->current_stock ?? 0);
            $diff = round($current - $initial, 3);
            $variantLabel = trim(($r->variant_size ?? '') . ' / ' . ($r->variant_color ?? ''), ' /');

            return [
                'id' => (int) $r->id,
                'product_id' => (int) $r->product_id,
                'branch_id' => $effBranchId,
                'branch_name' => $bName,
                'product_name' => $r->product_name,
                'SKU' => $r->product_sku,
                'barcode' => $r->product_barcode,
                'variant_name' => $variantLabel !== '' ? $variantLabel : null,
                'type' => $r->type ?: 'Update',
                'initial_stock' => $initial,
                'current_stock' => $current,
                'diff' => $diff,
                'remarks' => $r->remarks,
                'actor_name' => $r->actor_name ?: 'System',
                'date' => $r->date
                    ? Carbon::parse($r->date)->format('d-M-Y')
                    : ($r->created_at ? Carbon::parse($r->created_at)->format('d-M-Y h:i A') : 'N/A'),
            ];
        })->values();

        return response()->json([
            'status' => true,
            'log_type' => 'inventory',
            'data' => $rows,
            'pagination' => $this->paginationMeta($paginated),
        ]);
    }

    /**
     * Full Branch-Wise Product Detail + History Modal payload.
     */
    public function productDetail(Request $request, int $id)
    {
        $this->ensureAdmin($request);

        $product = Product::with(['category:id,name', 'brand:id,name', 'unit:id,unit_name', 'secondaryUnit:id,unit_name', 'variants'])
            ->where('isDeleted', 0)
            ->find($id);

        if (! $product) {
            return response()->json([
                'status' => false,
                'message' => 'Product not found.',
            ], 404);
        }

        $branchMap = $this->getBranchMap();
        $branchIds = array_keys($branchMap);
        $filterBranchId = $request->query('branch_id') ? (int) $request->query('branch_id') : null;

        $peersByBranch = $this->findMatchedProductsAcrossBranches($product, $branchIds);
        $allMatchedProducts = collect($peersByBranch);
        $matchedProductIds = $allMatchedProducts->pluck('id')->unique()->values()->all();
        if (! in_array($product->id, $matchedProductIds, true)) {
            $matchedProductIds[] = $product->id;
        }

        $scopedProductIds = $matchedProductIds;
        if ($filterBranchId && isset($peersByBranch[$filterBranchId])) {
            $scopedProductIds = [(int) $peersByBranch[$filterBranchId]->id];
        } elseif ($filterBranchId) {
            $scopedProductIds = [];
        }

        $unitMap = Unit::pluck('unit_name', 'id')->all();
        $categoryMap = Category::whereIn('branch_id', $branchIds)->pluck('name', 'id')->all();
        $brandMap = Brand::whereIn('branch_id', $branchIds)->pluck('name', 'id')->all();
        $vendorIds = $allMatchedProducts->pluck('vendor_id')->filter()->unique()->all();
        $vendorMap = ! empty($vendorIds) ? User::whereIn('id', $vendorIds)->pluck('name', 'id')->all() : [];

        $salesQtyByProduct = DB::table('order_items as oi')
            ->join('orders as o', 'o.id', '=', 'oi.order_id')
            ->selectRaw('oi.product_id, SUM(COALESCE(oi.quantity, 0)) as qty, SUM(COALESCE(oi.total_amount, 0)) as amount, COUNT(DISTINCT oi.order_id) as bills')
            ->where('oi.isDeleted', 0)
            ->where('o.isDeleted', 0)
            ->where(function ($q) {
                $q->where('o.quotation_status', 'sales')->orWhereNull('o.quotation_status');
            })
            ->whereIn('oi.product_id', $matchedProductIds)
            ->groupBy('oi.product_id')
            ->get()
            ->keyBy('product_id');

        $purchaseQtyByProduct = DB::table('purchases as pu')
            ->selectRaw('pu.item as product_id, SUM(COALESCE(pu.quantity, 0)) as qty, SUM(COALESCE(pu.net_amount, pu.amount_total, 0)) as amount, COUNT(*) as entries')
            ->where('pu.isDeleted', 0)
            ->whereIn('pu.item', $matchedProductIds)
            ->groupBy('pu.item')
            ->get()
            ->keyBy('product_id');

        $invCountByProduct = DB::table('product_inventory')
            ->selectRaw('product_id, COUNT(*) as cnt')
            ->whereIn('product_id', $matchedProductIds)
            ->groupBy('product_id')
            ->pluck('cnt', 'product_id');

        $bhCountByProduct = DB::table('product_barcode_histories')
            ->selectRaw('product_id, COUNT(*) as cnt')
            ->whereIn('product_id', $matchedProductIds)
            ->groupBy('product_id')
            ->pluck('cnt', 'product_id');

        $branchSnapshots = [];
        foreach ($branchIds as $bid) {
            $bp = $peersByBranch[$bid] ?? null;
            $bInfo = $branchMap[$bid];
            if (! $bp) {
                $branchSnapshots[] = [
                    'branch_id' => $bid,
                    'branch_name' => $bInfo['name'],
                    'branch_role' => $bInfo['role'],
                    'exists' => false,
                ];
                continue;
            }

            $sStat = $salesQtyByProduct->get($bp->id);
            $pStat = $purchaseQtyByProduct->get($bp->id);
            $bpQty = (float) ($bp->quantity ?? 0);

            $branchSnapshots[] = [
                'branch_id' => $bid,
                'branch_name' => $bInfo['name'],
                'branch_role' => $bInfo['role'],
                'exists' => true,
                'product_id' => (int) $bp->id,
                'name' => $bp->name,
                'SKU' => $bp->SKU,
                'product_code' => $bp->product_code,
                'hsn_code' => $bp->hsn_code,
                'category_name' => $categoryMap[$bp->category_id] ?? null,
                'brand_name' => $brandMap[$bp->brand_id] ?? null,
                'vendor_name' => $vendorMap[$bp->vendor_id] ?? null,
                'unit_name' => $unitMap[$bp->unit_id] ?? null,
                'quantity' => $bpQty,
                'minimum_stock_qty' => (float) ($bp->minimum_stock_qty ?? 0),
                'price' => $bp->price !== null ? (float) $bp->price : null,
                'mrp' => $bp->mrp !== null ? (float) $bp->mrp : null,
                'purchase_price' => $bp->purchase_price !== null ? (float) $bp->purchase_price : null,
                'cost_price' => $bp->cost_price !== null ? (float) $bp->cost_price : null,
                'landing_cost' => $bp->landing_cost !== null ? (float) $bp->landing_cost : null,
                'tax_rate' => $bp->tax_rate !== null ? (float) $bp->tax_rate : null,
                'sale_discount' => $bp->sale_discount !== null ? (float) $bp->sale_discount : null,
                'discount_type' => $bp->discount_type,
                'batch_no' => $bp->batch_no,
                'label_code' => $bp->label_code,
                'label_reference' => $bp->label_reference,
                'label_size' => $bp->label_size,
                'item_location' => $bp->item_location,
                'availablility' => $bp->availablility,
                'status' => $bp->status,
                'barcodes' => $this->parseBarcodes($bp->barcode, $bp->barcode_details),
                'raw_barcode' => $bp->barcode,
                'selling_prices' => is_string($bp->selling_prices) ? json_decode($bp->selling_prices, true) : ($bp->selling_prices ?? []),
                'inv_count' => (int) ($invCountByProduct[$bp->id] ?? 0),
                'barcode_history_count' => (int) ($bhCountByProduct[$bp->id] ?? 0),
                'total_sold_qty' => round((float) ($sStat->qty ?? 0), 2),
                'total_sold_amount' => round((float) ($sStat->amount ?? 0), 2),
                'total_sales_bills' => (int) ($sStat->bills ?? 0),
                'total_purchased_qty' => round((float) ($pStat->qty ?? 0), 2),
                'total_purchased_amount' => round((float) ($pStat->amount ?? 0), 2),
                'updated_at' => $bp->updated_at ? Carbon::parse($bp->updated_at)->format('d-M-Y h:i A') : null,
            ];
        }

        $pidToBranch = [];
        foreach ($peersByBranch as $bid => $bp) {
            $pidToBranch[$bp->id] = $branchMap[$bid]['name'] ?? ('Branch #' . $bid);
        }
        $pidToBranch[$product->id] = $branchMap[$product->branch_id]['name'] ?? ('Branch #' . $product->branch_id);

        $inventoryHistory = [];
        if (! empty($scopedProductIds)) {
            $invRows = DB::table('product_inventory as pi')
                ->leftJoin('users as actor', 'actor.id', '=', 'pi.create_by')
                ->leftJoin('product_variants as pv', 'pv.id', '=', 'pi.product_variant_id')
                ->select(['pi.*', 'actor.name as actor_name', 'pv.size as variant_size', 'pv.color as variant_color'])
                ->whereIn('pi.product_id', $scopedProductIds)
                ->orderByDesc('pi.id')
                ->limit(200)
                ->get();

            foreach ($invRows as $r) {
                $bName = ($r->branch_id && isset($branchMap[$r->branch_id]))
                    ? $branchMap[$r->branch_id]['name']
                    : ($pidToBranch[$r->product_id] ?? 'Branch');
                $initial = (float) ($r->initial_stock ?? 0);
                $current = (float) ($r->current_stock ?? 0);
                $variantLabel = trim(($r->variant_size ?? '') . ' / ' . ($r->variant_color ?? ''), ' /');

                $inventoryHistory[] = [
                    'id' => (int) $r->id,
                    'product_id' => (int) $r->product_id,
                    'branch_name' => $bName,
                    'variant_name' => $variantLabel !== '' ? $variantLabel : null,
                    'type' => $r->type ?: 'Update',
                    'initial_stock' => $initial,
                    'current_stock' => $current,
                    'diff' => round($current - $initial, 3),
                    'remarks' => $r->remarks,
                    'actor_name' => $r->actor_name ?: 'System',
                    'date' => $r->date ? Carbon::parse($r->date)->format('d-M-Y') : ($r->created_at ? Carbon::parse($r->created_at)->format('d-M-Y h:i A') : 'N/A'),
                ];
            }
        }

        $barcodeHistory = [];
        if (! empty($scopedProductIds)) {
            $bhRows = DB::table('product_barcode_histories as pbh')
                ->leftJoin('users as actor', 'actor.id', '=', 'pbh.changed_by')
                ->select(['pbh.*', 'actor.name as actor_name'])
                ->whereIn('pbh.product_id', $scopedProductIds)
                ->orderByDesc('pbh.id')
                ->limit(200)
                ->get();

            foreach ($bhRows as $r) {
                $barcodeHistory[] = [
                    'id' => (int) $r->id,
                    'product_id' => (int) $r->product_id,
                    'branch_name' => $pidToBranch[$r->product_id] ?? 'Branch',
                    'old_barcode' => $r->old_barcode,
                    'new_barcode' => $r->new_barcode,
                    'old_price' => $r->old_price,
                    'new_price' => $r->new_price,
                    'old_mrp' => $r->old_mrp,
                    'new_mrp' => $r->new_mrp,
                    'old_batch_no' => $r->old_batch_no,
                    'new_batch_no' => $r->new_batch_no,
                    'old_label_code' => $r->old_label_code,
                    'new_label_code' => $r->new_label_code,
                    'old_label_reference' => $r->old_label_reference,
                    'new_label_reference' => $r->new_label_reference,
                    'old_qty' => $r->old_qty,
                    'new_qty' => $r->new_qty,
                    'old_unit' => $r->old_unit,
                    'new_unit' => $r->new_unit,
                    'old_tax_rate' => $r->old_tax_rate,
                    'new_tax_rate' => $r->new_tax_rate,
                    'old_sale_discount' => $r->old_sale_discount,
                    'new_sale_discount' => $r->new_sale_discount,
                    'old_discount_type' => $r->old_discount_type,
                    'new_discount_type' => $r->new_discount_type,
                    'old_minimum_stock_qty' => $r->old_minimum_stock_qty,
                    'new_minimum_stock_qty' => $r->new_minimum_stock_qty,
                    'old_barcode_details' => $this->decodeJson($r->old_barcode_details),
                    'new_barcode_details' => $this->decodeJson($r->new_barcode_details),
                    'actor_name' => $r->actor_name ?: 'System',
                    'date' => $r->created_at ? Carbon::parse($r->created_at)->format('d-M-Y h:i A') : 'N/A',
                ];
            }
        }

        $transferHistory = [];
        if (! empty($matchedProductIds)) {
            $trQuery = DB::table('stock_transfers as st')
                ->leftJoin('users as fb', 'fb.id', '=', 'st.from_branch_id')
                ->leftJoin('users as tb', 'tb.id', '=', 'st.to_branch_id')
                ->leftJoin('users as actor', 'actor.id', '=', 'st.user_id')
                ->select(['st.*', 'fb.name as from_branch_name', 'tb.name as to_branch_name', 'actor.name as actor_name'])
                ->whereIn('st.product_id', $matchedProductIds);

            if ($filterBranchId) {
                $trQuery->where(function ($q) use ($filterBranchId) {
                    $q->where('st.from_branch_id', $filterBranchId)->orWhere('st.to_branch_id', $filterBranchId);
                });
            }

            foreach ($trQuery->orderByDesc('st.id')->limit(100)->get() as $r) {
                $transferHistory[] = [
                    'id' => (int) $r->id,
                    'from_branch_name' => $r->from_branch_name ?: ('Branch #' . $r->from_branch_id),
                    'to_branch_name' => $r->to_branch_name ?: ('Branch #' . $r->to_branch_id),
                    'quantity' => (float) $r->quantity,
                    'remarks' => $r->remarks,
                    'actor_name' => $r->actor_name ?: 'System',
                    'date' => $r->date ? Carbon::parse($r->date)->format('d-M-Y') : 'N/A',
                ];
            }
        }

        $salesHistory = [];
        if (! empty($scopedProductIds)) {
            $saleRows = DB::table('order_items as oi')
                ->join('orders as o', 'o.id', '=', 'oi.order_id')
                ->leftJoin('users as cust', 'cust.id', '=', 'o.user_id')
                ->select([
                    'oi.id', 'oi.product_id', 'oi.quantity', 'oi.free_quantity', 'oi.price', 'oi.total_amount',
                    'o.id as order_id', 'o.order_number', 'o.branch_id as order_branch_id',
                    'o.quotation_status', 'o.payment_status', 'o.created_at',
                    'cust.name as customer_name',
                ])
                ->where('oi.isDeleted', 0)
                ->where('o.isDeleted', 0)
                ->whereIn('oi.product_id', $scopedProductIds)
                ->orderByDesc('oi.id')
                ->limit(100)
                ->get();

            foreach ($saleRows as $r) {
                $bName = ($r->order_branch_id && isset($branchMap[$r->order_branch_id]))
                    ? $branchMap[$r->order_branch_id]['name']
                    : ($pidToBranch[$r->product_id] ?? 'Branch');

                $salesHistory[] = [
                    'order_id' => (int) $r->order_id,
                    'order_number' => $r->order_number,
                    'branch_name' => $bName,
                    'customer_name' => $r->customer_name ?: 'Walk-in',
                    'type' => $r->quotation_status ?: 'sales',
                    'payment_status' => $r->payment_status,
                    'quantity' => (float) $r->quantity,
                    'free_quantity' => (float) ($r->free_quantity ?? 0),
                    'price' => (float) ($r->price ?? 0),
                    'total_amount' => (float) ($r->total_amount ?? 0),
                    'date' => $r->created_at ? Carbon::parse($r->created_at)->format('d-M-Y h:i A') : 'N/A',
                ];
            }
        }

        $purchaseHistory = [];
        if (! empty($scopedProductIds)) {
            $purRows = DB::table('purchases as pu')
                ->leftJoin('purchase_invoice as pi', 'pi.id', '=', 'pu.invoice_id')
                ->leftJoin('users as v', 'v.id', '=', 'pu.vendor_id')
                ->select([
                    'pu.id', 'pu.item as product_id', 'pu.branch_id', 'pu.quantity', 'pu.free_quantity',
                    'pu.price', 'pu.net_amount', 'pu.amount_total', 'pu.payment_status', 'pu.created_at',
                    'pi.invoice_number', 'pi.bill_no', 'pi.purchase_date',
                    'v.name as vendor_name',
                ])
                ->where('pu.isDeleted', 0)
                ->whereIn('pu.item', $scopedProductIds)
                ->orderByDesc('pu.id')
                ->limit(100)
                ->get();

            foreach ($purRows as $r) {
                $bName = ($r->branch_id && isset($branchMap[$r->branch_id]))
                    ? $branchMap[$r->branch_id]['name']
                    : ($pidToBranch[$r->product_id] ?? 'Branch');

                $purchaseHistory[] = [
                    'invoice_number' => $r->invoice_number ?: ('PUR-' . $r->id),
                    'bill_no' => $r->bill_no,
                    'branch_name' => $bName,
                    'vendor_name' => $r->vendor_name ?: 'N/A',
                    'payment_status' => $r->payment_status,
                    'quantity' => (float) $r->quantity,
                    'free_quantity' => (float) ($r->free_quantity ?? 0),
                    'price' => (float) ($r->price ?? 0),
                    'total_amount' => (float) ($r->net_amount ?: $r->amount_total ?: 0),
                    'date' => $r->purchase_date
                        ? Carbon::parse($r->purchase_date)->format('d-M-Y')
                        : ($r->created_at ? Carbon::parse($r->created_at)->format('d-M-Y h:i A') : 'N/A'),
                ];
            }
        }

        return response()->json([
            'status' => true,
            'product' => [
                'id' => (int) $product->id,
                'name' => $product->name,
                'name_hindi' => $product->name_hindi,
                'SKU' => $product->SKU,
                'product_code' => $product->product_code,
                'hsn_code' => $product->hsn_code,
                'image_url' => $this->resolveFirstImage($product->images),
                'category_name' => $product->category->name ?? null,
                'brand_name' => $product->brand->name ?? null,
                'unit_name' => $product->unit->unit_name ?? null,
                'secondary_unit_name' => $product->secondaryUnit->unit_name ?? null,
                'conversion_rate' => $product->conversion_rate !== null ? (float) $product->conversion_rate : null,
                'gst_option' => $product->gst_option,
                'tax_rate' => $product->tax_rate !== null ? (float) $product->tax_rate : null,
                'item_type' => $product->item_type,
                'description' => $product->description,
                'variants' => $product->variants->map(fn ($v) => [
                    'id' => (int) $v->id,
                    'size' => $v->size,
                    'color' => $v->color,
                    'qty' => (float) $v->qty,
                    'price' => $v->price !== null ? (float) $v->price : null,
                    'barcode' => $v->barcode,
                ])->values()->all(),
            ],
            'branch_snapshots' => $branchSnapshots,
            'inventory_history' => $inventoryHistory,
            'barcode_history' => $barcodeHistory,
            'transfer_history' => $transferHistory,
            'sales_history' => $salesHistory,
            'purchase_history' => $purchaseHistory,
        ]);
    }

    /**
     * Stream side-by-side Branch Comparison CSV export.
     */
    public function exportCsv(Request $request): StreamedResponse
    {
        $this->ensureAdmin($request);

        $branchMap = $this->getBranchMap();
        $branchIds = array_keys($branchMap);
        $baseBranchId = (int) $request->query('base_branch_id', $branchIds[0] ?? 0);
        if (! isset($branchMap[$baseBranchId]) && ! empty($branchIds)) {
            $baseBranchId = $branchIds[0];
        }

        $search = trim((string) $request->query('search', ''));
        $categoryName = trim((string) $request->query('category_name', ''));
        $brandName = trim((string) $request->query('brand_name', ''));
        $stockFilter = trim((string) $request->query('stock_filter', 'all'));
        $hasBarcode = trim((string) $request->query('has_barcode', 'all'));
        $sort = trim((string) $request->query('sort', 'id_desc'));

        $unitMap = Unit::pluck('unit_name', 'id')->all();
        $categoryMap = Category::whereIn('branch_id', $branchIds)->pluck('name', 'id')->all();
        $brandMap = Brand::whereIn('branch_id', $branchIds)->pluck('name', 'id')->all();
        $catIds = $this->resolveCategoryIds($categoryName, $branchIds);
        $brandIds = $this->resolveBrandIds($brandName, $branchIds);

        $filename = 'branch-product-compare-' . now()->format('Y-m-d-His') . '.csv';

        return response()->streamDownload(function () use (
            $branchIds,
            $branchMap,
            $baseBranchId,
            $search,
            $catIds,
            $brandIds,
            $stockFilter,
            $hasBarcode,
            $sort,
            $unitMap,
            $categoryMap,
            $brandMap
        ) {
            $handle = fopen('php://output', 'w');
            fwrite($handle, "\xEF\xBB\xBF");

            $headers = ['Product Name', 'Hindi Name', 'SKU', 'Product Code', 'HSN', 'Category', 'Brand', 'Unit'];
            foreach ($branchIds as $bid) {
                $bn = $branchMap[$bid]['name'];
                $headers[] = "$bn Qty";
                $headers[] = "$bn Sale Price";
                $headers[] = "$bn MRP";
                $headers[] = "$bn Purchase Price";
                $headers[] = "$bn Barcodes";
                $headers[] = "$bn Batch";
            }
            $headers[] = 'Total Qty';
            $headers[] = 'Qty Differs';
            $headers[] = 'Price Differs';
            fputcsv($handle, $headers);

            $baseQuery = DB::table('products')
                ->select($this->productSelectCols())
                ->where('isDeleted', 0)
                ->where('branch_id', $baseBranchId);

            $this->applyCommonProductFilters($baseQuery, $catIds, $brandIds, $hasBarcode);
            if ($search !== '') {
                $this->applySearchToQuery($baseQuery, $search);
            }
            if ($stockFilter === 'base_in_stock') {
                $baseQuery->where('quantity', '>', 0);
            } elseif ($stockFilter === 'base_out_of_stock') {
                $baseQuery->where(function ($q) {
                    $q->where('quantity', '<=', 0)->orWhereNull('quantity');
                });
            }
            $this->applySortToQuery($baseQuery, $sort);

            $baseQuery->chunk(500, function ($chunk) use (
                $handle,
                $branchIds,
                $branchMap,
                $categoryMap,
                $brandMap,
                $unitMap,
                $stockFilter
            ) {
                $rows = $this->hydrateComparisonRows($chunk, $branchIds, $branchMap, $categoryMap, $brandMap, $unitMap);
                foreach ($rows as $r) {
                    if (! $this->passesComparisonFilter($r, $stockFilter)) {
                        continue;
                    }
                    $line = [
                        $r['name'],
                        $r['name_hindi'] ?? '',
                        $r['SKU'] ?? '',
                        $r['product_code'] ?? '',
                        $r['hsn_code'] ?? '',
                        $r['category_name'] ?? '',
                        $r['brand_name'] ?? '',
                        $r['unit_name'] ?? '',
                    ];
                    foreach ($branchIds as $bid) {
                        $cell = $r['branches'][$bid] ?? null;
                        if ($cell && ! empty($cell['exists'])) {
                            $line[] = $cell['quantity'];
                            $line[] = $cell['price'];
                            $line[] = $cell['mrp'];
                            $line[] = $cell['purchase_price'];
                            $line[] = $cell['raw_barcode'] ?? '';
                            $line[] = $cell['batch_no'] ?? '';
                        } else {
                            $line[] = 'Not in Branch';
                            $line[] = '';
                            $line[] = '';
                            $line[] = '';
                            $line[] = '';
                            $line[] = '';
                        }
                    }
                    $line[] = $r['total_qty'];
                    $line[] = $r['qty_differs'] ? 'Yes' : 'No';
                    $line[] = $r['price_differs'] ? 'Yes' : 'No';
                    fputcsv($handle, $line);
                }
            });

            fclose($handle);
        }, $filename, [
            'Content-Type' => 'text/csv; charset=UTF-8',
        ]);
    }

    private function productSelectCols(): array
    {
        return [
            'id', 'branch_id', 'vendor_id', 'category_id', 'brand_id', 'unit_id', 'secondary_unit_id',
            'conversion_rate', 'name', 'name_hindi', 'SKU', 'product_code', 'hsn_code',
            'barcode', 'barcode_details', 'batch_no', 'label_code', 'label_reference', 'label_size',
            'price', 'mrp', 'purchase_price', 'cost_price', 'landing_cost',
            'quantity', 'minimum_stock_qty', 'tax_rate', 'sale_discount', 'discount_type',
            'item_location', 'item_type', 'availablility', 'status', 'images', 'created_at', 'updated_at',
        ];
    }

    private function resolveCategoryIds(string $categoryName, array $branchIds): ?array
    {
        if ($categoryName === '') {
            return null;
        }

        return Category::where('isDeleted', 0)
            ->whereIn('branch_id', $branchIds)
            ->where('name', $categoryName)
            ->pluck('id')
            ->all();
    }

    private function resolveBrandIds(string $brandName, array $branchIds): ?array
    {
        if ($brandName === '') {
            return null;
        }

        return Brand::where('isDeleted', 0)
            ->whereIn('branch_id', $branchIds)
            ->where('name', $brandName)
            ->pluck('id')
            ->all();
    }

    private function applyCommonProductFilters($query, ?array $catIds, ?array $brandIds, string $hasBarcode): void
    {
        if ($catIds !== null) {
            if (! empty($catIds)) {
                $query->whereIn('category_id', $catIds);
            } else {
                $query->whereRaw('1 = 0');
            }
        }
        if ($brandIds !== null) {
            if (! empty($brandIds)) {
                $query->whereIn('brand_id', $brandIds);
            } else {
                $query->whereRaw('1 = 0');
            }
        }
        if ($hasBarcode === 'yes') {
            $query->whereNotNull('barcode')->whereRaw("TRIM(barcode) != ''");
        } elseif ($hasBarcode === 'no') {
            $query->where(function ($q) {
                $q->whereNull('barcode')->orWhereRaw("TRIM(barcode) = ''");
            });
        }
    }

    private function applySortToQuery($query, string $sort): void
    {
        match ($sort) {
            'qty_desc' => $query->orderByDesc('quantity')->orderByDesc('id'),
            'qty_asc' => $query->orderBy('quantity')->orderByDesc('id'),
            'name_asc' => $query->orderBy('name')->orderBy('id'),
            'updated_desc' => $query->orderByDesc('updated_at')->orderByDesc('id'),
            default => $query->orderByDesc('id'),
        };
    }

    /**
     * Cross-branch SQL grouping + pagination for Search, Price Differs, Qty Differs, In Stock in Any Branch, Missing in Branch.
     */
    private function queryCrossBranchComparison(
        array $branchIds,
        array $branchMap,
        int $baseBranchId,
        string $search,
        ?array $catIds,
        ?array $brandIds,
        string $hasBarcode,
        string $stockFilter,
        string $sort,
        int $perPage,
        int $page,
        array $categoryMap,
        array $brandMap,
        array $unitMap
    ): array {
        $matchExpr = "COALESCE(NULLIF(TRIM(SKU), ''), NULLIF(TRIM(product_code), ''), LOWER(TRIM(name)))";
        $branchCount = count($branchIds);
        $safeBaseId = (int) $baseBranchId;

        $inner = DB::table('products')
            ->selectRaw("
                id, branch_id, name, price, mrp, purchase_price, quantity, updated_at,
                {$matchExpr} as match_key
            ")
            ->where('isDeleted', 0)
            ->whereIn('branch_id', $branchIds);

        $this->applyCommonProductFilters($inner, $catIds, $brandIds, $hasBarcode);

        if ($search !== '') {
            $this->applySearchToQuery($inner, $search);
        }

        $groupQuery = DB::query()
            ->fromSub($inner, 'p')
            ->selectRaw("
                p.match_key,
                MAX(CASE WHEN p.branch_id = {$safeBaseId} THEN p.id ELSE 0 END) as base_pid,
                MAX(p.id) as fallback_pid,
                SUM(COALESCE(p.quantity, 0)) as total_qty,
                MAX(p.updated_at) as max_updated_at,
                MAX(p.name) as sort_name
            ")
            ->groupBy('p.match_key');

        if ($stockFilter === 'price_differs') {
            $groupQuery->havingRaw('
                MIN(ROUND(COALESCE(p.price, 0), 2)) <> MAX(ROUND(COALESCE(p.price, 0), 2))
                OR MIN(ROUND(COALESCE(p.mrp, 0), 2)) <> MAX(ROUND(COALESCE(p.mrp, 0), 2))
                OR MIN(ROUND(COALESCE(p.purchase_price, 0), 2)) <> MAX(ROUND(COALESCE(p.purchase_price, 0), 2))
            ');
        } elseif ($stockFilter === 'qty_differs') {
            $groupQuery->havingRaw('MIN(ROUND(COALESCE(p.quantity, 0), 3)) <> MAX(ROUND(COALESCE(p.quantity, 0), 3))');
        } elseif ($stockFilter === 'any_diff') {
            $groupQuery->havingRaw("
                MIN(ROUND(COALESCE(p.quantity, 0), 3)) <> MAX(ROUND(COALESCE(p.quantity, 0), 3))
                OR MIN(ROUND(COALESCE(p.price, 0), 2)) <> MAX(ROUND(COALESCE(p.price, 0), 2))
                OR MIN(ROUND(COALESCE(p.mrp, 0), 2)) <> MAX(ROUND(COALESCE(p.mrp, 0), 2))
                OR MIN(ROUND(COALESCE(p.purchase_price, 0), 2)) <> MAX(ROUND(COALESCE(p.purchase_price, 0), 2))
                OR COUNT(DISTINCT p.branch_id) < {$branchCount}
            ");
        } elseif ($stockFilter === 'in_any') {
            $groupQuery->havingRaw('MAX(COALESCE(p.quantity, 0)) > 0');
        } elseif ($stockFilter === 'missing_in_branch') {
            $groupQuery->havingRaw("COUNT(DISTINCT p.branch_id) < {$branchCount}");
        }

        $total = DB::query()->fromSub($groupQuery, 'grp')->count();

        $lastPage = max(1, (int) ceil($total / $perPage));
        $page = min($page, $lastPage);
        $offset = ($page - 1) * $perPage;

        match ($sort) {
            'qty_desc' => $groupQuery->orderByDesc('total_qty')->orderByDesc('fallback_pid'),
            'qty_asc' => $groupQuery->orderBy('total_qty')->orderByDesc('fallback_pid'),
            'name_asc' => $groupQuery->orderBy('sort_name')->orderBy('fallback_pid'),
            'updated_desc' => $groupQuery->orderByDesc('max_updated_at')->orderByDesc('fallback_pid'),
            default => $groupQuery->orderByDesc('fallback_pid'),
        };

        $pagedGroups = $groupQuery->skip($offset)->take($perPage)->get();

        $repIds = $pagedGroups->map(fn ($g) => (int) ($g->base_pid ?: $g->fallback_pid))->filter()->unique()->values()->all();
        $repMap = ! empty($repIds)
            ? DB::table('products')->select($this->productSelectCols())->whereIn('id', $repIds)->get()->keyBy('id')
            : collect();

        $orderedReps = collect($repIds)->map(fn ($id) => $repMap->get($id))->filter()->values();
        $rows = $this->hydrateComparisonRows($orderedReps, $branchIds, $branchMap, $categoryMap, $brandMap, $unitMap);

        return [
            'status' => true,
            'branches' => array_values($branchMap),
            'base_branch_id' => $baseBranchId,
            'data' => $rows,
            'pagination' => [
                'current_page' => $page,
                'last_page' => $lastPage,
                'per_page' => $perPage,
                'total' => $total,
                'from' => $total > 0 ? $offset + 1 : 0,
                'to' => min($offset + $perPage, $total),
            ],
        ];
    }

    private function hydrateComparisonRows(
        Collection $items,
        array $branchIds,
        array $branchMap,
        array $categoryMap,
        array $brandMap,
        array $unitMap
    ): array {
        if ($items->isEmpty()) {
            return [];
        }

        $peerLookup = $this->fetchPeersRawMap($items, $branchIds);
        $allBranchPids = [];
        foreach ($items as $item) {
            $allBranchPids[] = $item->id;
            foreach (($peerLookup[$item->id] ?? []) as $peer) {
                $allBranchPids[] = $peer->id;
            }
        }
        $allBranchPids = array_values(array_unique($allBranchPids));

        $invCounts = DB::table('product_inventory')
            ->selectRaw('product_id, COUNT(*) as cnt')
            ->whereIn('product_id', $allBranchPids)
            ->groupBy('product_id')
            ->pluck('cnt', 'product_id');

        $bhCounts = DB::table('product_barcode_histories')
            ->selectRaw('product_id, COUNT(*) as cnt')
            ->whereIn('product_id', $allBranchPids)
            ->groupBy('product_id')
            ->pluck('cnt', 'product_id');

        $variantsMap = ProductVariant::query()
            ->whereIn('product_id', $allBranchPids)
            ->get(['id', 'product_id', 'size', 'color', 'qty', 'price', 'barcode'])
            ->groupBy('product_id');

        $rows = [];
        foreach ($items as $base) {
            $byBranch = $peerLookup[$base->id] ?? [];
            $byBranch[$base->branch_id] = $base;
            $rows[] = $this->formatComparisonRow(
                $base,
                $byBranch,
                $branchIds,
                $branchMap,
                $categoryMap,
                $brandMap,
                $unitMap,
                $invCounts,
                $bhCounts,
                $variantsMap
            );
        }

        return $rows;
    }

    private function applySearchToQuery($query, string $search): void
    {
        $like = '%' . addcslashes($search, '%_\\') . '%';
        $compact = preg_replace('/\s+/', '', $search) ?: $search;
        $likeCompact = '%' . addcslashes($compact, '%_\\') . '%';

        $query->where(function ($q) use ($search, $like, $compact, $likeCompact) {
            $q->where('name', 'like', $like)
                ->orWhere('name_hindi', 'like', $like)
                ->orWhere('SKU', 'like', $like)
                ->orWhere('product_code', 'like', $like)
                ->orWhere('barcode', 'like', $like)
                ->orWhere('barcode', $search)
                ->orWhereRaw("FIND_IN_SET(?, REPLACE(IFNULL(barcode, ''), ' ', '')) > 0", [$compact])
                ->orWhere('batch_no', 'like', $like)
                ->orWhere('label_code', 'like', $like)
                ->orWhere('hsn_code', 'like', $like)
                ->orWhereRaw("REPLACE(IFNULL(name, ''), ' ', '') LIKE ?", [$likeCompact]);
        });
    }

    private function parseBarcodes(?string $barcodeStr, $barcodeDetailsRaw): array
    {
        $details = $this->decodeJson($barcodeDetailsRaw);
        $codes = [];

        if ($barcodeStr !== null && trim($barcodeStr) !== '') {
            foreach (explode(',', $barcodeStr) as $part) {
                $b = trim($part);
                if ($b !== '' && ! in_array($b, $codes, true)) {
                    $codes[] = $b;
                }
            }
        }

        if (is_array($details)) {
            foreach (array_keys($details) as $k) {
                $b = trim((string) $k);
                if ($b !== '' && ! in_array($b, $codes, true)) {
                    $codes[] = $b;
                }
            }
        }

        $result = [];
        foreach ($codes as $code) {
            $d = (is_array($details) && isset($details[$code]) && is_array($details[$code])) ? $details[$code] : [];
            $result[] = [
                'code' => $code,
                'price' => $d['price'] ?? null,
                'mrp' => $d['mrp'] ?? null,
                'batch_no' => $d['batch_no'] ?? null,
                'label_code' => $d['label_code'] ?? null,
                'label_reference' => $d['label_reference'] ?? null,
                'qty' => $d['quantity'] ?? null,
                'specific_qty' => $d['specific_qty'] ?? null,
            ];
        }

        return $result;
    }

    private function decodeJson($raw): ?array
    {
        if (is_array($raw)) {
            return $raw;
        }
        if (is_string($raw) && trim($raw) !== '') {
            $decoded = json_decode($raw, true);

            return is_array($decoded) ? $decoded : null;
        }

        return null;
    }

    private function resolveFirstImage($imagesRaw): string
    {
        $decoded = $this->decodeJson($imagesRaw);
        if (is_array($decoded) && count($decoded) > 0) {
            $first = trim((string) reset($decoded));
            if ($first !== '') {
                return image_path('storage/' . ltrim($first, '/'));
            }
        } elseif (is_string($imagesRaw) && trim($imagesRaw) !== '' && trim($imagesRaw) !== '[]') {
            return image_path('storage/' . ltrim(trim($imagesRaw), '/'));
        }

        return image_path('admin/assets/img/product/noimage.png');
    }

    /**
     * Batch-resolve counterpart products in other branches for a small page of items.
     *
     * @return array<int, array<int, object>> keyed by [sourceProductId][branchId]
     */
    private function fetchPeersRawMap(Collection $items, array $branchIds): array
    {
        $skus = $items->pluck('SKU')->map(fn ($v) => trim((string) $v))->filter()->unique()->values()->all();
        $codes = $items->pluck('product_code')->map(fn ($v) => trim((string) $v))->filter()->unique()->values()->all();
        $barcodes = $items->pluck('barcode')->map(fn ($v) => trim((string) $v))->filter()->unique()->values()->all();
        $names = $items->pluck('name')->map(fn ($v) => trim((string) $v))->filter()->unique()->values()->all();

        if (empty($skus) && empty($codes) && empty($barcodes) && empty($names)) {
            return [];
        }

        $candidates = DB::table('products')
            ->select($this->productSelectCols())
            ->where('isDeleted', 0)
            ->whereIn('branch_id', $branchIds)
            ->where(function ($q) use ($skus, $codes, $barcodes, $names) {
                $first = true;
                if (! empty($skus)) {
                    $q->whereIn('SKU', $skus);
                    $first = false;
                }
                if (! empty($codes)) {
                    $first ? $q->whereIn('product_code', $codes) : $q->orWhereIn('product_code', $codes);
                    $first = false;
                }
                if (! empty($barcodes)) {
                    $first ? $q->whereIn('barcode', $barcodes) : $q->orWhereIn('barcode', $barcodes);
                    $first = false;
                }
                if (! empty($names)) {
                    $first ? $q->whereIn('name', $names) : $q->orWhereIn('name', $names);
                }
            })
            ->get();

        $bySku = [];
        $byCode = [];
        $byBarcode = [];
        $byName = [];

        foreach ($candidates as $c) {
            $sku = mb_strtolower(trim((string) ($c->SKU ?? '')));
            if ($sku !== '') {
                $bySku[$sku][$c->branch_id] ??= $c;
            }
            $code = mb_strtolower(trim((string) ($c->product_code ?? '')));
            if ($code !== '') {
                $byCode[$code][$c->branch_id] ??= $c;
            }
            $bc = mb_strtolower(trim((string) ($c->barcode ?? '')));
            if ($bc !== '') {
                $byBarcode[$bc][$c->branch_id] ??= $c;
            }
            $nm = mb_strtolower(trim((string) ($c->name ?? '')));
            if ($nm !== '') {
                $byName[$nm][$c->branch_id] ??= $c;
            }
        }

        $result = [];
        foreach ($items as $item) {
            $peers = [];
            $sku = mb_strtolower(trim((string) ($item->SKU ?? '')));
            $code = mb_strtolower(trim((string) ($item->product_code ?? '')));
            $bc = mb_strtolower(trim((string) ($item->barcode ?? '')));
            $nm = mb_strtolower(trim((string) ($item->name ?? '')));

            foreach ($branchIds as $bid) {
                if ((int) $bid === (int) $item->branch_id) {
                    $peers[$bid] = $item;
                    continue;
                }
                $match = null;
                if ($sku !== '' && isset($bySku[$sku][$bid])) {
                    $match = $bySku[$sku][$bid];
                } elseif ($code !== '' && isset($byCode[$code][$bid])) {
                    $match = $byCode[$code][$bid];
                } elseif ($bc !== '' && isset($byBarcode[$bc][$bid])) {
                    $match = $byBarcode[$bc][$bid];
                } elseif ($nm !== '' && isset($byName[$nm][$bid])) {
                    $match = $byName[$nm][$bid];
                }
                if ($match) {
                    $peers[$bid] = $match;
                }
            }
            $result[$item->id] = $peers;
        }

        return $result;
    }

    private function findMatchedProductsAcrossBranches(Product $product, array $branchIds): array
    {
        $sku = trim((string) ($product->SKU ?? ''));
        $code = trim((string) ($product->product_code ?? ''));
        $barcode = trim((string) ($product->barcode ?? ''));
        $name = trim((string) ($product->name ?? ''));

        $candidates = Product::query()
            ->where('isDeleted', 0)
            ->whereIn('branch_id', $branchIds)
            ->where(function ($q) use ($product, $sku, $code, $barcode, $name) {
                $q->where('id', $product->id);
                if ($sku !== '') {
                    $q->orWhere('SKU', $sku);
                }
                if ($code !== '') {
                    $q->orWhere('product_code', $code);
                }
                if ($barcode !== '') {
                    $q->orWhere('barcode', $barcode);
                }
                if ($name !== '') {
                    $q->orWhere('name', $name);
                }
            })
            ->get();

        $byBranch = [];
        $byBranch[$product->branch_id] = $product;

        foreach ($branchIds as $bid) {
            if (isset($byBranch[$bid])) {
                continue;
            }
            $branchCandidates = $candidates->where('branch_id', $bid);
            if ($branchCandidates->isEmpty()) {
                continue;
            }
            $match = null;
            if ($sku !== '') {
                $match = $branchCandidates->first(fn ($c) => strcasecmp(trim((string) $c->SKU), $sku) === 0);
            }
            if (! $match && $code !== '') {
                $match = $branchCandidates->first(fn ($c) => strcasecmp(trim((string) $c->product_code), $code) === 0);
            }
            if (! $match && $barcode !== '') {
                $match = $branchCandidates->first(fn ($c) => strcasecmp(trim((string) $c->barcode), $barcode) === 0);
            }
            if (! $match && $name !== '') {
                $match = $branchCandidates->first(fn ($c) => strcasecmp(trim((string) $c->name), $name) === 0);
            }
            if ($match) {
                $byBranch[$bid] = $match;
            }
        }

        return $byBranch;
    }

    private function formatComparisonRow(
        object $base,
        array $byBranch,
        array $branchIds,
        array $branchMap,
        array $categoryMap,
        array $brandMap,
        array $unitMap,
        Collection $invCounts,
        Collection $bhCounts,
        Collection $variantsMap
    ): array {
        $branchCells = [];
        $totalQty = 0.0;
        $qtys = [];
        $salePrices = [];
        $mrpPrices = [];
        $purchasePrices = [];
        $barcodesSet = [];
        $totalInvLogs = 0;
        $totalBcLogs = 0;

        foreach ($branchIds as $bid) {
            $row = $byBranch[$bid] ?? null;
            if ($row) {
                $q = (float) ($row->quantity ?? 0);
                $sale = $row->price !== null ? round((float) $row->price, 2) : 0.0;
                $mrp = $row->mrp !== null ? round((float) $row->mrp, 2) : 0.0;
                $pur = $row->purchase_price !== null ? round((float) $row->purchase_price, 2) : 0.0;
                $invC = (int) ($invCounts[$row->id] ?? 0);
                $bhC = (int) ($bhCounts[$row->id] ?? 0);

                $totalQty += $q;
                $qtys[] = round($q, 3);
                $salePrices[] = $sale;
                $mrpPrices[] = $mrp;
                $purchasePrices[] = $pur;
                $barcodesSet[] = trim((string) ($row->barcode ?? ''));
                $totalInvLogs += $invC;
                $totalBcLogs += $bhC;

                $vars = $variantsMap->get($row->id, collect());

                $branchCells[$bid] = [
                    'exists' => true,
                    'branch_id' => (int) $bid,
                    'branch_name' => $branchMap[$bid]['name'],
                    'product_id' => (int) $row->id,
                    'quantity' => $q,
                    'minimum_stock_qty' => (float) ($row->minimum_stock_qty ?? 0),
                    'price' => $row->price !== null ? (float) $row->price : null,
                    'mrp' => $row->mrp !== null ? (float) $row->mrp : null,
                    'purchase_price' => $row->purchase_price !== null ? (float) $row->purchase_price : null,
                    'tax_rate' => $row->tax_rate !== null ? (float) $row->tax_rate : null,
                    'barcodes' => $this->parseBarcodes($row->barcode, $row->barcode_details),
                    'raw_barcode' => $row->barcode,
                    'batch_no' => $row->batch_no,
                    'label_code' => $row->label_code,
                    'label_reference' => $row->label_reference,
                    'item_location' => $row->item_location,
                    'status' => $row->status,
                    'inv_count' => $invC,
                    'barcode_history_count' => $bhC,
                    'variants' => $vars->map(fn ($v) => [
                        'id' => (int) $v->id,
                        'size' => $v->size,
                        'color' => $v->color,
                        'qty' => (float) $v->qty,
                        'price' => $v->price !== null ? (float) $v->price : null,
                        'barcode' => $v->barcode,
                    ])->values()->all(),
                    'updated_at' => $row->updated_at ? Carbon::parse($row->updated_at)->format('d-M-Y') : null,
                ];
            } else {
                $branchCells[$bid] = [
                    'exists' => false,
                    'branch_id' => (int) $bid,
                    'branch_name' => $branchMap[$bid]['name'],
                    'product_id' => null,
                    'quantity' => null,
                ];
            }
        }

        $qtyDiffers = count(array_unique($qtys)) > 1;
        $saleDiffers = count(array_unique($salePrices)) > 1;
        $mrpDiffers = count(array_unique($mrpPrices)) > 1;
        $purDiffers = count(array_unique($purchasePrices)) > 1;
        $priceDiffers = $saleDiffers || $mrpDiffers || $purDiffers;
        $barcodeDiffers = count(array_unique($barcodesSet)) > 1;
        $missingInBranch = count($qtys) < count($branchIds);

        return [
            'primary_product_id' => (int) $base->id,
            'name' => $base->name ?: 'N/A',
            'name_hindi' => $base->name_hindi,
            'image_url' => $this->resolveFirstImage($base->images),
            'SKU' => $base->SKU,
            'product_code' => $base->product_code,
            'hsn_code' => $base->hsn_code,
            'category_name' => $categoryMap[$base->category_id] ?? null,
            'brand_name' => $brandMap[$base->brand_id] ?? null,
            'unit_name' => $unitMap[$base->unit_id] ?? null,
            'barcodes' => $this->parseBarcodes($base->barcode, $base->barcode_details),
            'total_qty' => round($totalQty, 3),
            'qty_differs' => $qtyDiffers,
            'sale_differs' => $saleDiffers,
            'mrp_differs' => $mrpDiffers,
            'pur_differs' => $purDiffers,
            'price_differs' => $priceDiffers,
            'barcode_differs' => $barcodeDiffers,
            'missing_in_branch' => $missingInBranch,
            'has_mismatch' => $qtyDiffers || $priceDiffers || $missingInBranch,
            'total_inv_logs' => $totalInvLogs,
            'total_bc_logs' => $totalBcLogs,
            'branches' => $branchCells,
        ];
    }

    private function passesComparisonFilter(array $entry, string $stockFilter): bool
    {
        return match ($stockFilter) {
            'price_differs' => ! empty($entry['price_differs']),
            'qty_differs' => ! empty($entry['qty_differs']),
            'any_diff' => ! empty($entry['has_mismatch']),
            'missing_in_branch' => ! empty($entry['missing_in_branch']),
            'in_any' => collect($entry['branches'])->contains(fn ($c) => ! empty($c['exists']) && (float) ($c['quantity'] ?? 0) > 0),
            default => true,
        };
    }

    private function paginationMeta($paginated): array
    {
        return [
            'current_page' => $paginated->currentPage(),
            'last_page' => $paginated->lastPage(),
            'per_page' => $paginated->perPage(),
            'total' => $paginated->total(),
            'from' => $paginated->firstItem() ?? 0,
            'to' => $paginated->lastItem() ?? 0,
        ];
    }
}
