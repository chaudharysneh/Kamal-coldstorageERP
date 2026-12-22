<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::table('rental_returns', function (Blueprint $table) {
            $table->dateTime('outward_at')->nullable();
        });
        Schema::table('orders', function (Blueprint $table) {
            $table->unsignedBigInteger('storage_outward_id')->nullable()->unique();
        });
    }

    public function down(): void
    {
        Schema::table('orders', function (Blueprint $table) {
            $table->dropColumn('storage_outward_id');
        });
        Schema::table('rental_returns', function (Blueprint $table) {
            $table->dropColumn('outward_at');
        });
    }
};
