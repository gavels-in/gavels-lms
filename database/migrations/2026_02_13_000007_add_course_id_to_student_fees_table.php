<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('student_fees')) {
            return;
        }

        Schema::table('student_fees', function (Blueprint $table) {
            if (!Schema::hasColumn('student_fees', 'course_id')) {
                $table->foreignId('course_id')->nullable()->after('student_id')->constrained()->nullOnDelete();
            }
        });
    }

    public function down(): void
    {
        if (!Schema::hasTable('student_fees') || !Schema::hasColumn('student_fees', 'course_id')) {
            return;
        }

        Schema::table('student_fees', function (Blueprint $table) {
            $table->dropConstrainedForeignId('course_id');
        });
    }
};
