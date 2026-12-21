<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('branch_chats', function (Blueprint $table) {
            $table->id();
            $table->string('name', 100)->nullable();
            $table->string('direct_key', 45)->nullable()->unique();
            $table->timestamps();
        });

        Schema::create('branch_chat_members', function (Blueprint $table) {
            $table->foreignId('branch_chat_id')->constrained()->cascadeOnDelete();
            $table->unsignedBigInteger('branch_id')->index();
            $table->primary(['branch_chat_id', 'branch_id']);
        });

        Schema::create('branch_chat_messages', function (Blueprint $table) {
            $table->id();
            $table->foreignId('branch_chat_id')->constrained()->cascadeOnDelete();
            $table->unsignedBigInteger('branch_id');
            $table->unsignedBigInteger('user_id');
            $table->text('body')->nullable();
            $table->json('product')->nullable();
            $table->timestamp('created_at');
            $table->index(['branch_chat_id', 'id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('branch_chat_messages');
        Schema::dropIfExists('branch_chat_members');
        Schema::dropIfExists('branch_chats');
    }
};
