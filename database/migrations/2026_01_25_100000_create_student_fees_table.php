<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('student_fees', function (Blueprint $table) {
            if (!Schema::hasColumn('student_fees', 'id')) {
                $table->id();
            }
            if (!Schema::hasColumn('student_fees', 'student_id')) {
                $table->foreignId('student_id')->nullable()->constrained('users')->nullOnDelete();
            }
            if (!Schema::hasColumn('student_fees', 'course_id')) {
                $table->foreignId('course_id')->constrained()->onDelete('cascade');
            }
            if (!Schema::hasColumn('student_fees', 'total_amount')) {
                $table->decimal('total_amount', 10, 2);
            }
            if (!Schema::hasColumn('student_fees', 'status')) {
                $table->enum('status', ['pending', 'approved'])->default('pending');
            }
            if (!Schema::hasColumn('student_fees', 'created_at')) {
                $table->timestamps();
            }
        });
    }

    public function down(): void
    {
        // Intentionally no-op: keep table intact.
    }
};
