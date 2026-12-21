<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('loyalty_settings')) {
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
        }

        if (! Schema::hasTable('loyalty_ledgers')) {
            Schema::create('loyalty_ledgers', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('branch_id')->index();
                $table->unsignedBigInteger('customer_id')->index();
                $table->unsignedBigInteger('order_id')->nullable()->index();
                $table->string('type', 30);
                $table->decimal('points', 12, 2)->default(0);
                $table->decimal('amount', 12, 2)->default(0);
                $table->timestamp('expires_at')->nullable();
                $table->string('note')->nullable();
                $table->unsignedBigInteger('created_by')->nullable();
                $table->timestamps();
            });
        }

        Schema::table('orders', function (Blueprint $table) {
            if (! Schema::hasColumn('orders', 'loyalty_points_earned')) {
                $table->decimal('loyalty_points_earned', 12, 2)->default(0);
            }
            if (! Schema::hasColumn('orders', 'loyalty_points_redeemed')) {
                $table->decimal('loyalty_points_redeemed', 12, 2)->default(0);
            }
            if (! Schema::hasColumn('orders', 'loyalty_redeem_amount')) {
                $table->decimal('loyalty_redeem_amount', 12, 2)->default(0);
            }
        });
    }

    public function down(): void
    {
        Schema::table('orders', function (Blueprint $table) {
            foreach (['loyalty_points_earned', 'loyalty_points_redeemed', 'loyalty_redeem_amount'] as $col) {
                if (Schema::hasColumn('orders', $col)) {
                    $table->dropColumn($col);
                }
            }
        });
        Schema::dropIfExists('loyalty_ledgers');
        Schema::dropIfExists('loyalty_settings');
    }
};
