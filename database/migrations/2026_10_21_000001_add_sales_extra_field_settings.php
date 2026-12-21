<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('settings', function (Blueprint $table) {
            if (! Schema::hasColumn('settings', 'show_shipping')) {
                $table->boolean('show_shipping')->default(true)->after('show_order_type');
            }
            if (! Schema::hasColumn('settings', 'show_additional_discount')) {
                $table->boolean('show_additional_discount')->default(true)->after('show_shipping');
            }
            if (! Schema::hasColumn('settings', 'show_other_charges')) {
                $table->boolean('show_other_charges')->default(true)->after('show_additional_discount');
            }
            if (! Schema::hasColumn('settings', 'show_labour')) {
                $table->boolean('show_labour')->default(true)->after('show_other_charges');
            }
            if (! Schema::hasColumn('settings', 'show_exchange')) {
                $table->boolean('show_exchange')->default(true)->after('show_labour');
            }
            if (! Schema::hasColumn('settings', 'show_remarks')) {
                $table->boolean('show_remarks')->default(true)->after('show_exchange');
            }
        });
    }

    public function down(): void
    {
        Schema::table('settings', function (Blueprint $table) {
            foreach ([
                'show_shipping',
                'show_additional_discount',
                'show_other_charges',
                'show_labour',
                'show_exchange',
                'show_remarks',
            ] as $column) {
                if (Schema::hasColumn('settings', $column)) {
                    $table->dropColumn($column);
                }
            }
        });
    }
};
