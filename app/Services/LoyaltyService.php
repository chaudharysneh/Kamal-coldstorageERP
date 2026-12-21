<?php

namespace App\Services;

use App\Models\LoyaltyLedger;
use App\Models\LoyaltySetting;
use App\Models\Order;
use App\Models\User;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Schema;

class LoyaltyService
{
    public static function forBranch(int $branchId): LoyaltySetting
    {
        LoyaltySetting::ensureTable();
        LoyaltyLedger::ensureTable();
        LoyaltySetting::ensureOrderColumns();

        return LoyaltySetting::firstOrCreate(
            ['branch_id' => $branchId],
            [
                'is_enabled' => false,
                'earn_amount' => 10,
                'redeem_value' => 1,
                'min_redeem_points' => 1,
            ]
        );
    }

    public static function publicConfig(int $branchId): array
    {
        $row = self::forBranch($branchId);

        return [
            'enabled' => (bool) $row->is_enabled,
            'earn_amount' => (float) $row->earn_amount,
            'min_invoice_amount' => $row->min_invoice_amount !== null ? (float) $row->min_invoice_amount : null,
            'expiry_enabled' => (bool) $row->expiry_enabled,
            'expiry_days' => $row->expiry_days ? (int) $row->expiry_days : null,
            'redeem_value' => 1,
            'min_redeem_points' => (int) ($row->min_redeem_points ?: 1),
            'max_redeem_percent' => $row->max_redeem_percent !== null ? (float) $row->max_redeem_percent : null,
        ];
    }

    public static function customerBalance(int $branchId, int $customerId, ?int $excludeOrderId = null): float
    {
        LoyaltyLedger::ensureTable();
        if ($customerId <= 0) {
            return 0;
        }

        $customerIds = sibling_customer_ids($customerId);
        if ($customerIds === []) {
            return 0;
        }

        $query = LoyaltyLedger::query()
            ->whereIn('customer_id', $customerIds);
        if ($excludeOrderId) {
            $query->where(function ($q) use ($excludeOrderId) {
                $q->whereNull('order_id')->orWhere('order_id', '!=', $excludeOrderId);
            });
        }

        $rows = $query->get();
        $now = now();
        $balance = 0.0;
        foreach ($rows as $row) {
            $points = (float) $row->points;
            if ($row->type === LoyaltyLedger::TYPE_EARN) {
                if ($row->expires_at && $row->expires_at->lt($now)) {
                    continue;
                }
                $balance += $points;
            } elseif ($row->type === LoyaltyLedger::TYPE_REDEEM) {
                $balance -= $points;
            } elseif ($row->type === LoyaltyLedger::TYPE_REVERSE_EARN) {
                $balance -= $points;
            } elseif ($row->type === LoyaltyLedger::TYPE_REVERSE_REDEEM) {
                $balance += $points;
            }
        }

        return max(0, round($balance, 2));
    }

    public static function pointsFromAmount(float $amount, LoyaltySetting $row): float
    {
        $earn = (float) $row->earn_amount;
        if ($earn <= 0 || $amount <= 0) {
            return 0;
        }
        if ($row->min_invoice_amount !== null && $amount < (float) $row->min_invoice_amount) {
            return 0;
        }

        return floor($amount / $earn);
    }

    public static function amountFromPoints(float $points, LoyaltySetting $row): float
    {
        if ($points <= 0) {
            return 0;
        }

        return round($points * 1, 2);
    }

    public static function computeRedeem(
        int $branchId,
        int $customerId,
        float $billTotal,
        float $requestedPoints,
        ?int $excludeOrderId = null,
        ?float $maxRedeemAmount = null
    ): array {
        $empty = ['points' => 0.0, 'amount' => 0.0];
        $settings = self::forBranch($branchId);
        if (! $settings->is_enabled || ! self::isRealCustomer($customerId) || $billTotal <= 0) {
            return $empty;
        }

        $requestedPoints = max(0, $requestedPoints);
        $minRedeem = (int) ($settings->min_redeem_points ?: 1);
        if ($requestedPoints < $minRedeem) {
            return $empty;
        }

        $balance = self::customerBalance($branchId, $customerId, $excludeOrderId);
        if ($balance <= 0) {
            return $empty;
        }

        $redeemPoints = min($requestedPoints, $balance);
        $redeemAmount = self::amountFromPoints($redeemPoints, $settings);
        $cap = $billTotal;
        if ($settings->max_redeem_percent !== null) {
            $cap = min($cap, round($billTotal * ((float) $settings->max_redeem_percent) / 100, 2));
        }
        if ($maxRedeemAmount !== null) {
            $cap = min($cap, max(0, $maxRedeemAmount));
        }
        if ($redeemAmount > $cap) {
            $redeemPoints = floor($cap);
            $redeemAmount = self::amountFromPoints($redeemPoints, $settings);
        }

        if ($redeemPoints < $minRedeem || $redeemAmount <= 0) {
            return $empty;
        }

        return ['points' => $redeemPoints, 'amount' => $redeemAmount];
    }

    public static function isRealCustomer(?int $customerId): bool
    {
        if (! $customerId) {
            return false;
        }
        $name = User::where('id', $customerId)->value('name');

        return $name && strcasecmp((string) $name, 'Default Customer') !== 0;
    }

