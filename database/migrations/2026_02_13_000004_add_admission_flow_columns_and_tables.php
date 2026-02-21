<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('users')) {
            Schema::table('users', function (Blueprint $table) {
                if (!Schema::hasColumn('users', 'profile_completed')) {
                    $table->boolean('profile_completed')->default(false)->after('role');
                }
                if (!Schema::hasColumn('users', 'documents_completed')) {
                    $table->boolean('documents_completed')->default(false)->after('profile_completed');
                }
                if (!Schema::hasColumn('users', 'student_status')) {
                    $table->enum('student_status', ['REGISTERED', 'ACTIVE'])->default('REGISTERED')->after('documents_completed');
                }
            });

            DB::table('users')
                ->where('role', 'student')
                ->whereNull('student_status')
                ->update(['student_status' => 'REGISTERED']);
        }

        if (!Schema::hasTable('course_requirements')) {
            Schema::create('course_requirements', function (Blueprint $table) {
                $table->id();
                $table->foreignId('institute_id')->constrained('institutes')->cascadeOnDelete();
                $table->foreignId('course_id')->constrained('courses')->cascadeOnDelete();
                $table->enum('requirement_type', ['field', 'document']);
                $table->string('name');
                $table->boolean('is_mandatory')->default(true);
                $table->timestamp('created_at')->nullable();

                $table->index(['institute_id'], 'course_requirements_institute_id_index');
                $table->index(['institute_id', 'course_id'], 'course_requirements_institute_course_index');
            });
        }

        if (!Schema::hasTable('admission_submissions')) {
            Schema::create('admission_submissions', function (Blueprint $table) {
                $table->id();
                $table->foreignId('institute_id')->constrained('institutes')->cascadeOnDelete();
                $table->foreignId('course_id')->constrained('courses')->cascadeOnDelete();
                $table->foreignId('student_id')->constrained('users')->cascadeOnDelete();
                $table->json('personal_details')->nullable();
                $table->json('fields')->nullable();
                $table->json('documents')->nullable();
                $table->timestamp('created_at')->nullable();

                $table->index(['institute_id'], 'admission_submissions_institute_id_index');
                $table->index(['institute_id', 'course_id'], 'admission_submissions_institute_course_index');
                $table->index(['student_id', 'course_id'], 'admission_submissions_student_course_index');
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('admission_submissions')) {
            Schema::dropIfExists('admission_submissions');
        }

        if (Schema::hasTable('course_requirements')) {
            Schema::dropIfExists('course_requirements');
        }

        if (Schema::hasTable('users')) {
            Schema::table('users', function (Blueprint $table) {
                if (Schema::hasColumn('users', 'student_status')) {
                    $table->dropColumn('student_status');
                }
                if (Schema::hasColumn('users', 'documents_completed')) {
                    $table->dropColumn('documents_completed');
                }
                if (Schema::hasColumn('users', 'profile_completed')) {
                    $table->dropColumn('profile_completed');
                }
            });
        }
    }
};
