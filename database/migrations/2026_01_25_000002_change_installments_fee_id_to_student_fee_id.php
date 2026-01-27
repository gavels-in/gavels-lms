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
        Schema::table('installments', function (Blueprint $table) {
            // Drop old foreign key constraint
            $table->dropForeign(['fee_id']);
            
            // Drop unique constraint
            $table->dropUnique(['fee_id', 'installment_no']);
        });

        // Rename column using raw SQL for better compatibility
        DB::statement('ALTER TABLE installments CHANGE fee_id student_fee_id BIGINT UNSIGNED NOT NULL');

        Schema::table('installments', function (Blueprint $table) {
            // Add new foreign key constraint
            $table->foreign('student_fee_id')
                  ->references('id')
                  ->on('student_fees')
                  ->onDelete('cascade');
            
            // Add new unique constraint
            $table->unique(['student_fee_id', 'installment_no']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('installments', function (Blueprint $table) {
            // Drop new foreign key constraint
            $table->dropForeign(['student_fee_id']);
            
            // Drop unique constraint
            $table->dropUnique(['student_fee_id', 'installment_no']);
        });

        // Rename column back using raw SQL
        DB::statement('ALTER TABLE installments CHANGE student_fee_id fee_id BIGINT UNSIGNED NOT NULL');

        Schema::table('installments', function (Blueprint $table) {
            // Restore old foreign key constraint
            $table->foreign('fee_id')
                  ->references('id')
                  ->on('fees')
                  ->onDelete('cascade');
            
            // Restore unique constraint
            $table->unique(['fee_id', 'installment_no']);
        });
    }
};
