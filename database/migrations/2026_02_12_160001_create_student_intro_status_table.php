<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('student_intro_status')) {
            return;
        }

        Schema::create('student_intro_status', function (Blueprint $table) {
            $table->id();
            $table->foreignId('student_id')->constrained('users')->onDelete('cascade');
            $table->foreignId('panchayat_id')->constrained('panchayats')->onDelete('cascade');
            $table->timestamp('watched_at')->nullable();
            $table->timestamp('created_at')->useCurrent();

            $table->unique(['student_id', 'panchayat_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('student_intro_status');
    }
};
