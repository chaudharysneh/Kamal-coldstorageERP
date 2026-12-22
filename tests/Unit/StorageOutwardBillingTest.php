<?php

namespace Tests\Unit;

use App\Models\OrderItem;
use App\Services\StorageOutwardBilling;
use Carbon\Carbon;
use Tests\TestCase;

class StorageOutwardBillingTest extends TestCase
{
    private function line(): OrderItem
    {
        return new OrderItem([
            'price' => 15, 'quantity' => 100, 'rent_period' => 'month', 'rent_value' => 1,
            'rent_start_at' => '2026-07-22 02:00:00', 'rent_end_at' => '2026-08-21 02:00:00',
        ]);
    }

    public function test_only_released_units_are_charged_after_the_inclusive_end_date(): void
    {
        $line = $this->line();
        $this->assertNull(StorageOutwardBilling::charge($line, 20, Carbon::parse('2026-08-21 23:59'), 'utilised'));
        $at = Carbon::parse('2026-08-26 18:00');
        $charge = StorageOutwardBilling::charge($line, 20, $at, 'utilised');
        $this->assertEquals(50, $charge['total_amount']);
        $this->assertEquals(300, StorageOutwardBilling::charge($line, 20, $at, 'full')['total_amount']);
        $this->assertEquals(100, $line->quantity);
        $this->assertEquals(6000, StorageOutwardBilling::charge($line, 100, Carbon::parse('2026-12-21'), 'utilised')['total_amount']);
    }

    public function test_hourly_outward_uses_saved_rate_and_tax(): void
    {
        $line = $this->line();
        $line->rent_period = 'hour';
        $line->rent_start_at = '2026-08-21 01:00:00';
        $line->product_gst_details = [['tax_rate' => 10]];
        $charge = StorageOutwardBilling::charge($line, 2, Carbon::parse('2026-08-21 02:30'), 'utilised');
        $this->assertEquals(0.5, $charge['rent_value']);
        $this->assertEquals(1.50, $charge['product_gst_total']);
        $this->assertEquals(16.50, $charge['total_amount']);
    }
}
