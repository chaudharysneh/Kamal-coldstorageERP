<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('order_items')) {
            return;
        }

        if (! Schema::hasColumn('order_items', 'rate_color')) {
            Schema::table('order_items', function (Blueprint $table) {
                $table->string('rate_color', 100)->nullable()->after('price');
            });
        }
    }

    public function down(): void
    {
        if (! Schema::hasTable('order_items')) {
            return;
        }

        if (Schema::hasColumn('order_items', 'rate_color')) {
            Schema::table('order_items', function (Blueprint $table) {
                $table->dropColumn('rate_color');
            });
        }
    }
};
