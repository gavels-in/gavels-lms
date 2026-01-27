<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        // Update student_fees table to match requirements
        // Handle column rename safely
        if (Schema::hasColumn('student_fees', 'total_amount') && !Schema::hasColumn('student_fees', 'total_fee')) {
            // Use raw SQL for better compatibility
            DB::statement('ALTER TABLE student_fees CHANGE total_amount total_fee DECIMAL(10,2) NOT NULL');
        } else if (!Schema::hasColumn('student_fees', 'total_fee')) {
            // Add total_fee if neither exists
            Schema::table('student_fees', function (Blueprint $table) {
                $table->decimal('total_fee', 10, 2)->after('course_id');
            });
        }

        // Update status enum values to: pending, active, completed
        DB::statement("ALTER TABLE student_fees MODIFY COLUMN status ENUM('pending', 'active', 'completed') DEFAULT 'pending'");
    }

    public function down(): void
    {
        // Revert status enum
        DB::statement("ALTER TABLE student_fees MODIFY COLUMN status ENUM('pending', 'approved') DEFAULT 'pending'");

        // Revert column name
        if (Schema::hasColumn('student_fees', 'total_fee') && !Schema::hasColumn('student_fees', 'total_amount')) {
            DB::statement('ALTER TABLE student_fees CHANGE total_fee total_amount DECIMAL(10,2) NOT NULL');
        }
    }
};
