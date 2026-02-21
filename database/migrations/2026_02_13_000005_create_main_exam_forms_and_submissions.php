<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('exam_forms')) {
            Schema::create('exam_forms', function (Blueprint $table) {
                $table->id();
                $table->foreignId('institute_id')->constrained('institutes')->cascadeOnDelete();
                $table->foreignId('course_id')->constrained('courses')->cascadeOnDelete();
                $table->date('start_date');
                $table->date('end_date');
                $table->unsignedInteger('open_mode_fee')->default(0);
                $table->unsignedInteger('center_mode_fee')->default(0);
                $table->boolean('is_enabled')->default(false);
                $table->timestamps();

                $table->index(['institute_id'], 'exam_forms_institute_id_index');
                $table->unique(['institute_id', 'course_id'], 'exam_forms_unique_institute_course');
                $table->index(['course_id', 'is_enabled'], 'exam_forms_course_enabled_index');
                $table->index(['start_date', 'end_date'], 'exam_forms_window_index');
            });
        }

        if (!Schema::hasTable('exam_submissions')) {
            Schema::create('exam_submissions', function (Blueprint $table) {
                $table->id();
                $table->foreignId('institute_id')->constrained('institutes')->cascadeOnDelete();
                $table->foreignId('exam_form_id')->constrained('exam_forms')->cascadeOnDelete();
                $table->foreignId('course_id')->constrained('courses')->cascadeOnDelete();
                $table->foreignId('student_id')->constrained('users')->cascadeOnDelete();

                $table->enum('exam_mode', ['open', 'center']);
                $table->string('aadhaar', 50);
                $table->string('student_name');
                $table->string('father_name');
                $table->string('mother_name');
                $table->string('photo_path')->nullable();
                $table->string('signature_path')->nullable();

                $table->unsignedInteger('exam_fee')->default(0);
                $table->enum('status', ['draft', 'payment_pending', 'under_review', 'approved', 'rejected'])->default('payment_pending');

                // Credentials - filled after admin upload
                $table->string('exam_login_id')->nullable();
                $table->text('exam_login_password')->nullable();
                $table->text('exam_link')->nullable();
                $table->boolean('credentials_released')->default(false);

                $table->timestamps();

                $table->index(['institute_id'], 'exam_submissions_institute_id_index');
                $table->index(['institute_id', 'course_id'], 'exam_submissions_institute_course_index');
                $table->index(['student_id', 'course_id'], 'exam_submissions_student_course_index');
                $table->index(['exam_form_id', 'status'], 'exam_submissions_form_status_index');
            });
        } else {
            Schema::table('exam_submissions', function (Blueprint $table) {
                if (!Schema::hasColumn('exam_submissions', 'exam_login_id')) {
                    $table->string('exam_login_id')->nullable()->after('status');
                }
                if (!Schema::hasColumn('exam_submissions', 'exam_login_password')) {
                    $table->text('exam_login_password')->nullable()->after('exam_login_id');
                }
                if (!Schema::hasColumn('exam_submissions', 'exam_link')) {
                    $table->text('exam_link')->nullable()->after('exam_login_password');
                }
                if (!Schema::hasColumn('exam_submissions', 'credentials_released')) {
                    $table->boolean('credentials_released')->default(false)->after('exam_link');
                }
            });
        }

        if (!Schema::hasTable('exam_form_payments')) {
            Schema::create('exam_form_payments', function (Blueprint $table) {
                $table->id();
                $table->foreignId('institute_id')->constrained('institutes')->cascadeOnDelete();
                $table->foreignId('exam_submission_id')->constrained('exam_submissions')->cascadeOnDelete();
                $table->foreignId('student_id')->constrained('users')->cascadeOnDelete();
                $table->foreignId('admin_id')->nullable()->constrained('users')->nullOnDelete();

                $table->unsignedInteger('amount');
                $table->string('razorpay_order_id')->nullable()->index();
                $table->string('razorpay_payment_id')->nullable()->index();
                $table->enum('status', ['created', 'success', 'failed'])->default('created');
                $table->timestamp('paid_at')->nullable();
                $table->timestamps();

                $table->index(['institute_id'], 'exam_form_payments_institute_id_index');
                $table->index(['exam_submission_id', 'status'], 'exam_form_payments_submission_status_index');
                $table->index(['admin_id'], 'exam_form_payments_admin_id_index');
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('exam_form_payments');
        Schema::dropIfExists('exam_submissions');
        Schema::dropIfExists('exam_forms');
    }
};
