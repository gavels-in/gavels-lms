<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration 
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('ai_chat_sessions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('student_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('admin_id')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('institute_id')->nullable()->constrained('institutes')->nullOnDelete();
            $table->string('title')->nullable();
            $table->string('status')->default('active')->index(); // active, archived
            $table->integer('total_messages')->default(0);
            $table->softDeletes();
            $table->timestamps();

            $table->index(['student_id', 'status']);
            $table->index(['admin_id', 'status']);
            $table->index(['institute_id', 'status']);
        });

        Schema::create('ai_chat_messages', function (Blueprint $table) {
            $table->id();
            $table->foreignId('session_id')->constrained('ai_chat_sessions')->cascadeOnDelete();
            $table->enum('sender_type', ['student', 'admin', 'assistant'])->index();
            $table->unsignedBigInteger('sender_id')->nullable()->index(); // ID of student or admin, null for assistant
            $table->longText('message');
            $table->integer('tokens_used')->nullable();
            $table->softDeletes();
            $table->timestamps();

            $table->index(['session_id', 'created_at']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('ai_chat_messages');
        Schema::dropIfExists('ai_chat_sessions');
    }
};
