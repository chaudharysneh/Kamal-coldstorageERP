<?php

namespace App\Exports;

use App\Models\Product;
use Illuminate\Support\Collection;

class ProductBarcodeColumns
{
    public static function values(?string $barcode): array
    {
        return array_values(array_filter(
            array_map('trim', explode(',', $barcode ?? '')),
            static fn (string $value) => $value !== ''
        ));
    }

    public static function countFor(Collection $products): int
    {
        $count = 1;

        foreach ($products as $product) {
            foreach (self::rows($product) as $variant) {
                $barcode = $variant === null ? $product->barcode : $variant->barcode;
                $count = max($count, count(self::values($barcode)));
            }
        }

        return $count;
    }

    public static function rows(Product $product): iterable
    {
        return $product->variants->isEmpty() ? [null] : $product->variants;
    }
}
