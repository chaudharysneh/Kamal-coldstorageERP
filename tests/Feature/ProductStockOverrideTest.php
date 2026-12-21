<?php

namespace Tests\Feature;

use App\Models\Product;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class ProductStockOverrideTest extends TestCase
{
    public function test_manual_stock_survives_quantity_changes_until_cleared(): void
    {
        config(['database.connections.stock_test' => ['driver' => 'sqlite', 'database' => ':memory:']]);
        $schema = Schema::connection('stock_test');
        $schema->create('products', function (Blueprint $table) {
            $table->id();
            $table->string('barcode');
            $table->decimal('quantity', 12, 2);
            $table->string('availablility');
            $table->string('stock_override')->nullable();
            $table->timestamps();
        });

        $skip = Product::$skipBarcodeHistory;
        Product::$skipBarcodeHistory = true;
        try {
            $product = Product::on('stock_test')->create([
                'barcode' => 'test', 'quantity' => -3, 'stock_override' => 'in_stock',
            ]);
            $this->assertSame('in_stock', $product->refresh()->availablility);
            $this->assertEquals(-3, $product->quantity);
            $product->update(['quantity' => 0, 'availablility' => 'out_stock']);
            $this->assertSame('in_stock', $product->refresh()->availablility);
            $product->update(['stock_override' => 'out_stock']);
            $product->update(['quantity' => 15, 'availablility' => 'in_stock']);
            $this->assertSame('out_stock', $product->refresh()->availablility);
            $product->update(['stock_override' => null]);
            $this->assertSame('in_stock', $product->refresh()->availablility);
            $this->assertEquals(15, $product->quantity);
            $product->update(['quantity' => -1]);
            $this->assertSame('out_stock', $product->refresh()->availablility);
        } finally {
            Product::$skipBarcodeHistory = $skip;
        }
    }
}
