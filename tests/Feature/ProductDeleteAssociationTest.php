<?php

namespace Tests\Feature;

use App\Http\Controllers\api\ProductController;
use App\Models\Product;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class ProductDeleteAssociationTest extends TestCase
{
    private function setUpDatabase(): void
    {
        config(['database.connections.product_delete_test' => [
            'driver' => 'sqlite',
            'database' => ':memory:',
        ]]);
        DB::setDefaultConnection('product_delete_test');

        DB::statement('CREATE TABLE products (
            id INTEGER PRIMARY KEY,
            name TEXT,
            branch_id INTEGER,
            isDeleted INTEGER DEFAULT 0,
            created_at TEXT,
            updated_at TEXT
        )');
        DB::statement('CREATE TABLE order_items (
            id INTEGER PRIMARY KEY,
            product_id INTEGER,
            isDeleted INTEGER DEFAULT 0
        )');
        DB::statement('CREATE TABLE purchases (
            id INTEGER PRIMARY KEY,
            item INTEGER,
            isDeleted INTEGER DEFAULT 0
        )');
        DB::statement('CREATE TABLE users (
            id INTEGER PRIMARY KEY,
            name TEXT,
            isDeleted INTEGER DEFAULT 0,
            role TEXT,
            branch_id INTEGER
        )');

        DB::table('users')->insert([
            'id' => 1,
            'name' => 'Admin',
            'isDeleted' => 0,
            'role' => 'admin',
            'branch_id' => 1,
        ]);
        Auth::guard('api')->setUser((new User)->forceFill([
            'id' => 1,
            'role' => 'admin',
            'branch_id' => 1,
        ]));
    }

    public function test_associated_product_is_inactivated_instead_of_rejected(): void
    {
        $this->setUpDatabase();
        $productId = DB::table('products')->insertGetId([
            'name' => 'Associated Product',
            'branch_id' => 1,
            'isDeleted' => 0,
        ]);
        $product = Product::findOrFail($productId);
        DB::table('order_items')->insert([
            'product_id' => $product->id,
            'isDeleted' => 0,
        ]);
        DB::table('purchases')->insert([
            'item' => $product->id,
            'isDeleted' => 0,
        ]);

        $response = app(ProductController::class)->deleteProduct($product->id);

        $this->assertSame(200, $response->status());
        $this->assertSame(1, (int) $product->refresh()->isDeleted);
        $this->assertFalse(Product::where('isDeleted', 0)->whereKey($product->id)->exists());
        $this->assertTrue(DB::table('order_items')->where('product_id', $product->id)->exists());
        $this->assertTrue(DB::table('purchases')->where('item', $product->id)->exists());
    }

    public function test_bulk_delete_inactivates_associated_products(): void
    {
        $this->setUpDatabase();
        $productId = DB::table('products')->insertGetId([
            'name' => 'Associated Product',
            'branch_id' => 1,
            'isDeleted' => 0,
        ]);
        $product = Product::findOrFail($productId);
        DB::table('order_items')->insert([
            'product_id' => $product->id,
            'isDeleted' => 0,
        ]);
        DB::table('purchases')->insert([
            'item' => $product->id,
            'isDeleted' => 0,
        ]);

        $response = app(ProductController::class)->bulkDeleteProducts(
            Request::create('/api/bulkDeleteProducts', 'POST', ['ids' => [$product->id]])
        );

        $this->assertSame(200, $response->status());
        $this->assertSame(1, (int) $product->refresh()->isDeleted);
        $this->assertFalse(Product::where('isDeleted', 0)->whereKey($product->id)->exists());
        $this->assertTrue(DB::table('order_items')->where('product_id', $product->id)->exists());
        $this->assertTrue(DB::table('purchases')->where('item', $product->id)->exists());
    }
}
