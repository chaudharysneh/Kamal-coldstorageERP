<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::table('order_items', function (Blueprint $table) {
            $table->decimal('rent_value', 24, 12)->nullable()->change();
        });
        Schema::table('settings', function (Blueprint $table) {
            $table->string('rental_billing_mode', 16)->default('utilised');
        });
    }

    public function down(): void
    {
        Schema::table('settings', function (Blueprint $table) {
            $table->dropColumn('rental_billing_mode');
        });
        // Keep fractional durations so rolling back cannot truncate billed rentals.
    }
};
