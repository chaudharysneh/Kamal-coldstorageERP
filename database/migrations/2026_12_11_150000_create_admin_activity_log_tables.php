<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('admin_activity_logs', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('user_id');
            $table->unsignedBigInteger('branch_id')->nullable();
            $table->string('session_name', 80);
            $table->string('action', 20);
            $table->string('record_type', 30);
            $table->unsignedBigInteger('record_id');
            $table->string('reference')->nullable();
            $table->json('changes')->nullable();
            $table->timestamp('created_at');
            $table->index(['user_id', 'created_at']);
            $table->index(['user_id', 'branch_id', 'created_at']);
            $table->index(['user_id', 'session_name', 'created_at']);
        });

        Schema::create('admin_activity_tokens', function (Blueprint $table) {
            $table->char('token_hash', 64)->primary();
            $table->unsignedBigInteger('user_id');
            $table->string('session_name', 80);
            $table->timestamp('expires_at')->index();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('admin_activity_tokens');
        Schema::dropIfExists('admin_activity_logs');
    }
};
