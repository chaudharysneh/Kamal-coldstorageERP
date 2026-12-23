<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('settings', function (Blueprint $table) {
            if (! Schema::hasColumn('settings', 'show_erp_outstanding_ledgers')) {
                $table->boolean('show_erp_outstanding_ledgers')->default(true)->after('show_erp_recent_rentals');
            }
        });
    }

    public function down(): void
    {
        Schema::table('settings', function (Blueprint $table) {
            if (Schema::hasColumn('settings', 'show_erp_outstanding_ledgers')) {
                $table->dropColumn('show_erp_outstanding_ledgers');
            }
        });
    }
};
