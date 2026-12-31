<?php

namespace App\Services;

use App\Models\Order;
use App\Models\OrderItem;
use App\Models\RentalReturn;
use Carbon\Carbon;

final class StorageOutwardBilling
{
    public static function charge(OrderItem $line, int $quantity, Carbon $at, string $mode): ?array
    {
        abort_unless($line->rent_start_at && $line->rent_end_at, 422, 'Rental dates are missing.');
        $start = Carbon::parse($line->rent_start_at, 'Asia/Kolkata');
        $end = Carbon::parse($line->rent_end_at, 'Asia/Kolkata');
        abort_if($at->lt($start), 422, 'Outward cannot be before the rental start.');
        $period = $line->rent_period ?: 'day';
        $calendar = in_array($period, ['month', 'year'], true);
        $extraStart = $calendar ? $end->copy()->addDay()->startOfDay() : $end;
        if ($at->lte($end) || $at->lt($extraStart)) {
            return null;
        }

        // A rounded-up original period may already cover part of the extension.
        $duration = RentalBilling::periods($extraStart, $at, $period, $mode);
        if ($mode === 'full') {
            $duration = max(0, RentalBilling::periods($start, $at, $period, $mode) - (float) $line->rent_value);
        }
        $base = round($quantity * (float) $line->price * $duration, 2);
        if ($base <= 0) {
            return null;
        }

        // Reuse the tax rates saved on the bill, including legacy JSON strings.
        $taxes = $line->product_gst_details;
        if (is_string($taxes)) {
            $taxes = json_decode($taxes, true);
        }
        $taxes = is_array($taxes) ? array_values($taxes) : [];
        $gst = round($base * array_sum(array_column($taxes, 'tax_rate')) / 100, 2);
        $allocated = 0;
        foreach ($taxes as $index => $tax) {
            $amount = $index === count($taxes) - 1 ? round($gst - $allocated, 2)
                : round($base * ($tax['tax_rate'] ?? 0) / 100, 2);
            $taxes[$index]['tax_amount'] = $amount;
            $allocated += $amount;
        }

        return [
            'product_id' => $line->product_id, 'product_variant_id' => $line->product_variant_id,
            'category_id' => $line->category_id, 'price' => $line->price, 'quantity' => $quantity,
            'rental_quantity' => $quantity, 'is_rental' => 1, 'rent_price' => $line->price,
            'rent_start_at' => $extraStart->toDateTimeString(), 'rent_end_at' => $at->toDateTimeString(),
            'rent_period' => $period, 'rent_value' => $duration, 'product_gst_total' => $gst,
            'product_gst_details' => $taxes ?: null, 'total_amount' => round($base + $gst, 2),
        ];
    }

    public static function labour(Order $source, int $quantity): array
    {
        return $source->labour_items->map(fn ($item) => [
            'user_id' => $source->user_id,
            'labour_item_id' => $item->labour_item_id,
            'qty' => $quantity,
            'price' => $item->price,
        ])->all();
    }

    public static function invoice(Order $source, RentalReturn $outward, array $charges, float $total, array $labour): Order
    {
        $common = ['branch_id' => $source->branch_id, 'user_id' => $source->user_id, 'created_by' => $outward->returned_by];
        $bill = Order::create($common + [
            'order_number' => 'EXT-'.str_pad($outward->id, 6, '0', STR_PAD_LEFT),
            'storage_outward_id' => $outward->id, 'staff_id' => $source->staff_id,
            'order_type' => $source->order_type, 'gst_option' => $source->gst_option,
            'quotation_status' => 'rental', 'rental_status' => 'rental', 'return_status' => 'fully_returned',
            'payment_method' => 'pending', 'payment_status' => 'pending',
            'total_amount' => $total, 'remaining_amount' => $total,
            'remarks' => 'Storage outward for '.$source->order_number.' through '.$outward->outward_at,
        ]);
        foreach ($charges as $charge) {
            $bill->orderItems()->create($common + $charge);
        }
        $bill->labour_items()->createMany($labour);
        return $bill;
    }
}
