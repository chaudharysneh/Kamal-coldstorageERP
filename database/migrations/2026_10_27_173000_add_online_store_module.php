<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('settings')) {
            Schema::table('settings', function (Blueprint $table) {
                if (! Schema::hasColumn('settings', 'online_store_enabled')) {
                    $table->boolean('online_store_enabled')->default(false);
                }
                if (! Schema::hasColumn('settings', 'online_store_slug')) {
                    $table->string('online_store_slug', 80)->nullable()->unique();
                }
            });
        }

        if (Schema::hasTable('modules')) {
            DB::table('modules')->updateOrInsert(
                ['id' => 50],
                [
                    'module' => 'Online Store',
                    'created_at' => now(),
                    'updated_at' => now(),
                ]
            );
        }

        if (! Schema::hasTable('online_store_orders')) {
            Schema::create('online_store_orders', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('branch_id')->nullable()->index();
                $table->string('order_number', 40)->unique();
                $table->string('customer_name', 191);
                $table->string('customer_phone', 20);
                $table->text('customer_address')->nullable();
                $table->decimal('subtotal', 15, 2)->default(0);
                $table->decimal('total_amount', 15, 2)->default(0);
                $table->unsignedInteger('item_count')->default(0);
                $table->string('payment_method', 40)->default('cod');
                $table->string('status', 20)->default('new')->index();
                $table->unsignedBigInteger('converted_order_id')->nullable()->index();
                $table->timestamp('converted_at')->nullable();
                $table->text('remarks')->nullable();
                $table->timestamps();
            });
        }

        if (! Schema::hasTable('online_store_order_items')) {
            Schema::create('online_store_order_items', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('online_store_order_id')->index();
                $table->unsignedBigInteger('product_id')->index();
                $table->string('product_name', 255);
                $table->string('sku', 100)->nullable();
                $table->decimal('quantity', 15, 3)->default(1);
                $table->decimal('price', 15, 2)->default(0);
                $table->decimal('total_amount', 15, 2)->default(0);
                $table->timestamps();
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('online_store_order_items');
        Schema::dropIfExists('online_store_orders');

        if (Schema::hasTable('settings')) {
            Schema::table('settings', function (Blueprint $table) {
                if (Schema::hasColumn('settings', 'online_store_slug')) {
                    $table->dropColumn('online_store_slug');
                }
                if (Schema::hasColumn('settings', 'online_store_enabled')) {
                    $table->dropColumn('online_store_enabled');
                }
            });
        }

        if (Schema::hasTable('modules')) {
            DB::table('modules')->where('id', 50)->delete();
        }
    }
};