    /**
     * Apply earn/redeem for a saved sale. Returns the values written on the order.
     */
    public static function applyOnSale(Order $order, float $billTotal, float $requestedPoints, int $userId, ?float $maxRedeemAmount = null): array
    {
        $empty = [
            'loyalty_points_earned' => 0,
            'loyalty_points_redeemed' => 0,
            'loyalty_redeem_amount' => 0,
        ];

        $branchId = (int) $order->branch_id;
        $customerId = (int) $order->user_id;
        $settings = self::forBranch($branchId);
        if (! $settings->is_enabled || ! self::isRealCustomer($customerId)) {
            if (Schema::hasColumn('orders', 'loyalty_points_earned')) {
                $order->update($empty);
            }

            return $empty;
        }

        $status = strtolower((string) ($order->quotation_status ?? 'sales'));
        if (in_array($status, ['quotation', 'advance_receipt', 'rental'], true)) {
            if (Schema::hasColumn('orders', 'loyalty_points_earned')) {
                $order->update($empty);
            }

            return $empty;
        }

        $computed = self::computeRedeem(
            $branchId,
            $customerId,
            $billTotal,
            $requestedPoints,
            (int) $order->id,
            $maxRedeemAmount
        );
        $redeemPoints = $computed['points'];
        $redeemAmount = $computed['amount'];

        if ($redeemPoints > 0 && $redeemAmount > 0) {
            LoyaltyLedger::create([
                'branch_id' => $branchId,
                'customer_id' => $customerId,
                'order_id' => $order->id,
                'type' => LoyaltyLedger::TYPE_REDEEM,
                'points' => $redeemPoints,
                'amount' => $redeemAmount,
                'note' => 'Points redeemed on sale #' . $order->order_number,
                'created_by' => $userId,
            ]);
        }

        $earnBase = max(0, $billTotal - $redeemAmount);
        $earned = self::pointsFromAmount($earnBase, $settings);
        if ($earned > 0) {
            $expiresAt = null;
            if ($settings->expiry_enabled && (int) $settings->expiry_days > 0) {
                $expiresAt = now()->addDays((int) $settings->expiry_days);
            }
            LoyaltyLedger::create([
                'branch_id' => $branchId,
                'customer_id' => $customerId,
                'order_id' => $order->id,
                'type' => LoyaltyLedger::TYPE_EARN,
                'points' => $earned,
                'amount' => $earnBase,
                'expires_at' => $expiresAt,
                'note' => 'Points earned on sale #' . $order->order_number,
                'created_by' => $userId,
            ]);
        }

        $values = [
            'loyalty_points_earned' => $earned,
            'loyalty_points_redeemed' => $redeemPoints,
            'loyalty_redeem_amount' => $redeemAmount,
        ];

        if (Schema::hasColumn('orders', 'loyalty_points_earned')) {
            $order->update($values);
        }

        return $values;
    }

    public static function reverseForOrder(Order $order, ?int $userId = null): void
    {
        LoyaltyLedger::ensureTable();
        $rows = LoyaltyLedger::where('order_id', $order->id)->get();
        if ($rows->isEmpty()) {
            return;
        }

        $netEarn = 0.0;
        $netRedeem = 0.0;
        $earnAmount = 0.0;
        $redeemAmount = 0.0;
        foreach ($rows as $row) {
            $points = (float) $row->points;
            $amount = (float) $row->amount;
            if ($row->type === LoyaltyLedger::TYPE_EARN) {
                $netEarn += $points;
                $earnAmount += $amount;
            } elseif ($row->type === LoyaltyLedger::TYPE_REVERSE_EARN) {
                $netEarn -= $points;
                $earnAmount -= $amount;
            } elseif ($row->type === LoyaltyLedger::TYPE_REDEEM) {
                $netRedeem += $points;
                $redeemAmount += $amount;
            } elseif ($row->type === LoyaltyLedger::TYPE_REVERSE_REDEEM) {
                $netRedeem -= $points;
                $redeemAmount -= $amount;
            }
        }

        $userId = $userId ?? Auth::id();
        $branchId = (int) ($order->branch_id ?? $rows->first()->branch_id);
        $customerId = (int) ($order->user_id ?? $rows->first()->customer_id);

        if ($netEarn > 0.0001) {
            LoyaltyLedger::create([
                'branch_id' => $branchId,
                'customer_id' => $customerId,
                'order_id' => $order->id,
                'type' => LoyaltyLedger::TYPE_REVERSE_EARN,
                'points' => $netEarn,
                'amount' => max(0, $earnAmount),
                'note' => 'Reversed for order #' . $order->order_number,
                'created_by' => $userId,
            ]);
        }
        if ($netRedeem > 0.0001) {
            LoyaltyLedger::create([
                'branch_id' => $branchId,
                'customer_id' => $customerId,
                'order_id' => $order->id,
                'type' => LoyaltyLedger::TYPE_REVERSE_REDEEM,
                'points' => $netRedeem,
                'amount' => max(0, $redeemAmount),
                'note' => 'Reversed for order #' . $order->order_number,
                'created_by' => $userId,
            ]);
        }
    }
}
