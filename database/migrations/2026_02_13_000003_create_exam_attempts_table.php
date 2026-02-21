<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('exam_attempts')) {
            return;
        }

        Schema::create('exam_attempts', function (Blueprint $table) {
            $table->id();
            $table->foreignId('institute_id')->constrained('institutes')->cascadeOnDelete();
            $table->foreignId('exam_id')->constrained('exams')->cascadeOnDelete();
            $table->foreignId('student_id')->constrained('users')->cascadeOnDelete();
            $table->unsignedInteger('attempt_number');
            $table->unsignedInteger('score')->nullable();
            $table->enum('status', ['pending', 'approved', 'rejected'])->default('pending');
            $table->timestamp('started_at');
            $table->timestamp('submitted_at')->nullable();
            $table->timestamp('evaluated_at')->nullable();
            $table->foreignId('evaluated_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->index(['institute_id'], 'exam_attempts_institute_id_index');
            $table->index(['institute_id', 'exam_id'], 'exam_attempts_institute_exam_index');
            $table->index(['exam_id', 'student_id'], 'exam_attempts_exam_student_index');
            $table->unique(['exam_id', 'student_id', 'attempt_number'], 'exam_attempts_unique_attempt_no');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('exam_attempts');
    }
};
