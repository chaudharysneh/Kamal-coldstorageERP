<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('user_details')) {
            return;
        }

        if (! Schema::hasColumn('user_details', 'user_code')) {
            Schema::table('user_details', function (Blueprint $table) {
                $table->string('user_code', 50)->nullable()->after('user_id')->index();
            });
        }
    }

    public function down(): void
    {
        if (! Schema::hasTable('user_details')) {
            return;
        }

        if (Schema::hasColumn('user_details', 'user_code')) {
            Schema::table('user_details', function (Blueprint $table) {
                $table->dropColumn('user_code');
            });
        }
    }
};
