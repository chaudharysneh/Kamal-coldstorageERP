<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('settings', function (Blueprint $table) {
            if (! Schema::hasColumn('settings', 'show_erp_daily_sales_profit')) {
                $table->boolean('show_erp_daily_sales_profit')->default(true)->after('show_erp_outstanding_ledgers');
            }
        });
    }

    public function down(): void
    {
        Schema::table('settings', function (Blueprint $table) {
            if (Schema::hasColumn('settings', 'show_erp_daily_sales_profit')) {
                $table->dropColumn('show_erp_daily_sales_profit');
            }
        });
    }
};
