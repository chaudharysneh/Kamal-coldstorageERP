<?php

namespace Tests\Unit;

use App\Services\RentalBilling;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class RentalBillingTest extends TestCase
{
    public function test_monthly_rent_for_one_hundred_bags(): void
    {
        foreach ([[1, 50, 1500], [30, 1500, 1500], [35, 1750, 3000], [45, 2250, 3000], [60, 3000, 3000]] as [$days, $used, $full]) {
            $start = '2026-12-22 12:00';
            $end = now()->parse($start)->addDays($days);
            foreach (['utilised' => $used, 'full' => $full] as $mode => $amount) {
                $this->assertEquals($amount, round(100 * 15 * RentalBilling::periods($start, $end, 'month', $mode), 2));
            }
        }
    }

    public function test_partial_periods_and_invalid_ranges(): void
    {
        $start = '2026-01-01 00:00';
        foreach (['hour' => 30, 'day' => 720, 'week' => 5040, 'year' => 262800] as $period => $minutes) {
            $end = now()->parse($start)->addMinutes($minutes);
            $this->assertSame(0.5, RentalBilling::periods($start, $end, $period, 'utilised'));
            $this->assertSame(1.0, RentalBilling::periods($start, $end, $period, 'full'));
        }
        $this->expectException(ValidationException::class);
        RentalBilling::periods($start, $start, 'month', 'utilised');
    }
}
