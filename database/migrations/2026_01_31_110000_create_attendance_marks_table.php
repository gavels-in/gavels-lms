<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('attendance_marks', function (Blueprint $table) {
            $table->id();
            $table->foreignId('section_id')->constrained('sections')->onDelete('cascade');
            $table->date('date');
            $table->unsignedTinyInteger('period_number')->default(1);
            $table->foreignId('student_id')->constrained('users')->onDelete('cascade');
            $table->string('status', 20)->default('present'); // present | absent
            $table->foreignId('marked_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->unique(['section_id', 'date', 'period_number', 'student_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('attendance_marks');
    }
};
