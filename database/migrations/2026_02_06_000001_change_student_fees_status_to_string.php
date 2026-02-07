<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('student_fees') || !Schema::hasColumn('student_fees', 'status')) {
            return;
        }

        DB::statement("ALTER TABLE student_fees MODIFY COLUMN status VARCHAR(50) NOT NULL DEFAULT 'pending'");
    }

    public function down(): void
    {
        if (!Schema::hasTable('student_fees') || !Schema::hasColumn('student_fees', 'status')) {
            return;
        }

        DB::statement("ALTER TABLE student_fees MODIFY COLUMN status ENUM('pending', 'active', 'completed') DEFAULT 'pending'");
    }
};
