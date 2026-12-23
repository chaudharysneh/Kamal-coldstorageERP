<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('settings', function (Blueprint $table) {
            if (! Schema::hasColumn('settings', 'show_erp_low_stock_products')) {
                $table->boolean('show_erp_low_stock_products')->default(true)->after('show_erp_daily_sales_profit');
            }
        });
    }

    public function down(): void
    {
        Schema::table('settings', function (Blueprint $table) {
            if (Schema::hasColumn('settings', 'show_erp_low_stock_products')) {
                $table->dropColumn('show_erp_low_stock_products');
            }
        });
    }
};
