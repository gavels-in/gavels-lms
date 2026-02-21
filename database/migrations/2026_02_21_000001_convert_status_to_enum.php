<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration 
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        // MySQL specific ENUM conversion
        DB::statement("ALTER TABLE ai_chat_sessions MODIFY COLUMN status ENUM('active', 'archived') NOT NULL DEFAULT 'active'");
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        DB::statement("ALTER TABLE ai_chat_sessions MODIFY COLUMN status VARCHAR(255) NOT NULL DEFAULT 'active'");
    }
};
