<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('settings', function (Blueprint $table) {
            if (! Schema::hasColumn('settings', 'online_store_tiles_desktop')) {
                $table->unsignedTinyInteger('online_store_tiles_desktop')->default(5)->after('online_store_slug');
            }
            if (! Schema::hasColumn('settings', 'online_store_tiles_mobile')) {
                $table->unsignedTinyInteger('online_store_tiles_mobile')->default(2)->after('online_store_tiles_desktop');
            }
        });
    }

    public function down(): void
    {
        Schema::table('settings', function (Blueprint $table) {
            if (Schema::hasColumn('settings', 'online_store_tiles_mobile')) {
                $table->dropColumn('online_store_tiles_mobile');
            }
            if (Schema::hasColumn('settings', 'online_store_tiles_desktop')) {
                $table->dropColumn('online_store_tiles_desktop');
            }
        });
    }
};
