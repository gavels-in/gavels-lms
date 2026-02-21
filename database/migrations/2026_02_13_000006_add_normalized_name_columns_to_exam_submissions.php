<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('exam_submissions')) {
            return;
        }

        Schema::table('exam_submissions', function (Blueprint $table) {
            if (!Schema::hasColumn('exam_submissions', 'student_name_norm')) {
                $table->string('student_name_norm')->nullable()->after('student_name');
            }
            if (!Schema::hasColumn('exam_submissions', 'father_name_norm')) {
                $table->string('father_name_norm')->nullable()->after('father_name');
            }
            if (!Schema::hasColumn('exam_submissions', 'mother_name_norm')) {
                $table->string('mother_name_norm')->nullable()->after('mother_name');
            }
        });

        if (Schema::hasColumn('exam_submissions', 'student_name_norm')) {
            DB::statement("UPDATE exam_submissions SET student_name_norm = LOWER(TRIM(student_name)) WHERE student_name_norm IS NULL");
        }
        if (Schema::hasColumn('exam_submissions', 'father_name_norm')) {
            DB::statement("UPDATE exam_submissions SET father_name_norm = LOWER(TRIM(father_name)) WHERE father_name_norm IS NULL");
        }
        if (Schema::hasColumn('exam_submissions', 'mother_name_norm')) {
            DB::statement("UPDATE exam_submissions SET mother_name_norm = LOWER(TRIM(mother_name)) WHERE mother_name_norm IS NULL");
        }

        Schema::table('exam_submissions', function (Blueprint $table) {
            $table->index(['student_name_norm', 'father_name_norm', 'mother_name_norm'], 'exam_submissions_norm_name_index');
        });
    }

    public function down(): void
    {
        if (!Schema::hasTable('exam_submissions')) {
            return;
        }

        try {
            Schema::table('exam_submissions', function (Blueprint $table) {
                $table->dropIndex('exam_submissions_norm_name_index');
            });
        } catch (\Throwable $e) {
            // Ignore if index does not exist.
        }

        Schema::table('exam_submissions', function (Blueprint $table) {
            if (Schema::hasColumn('exam_submissions', 'mother_name_norm')) {
                $table->dropColumn('mother_name_norm');
            }
            if (Schema::hasColumn('exam_submissions', 'father_name_norm')) {
                $table->dropColumn('father_name_norm');
            }
            if (Schema::hasColumn('exam_submissions', 'student_name_norm')) {
                $table->dropColumn('student_name_norm');
            }
        });
    }
};
