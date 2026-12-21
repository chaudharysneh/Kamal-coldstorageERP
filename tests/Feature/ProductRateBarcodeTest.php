<?php

namespace Tests\Feature;

use App\Http\Controllers\api\ProductController;
use App\Http\Controllers\api\SalesController;
use App\Models\Product;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Validator;
use Tests\TestCase;

class ProductRateBarcodeTest extends TestCase
{
    public function test_rate_barcode_preserves_both_scan_prices_across_edits(): void
    {
        config(['database.connections.rate_test' => ['driver' => 'sqlite', 'database' => ':memory:']]);
        Schema::connection('rate_test')->create('products', function (Blueprint $table) {
            $table->id();
            $table->string('barcode');
            $table->decimal('price', 12, 2);
            $table->json('selling_prices');
            $table->json('barcode_details')->nullable();
            $table->timestamps();
        });

        $skip = Product::$skipBarcodeHistory;
        Product::$skipBarcodeHistory = true;
        try {
            $extra = ['price' => 885, 'mrp' => 900, 'barcode' => '22222'];
            $product = Product::on('rate_test')->create([
                'price' => 800, 'barcode' => '11111,22222',
                'barcode_details' => ['11111' => ['price' => 800, 'batch_no' => 'A']],
                'selling_prices' => Product::buildSellingPrices(800, [$extra]),
            ])->refresh();
            $sales = app(SalesController::class);
            $scan = new \ReflectionMethod($sales, 'applyBarcodeDetailsOverride');
            $this->assertEquals(800, $scan->invoke($sales, clone $product, '11111')->price);
            $second = $scan->invoke($sales, clone $product, '22222');
            $this->assertEquals(885, $second->price);
            $this->assertEquals(900, $second->mrp);
            $this->assertSame('Rate 2', $product->selling_prices[1]['name']);
            $this->assertSame(['11111', '22222'], array_column($product->sellingPriceOptions(), 'barcode'));
            $this->assertSame('22222', $product->barcodeForSalePrice(885, '11111'));
            $this->assertSame('11111', $product->barcodeForSalePrice(800));
            $this->assertNull($product->barcodeForSalePrice(777));
            $product->update(['price' => 810, 'selling_prices' => Product::buildSellingPrices(810, [$extra])]);
            $this->assertEquals(885, $product->refresh()->barcode_details['22222']['price']);
            $this->assertEquals(810, $product->barcode_details['11111']['price']);
            $this->assertSame('A', $product->barcode_details['11111']['batch_no']);
            $extra['price'] = 895;
            $product->update(['selling_prices' => Product::buildSellingPrices(810, [$extra])]);
            $this->assertEquals(895, $product->refresh()->barcode_details['22222']['price']);
            $this->assertEquals(810, $product->price);
            $product->update(['barcode' => '11111']);
            $this->assertArrayNotHasKey('barcode', $product->refresh()->selling_prices[1]);
            $this->assertArrayNotHasKey('22222', $product->barcode_details);
        } finally {
            Product::$skipBarcodeHistory = $skip;
        }
    }

    public function test_mixed_rate_sale_and_edit_use_separate_quantities(): void
    {
        $product = new Product([
            'price' => 800, 'quantity' => 15, 'barcode' => '11111,22222',
            'selling_prices' => Product::buildSellingPrices(800, [
                ['price' => 885, 'barcode' => '22222', 'qty' => 7, 'mrp' => 900],
            ], 850, null, 15),
        ]);
        $product->applyRateSales([['price' => 885, 'qty' => 2]], 14);
        $this->assertEquals(14, $product->rateStockValue(800));
        $this->assertEquals(5, $product->rateStockValue(885));
        $product->adjustRateStock(2, 885);
        $this->assertEquals(14, $product->rateStockValue(800));
        $this->assertEquals(7, $product->rateStockValue(885));
    }

    public function test_edit_allows_unchanged_rate_barcode_with_legacy_duplicate_data(): void
    {
        config(['database.connections.rate_test' => ['driver' => 'sqlite', 'database' => ':memory:']]);
        $originalDefault = config('database.default');
        config(['database.default' => 'rate_test']);
        Schema::connection('rate_test')->create('products', function (Blueprint $table) {
            $table->id();
            $table->string('barcode');
            $table->decimal('price', 12, 2)->nullable();
            $table->json('selling_prices')->nullable();
            $table->json('barcode_details')->nullable();
            $table->timestamps();
        });

        $skip = Product::$skipBarcodeHistory;
        Product::$skipBarcodeHistory = true;
        try {
            $product = Product::create([
                'price' => 800,
                'barcode' => '11111,22222',
                'selling_prices' => Product::buildSellingPrices(800, [
                    ['price' => 885, 'barcode' => '22222'],
                ]),
            ]);
            Product::create(['barcode' => '22222']);

            $validate = new \ReflectionMethod(ProductController::class, 'validateRateBarcodes');
            $unchangedCode = Validator::make([], []);
            $validate->invoke(app(ProductController::class), $unchangedCode, Request::create('/', 'POST', [
                'barcode' => '11111,22222',
                'selling_rates' => [['name' => 'Rate 2', 'price' => 885, 'barcode' => '22222']],
            ]), $product->id);
            $this->assertFalse($unchangedCode->errors()->has('barcode'));

            $newDuplicate = Validator::make([], []);
            $validate->invoke(app(ProductController::class), $newDuplicate, Request::create('/', 'POST', [
                'barcode' => '11111,22222',
                'selling_rates' => [['name' => 'Rate 2', 'price' => 885, 'barcode' => '22222']],
            ]));
            $this->assertTrue($newDuplicate->errors()->has('barcode'));
        } finally {
            Product::$skipBarcodeHistory = $skip;
            config(['database.default' => $originalDefault]);
        }
    }
}
