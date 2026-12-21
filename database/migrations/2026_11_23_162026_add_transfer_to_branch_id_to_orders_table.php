<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('orders', function (Blueprint $table) {
            if (! Schema::hasColumn('orders', 'transfer_to_branch_id')) {
                $table->unsignedBigInteger('transfer_to_branch_id')->nullable()->after('branch_id');
                $table->index('transfer_to_branch_id');
            }
        });
    }

    public function down(): void
    {
        Schema::table('orders', function (Blueprint $table) {
            if (Schema::hasColumn('orders', 'transfer_to_branch_id')) {
                $table->dropIndex(['transfer_to_branch_id']);
                $table->dropColumn('transfer_to_branch_id');
            }
        });
    }
};
