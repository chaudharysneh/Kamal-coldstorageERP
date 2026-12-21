<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Schema;

class LoyaltySetting extends Model
{
    protected $table = 'loyalty_settings';

    protected $fillable = [
        'branch_id',
        'is_enabled',
        'earn_amount',
        'min_invoice_amount',
        'expiry_enabled',
        'expiry_days',
        'redeem_value',
        'min_redeem_points',
        'max_redeem_percent',
    ];

    protected $casts = [
        'is_enabled' => 'boolean',
        'expiry_enabled' => 'boolean',
        'earn_amount' => 'decimal:2',
        'min_invoice_amount' => 'decimal:2',
        'redeem_value' => 'decimal:2',
        'max_redeem_percent' => 'decimal:2',
        'expiry_days' => 'integer',
        'min_redeem_points' => 'integer',
    ];

    public static function ensureTable(): void
    {
        if (Schema::hasTable('loyalty_settings')) {
            return;
        }

        try {
            Schema::create('loyalty_settings', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('branch_id')->unique();
                $table->boolean('is_enabled')->default(false);
                $table->decimal('earn_amount', 12, 2)->default(10);
                $table->decimal('min_invoice_amount', 12, 2)->nullable();
                $table->boolean('expiry_enabled')->default(false);
                $table->unsignedInteger('expiry_days')->nullable();
                $table->decimal('redeem_value', 12, 2)->default(1);
                $table->unsignedInteger('min_redeem_points')->default(1);
                $table->decimal('max_redeem_percent', 5, 2)->nullable();
                $table->timestamps();
            });
        } catch (\Throwable $e) {
            Log::error('Could not create loyalty_settings table', ['error' => $e->getMessage()]);
            throw $e;
        }
    }

    public static function ensureOrderColumns(): void
    {
        if (! Schema::hasTable('orders')) {
            return;
        }

        $columns = [
            'loyalty_points_earned' => function (Blueprint $table) {
                $table->decimal('loyalty_points_earned', 12, 2)->default(0);
            },
            'loyalty_points_redeemed' => function (Blueprint $table) {
                $table->decimal('loyalty_points_redeemed', 12, 2)->default(0);
            },
            'loyalty_redeem_amount' => function (Blueprint $table) {
                $table->decimal('loyalty_redeem_amount', 12, 2)->default(0);
            },
        ];

        foreach ($columns as $name => $callback) {
            if (Schema::hasColumn('orders', $name)) {
                continue;
            }
            try {
                Schema::table('orders', $callback);
            } catch (\Throwable $e) {
                Log::warning('Could not add orders.'.$name, ['error' => $e->getMessage()]);
            }
        }
    }
}
