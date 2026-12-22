<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('settings', function (Blueprint $table) {
            if (! Schema::hasColumn('settings', 'quotation')) {
                $table->boolean('quotation')->default(true)->after('rental');
            }
            if (! Schema::hasColumn('settings', 'wholesale')) {
                $table->boolean('wholesale')->default(true)->after('quotation');
            }
            if (! Schema::hasColumn('settings', 'transfer')) {
                $table->boolean('transfer')->default(true)->after('wholesale');
            }
        });
    }

    public function down(): void
    {
        Schema::table('settings', function (Blueprint $table) {
            foreach (['transfer', 'wholesale', 'quotation'] as $column) {
                if (Schema::hasColumn('settings', $column)) {
                    $table->dropColumn($column);
                }
            }
        });
    }
};
