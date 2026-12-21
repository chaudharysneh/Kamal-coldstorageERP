<?php

namespace Tests\Feature;

use App\Services\ProductBuyerReport;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class ProductBuyerReportTest extends TestCase
{
    public function test_buyer_totals_count_each_bill_and_return_once(): void
    {
        config(['database.connections.buyer_test' => ['driver' => 'sqlite', 'database' => ':memory:']]);
        DB::setDefaultConnection('buyer_test');
        DB::statement('CREATE TABLE users (id INTEGER, name TEXT, company_name TEXT, phone TEXT, customer_code TEXT)');
        DB::statement('CREATE TABLE orders (id INTEGER, user_id INTEGER, branch_id INTEGER, order_number TEXT,
            created_at TEXT, quotation_status TEXT, isDeleted INTEGER DEFAULT 0, transfer_to_branch_id INTEGER, import_party_name TEXT)');
        DB::statement('CREATE TABLE order_items (order_id INTEGER, product_id INTEGER, quantity NUMERIC,
            isDeleted INTEGER DEFAULT 0, is_rental INTEGER DEFAULT 0)');
        DB::statement('CREATE TABLE sales_returns (id INTEGER, order_id INTEGER)');
        DB::statement('CREATE TABLE sales_return_items (sales_return_id INTEGER, product_id INTEGER, quantity NUMERIC)');
        DB::statement("INSERT INTO users VALUES (1, 'Sam', NULL, '10001', 'C01'), (2, 'Sam', NULL, '10002', 'C02')");
        DB::statement("INSERT INTO orders (id,user_id,branch_id,order_number,created_at,quotation_status,isDeleted) VALUES
            (1,1,1,'B1','2026-12-13','sales',0), (2,1,1,'B2','2026-12-01','sales',0),
            (3,2,1,'B3','2026-12-12','sales',0), (4,NULL,1,'B4','2026-12-11','sales',0),
            (5,1,2,'B5','2026-12-14','sales',0), (6,1,1,'B6','2026-12-14','quotation',0),
            (7,1,1,'B7','2026-12-14','sales',1), (8,1,1,'B8','2026-12-14','rental',0)");
        DB::statement('INSERT INTO order_items VALUES
            (1,5,2,0,0),(1,5,3.5,0,0),(1,6,90,0,0),(1,5,80,1,0),(1,5,70,0,1),
            (2,5,1,0,0),(3,5,3,0,0),(4,5,2,0,0),(5,5,9,0,0),(6,5,9,0,0),(7,5,9,0,0),(8,5,9,0,0)');
        DB::statement('INSERT INTO sales_returns VALUES (1,1),(2,1)');
        DB::statement('INSERT INTO sales_return_items VALUES (1,5,1),(2,5,0.5),(2,6,60)');

        $buyers = ProductBuyerReport::forProduct(5, 1);
        $this->assertSame(3, $buyers->total());
        $first = $buyers->first();
        $this->assertSame('C01', $first->customer_code);
        $this->assertEquals(2, $first->invoice_count);
        $this->assertEquals(6.5, $first->purchased_qty);
        $this->assertEquals(1.5, $first->returned_qty);
        $this->assertSame('B1', $first->last_order_number);
        $this->assertSame('Walk-in customer', $buyers->last()->buyer_name);
        $this->assertSame(1, ProductBuyerReport::forProduct(5, 1, '10002')->total());
        $this->assertSame(2, ProductBuyerReport::forProduct(5, 1, 'Sam')->total());
        $this->assertSame(0, ProductBuyerReport::forProduct(50, 1)->total());
        $this->assertSame(1, ProductBuyerReport::forProduct(5, 1, 'B3')->total());
        $this->assertEquals(5, $first->net_qty);

        for ($id = 10; $id <= 22; $id++) {
            DB::table('orders')->insert(['id' => $id, 'user_id' => $id, 'branch_id' => 1, 'quotation_status' => 'sales']);
            DB::table('order_items')->insert(['order_id' => $id, 'product_id' => 5, 'quantity' => $id]);
        }
        $this->assertSame(16, ProductBuyerReport::countForProduct(5, 1));
        $page = ProductBuyerReport::forProduct(5, 1, '', 10, 10, 2, 'asc');
        $this->assertSame(6, $page->count());
        $this->assertEquals(17, $page->first()->net_qty);
        $this->assertSame(16, ProductBuyerReport::forProduct(5, 1, '', 0, 25)->count());
    }
}
