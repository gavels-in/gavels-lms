<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('exams')) {
            return;
        }

        Schema::create('exams', function (Blueprint $table) {
            $table->id();
            $table->foreignId('institute_id')->constrained('institutes')->cascadeOnDelete();
            $table->foreignId('course_id')->constrained('courses')->cascadeOnDelete();
            $table->string('title');
            $table->text('description')->nullable();
            $table->unsignedInteger('total_marks');
            $table->unsignedInteger('pass_marks');
            $table->unsignedInteger('duration_minutes');
            $table->timestamp('start_at')->nullable();
            $table->timestamp('end_at')->nullable();
            $table->boolean('is_active')->default(true);
            $table->foreignId('created_by')->constrained('users')->restrictOnDelete();
            $table->timestamps();

            $table->index(['institute_id'], 'exams_institute_id_index');
            $table->index(['institute_id', 'course_id'], 'exams_institute_course_index');
            $table->index(['course_id', 'is_active'], 'exams_course_active_index');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('exams');
    }
};
