<?php

namespace Tests\Feature;

use App\Http\Controllers\api\ProductController;
use App\Models\Product;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class QuickUpdateRateBarcodeTest extends TestCase
{
    public function test_second_rate_can_be_added_and_repriced_without_replacing_the_first_barcode(): void
    {
        config(['database.connections.quick_rate_test' => ['driver' => 'sqlite', 'database' => ':memory:']]);
        DB::setDefaultConnection('quick_rate_test');
        DB::statement('CREATE TABLE products (id INTEGER PRIMARY KEY, name TEXT, price NUMERIC, mrp NUMERIC,
            quantity NUMERIC, purchase_price NUMERIC, branch_id INTEGER, isDeleted INTEGER DEFAULT 0,
            barcode TEXT, selling_prices TEXT, barcode_details TEXT, created_at TEXT, updated_at TEXT)');
        DB::statement('CREATE TABLE product_variants (id INTEGER, product_id INTEGER, barcode TEXT, size TEXT,
            color TEXT, qty NUMERIC, price NUMERIC, purchase_price NUMERIC)');
        DB::statement('CREATE TABLE users (id INTEGER, name TEXT, isDeleted INTEGER, role TEXT, branch_id INTEGER)');
        Auth::guard('api')->setUser((new User)->forceFill(['id' => 1, 'role' => 'admin']));
        $product = Product::create(['name' => 'Ghee', 'price' => 800, 'quantity' => 5, 'branch_id' => 1, 'barcode' => '11111']);
        $controller = app(ProductController::class);
        $input = ['product_id' => $product->id, 'rate2_price' => 885,
            'rate2_mrp' => 900, 'rate2_barcode' => '22222'];
        $skip = Product::$skipBarcodeHistory;
        Product::$skipBarcodeHistory = true;
        try {
            $save = fn ($data) => $controller->quickUpdateProduct(Request::create('/api/quick-update-product', 'POST', $data));
            $response = $save($input);
            $this->assertSame(200, $response->status(), $response->getContent());
            $this->assertSame('11111,22222', $product->refresh()->barcode);
            $this->assertEquals(885, $product->barcode_details['22222']['price']);
            $this->assertSame(422, $save($input)->status());
            unset($input['rate2_barcode']);
            $input['rate2_price'] = 895;
            $this->assertSame(200, $save($input)->status());
            $this->assertEquals(895, $product->refresh()->barcode_details['22222']['price']);
            $this->assertEquals(800, $product->price);
            $this->assertSame('Ghee', $product->name);
            $this->assertEquals(5, $product->quantity);
        } finally {
            Product::$skipBarcodeHistory = $skip;
        }
    }
}
