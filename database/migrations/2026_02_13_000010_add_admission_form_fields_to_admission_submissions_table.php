<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('admission_submissions', function (Blueprint $table) {
            if (!Schema::hasColumn('admission_submissions', 'programme_name')) {
                $table->string('programme_name', 50)->nullable()->after('student_id');
            }

            if (!Schema::hasColumn('admission_submissions', 'candidate_name')) {
                $table->string('candidate_name', 50)->nullable()->after('programme_name');
            }
            if (!Schema::hasColumn('admission_submissions', 'father_or_husband_name')) {
                $table->string('father_or_husband_name', 50)->nullable()->after('candidate_name');
            }
            if (!Schema::hasColumn('admission_submissions', 'mother_name')) {
                $table->string('mother_name', 50)->nullable()->after('father_or_husband_name');
            }
            if (!Schema::hasColumn('admission_submissions', 'date_of_birth')) {
                $table->date('date_of_birth')->nullable()->after('mother_name');
            }
            if (!Schema::hasColumn('admission_submissions', 'gender')) {
                $table->enum('gender', ['Male', 'Female'])->nullable()->after('date_of_birth');
            }
            if (!Schema::hasColumn('admission_submissions', 'category')) {
                $table->enum('category', ['General', 'SC', 'ST', 'OBC'])->nullable()->after('gender');
            }
            if (!Schema::hasColumn('admission_submissions', 'marital_status')) {
                $table->enum('marital_status', ['Married', 'Unmarried'])->nullable()->after('category');
            }
            if (!Schema::hasColumn('admission_submissions', 'nationality')) {
                $table->enum('nationality', ['Indian', 'Other'])->nullable()->after('marital_status');
            }
            if (!Schema::hasColumn('admission_submissions', 'personal_state')) {
                $table->string('personal_state', 50)->nullable()->after('nationality');
            }

            if (!Schema::hasColumn('admission_submissions', 'qualification')) {
                $table->string('qualification', 50)->nullable()->after('personal_state');
            }
            if (!Schema::hasColumn('admission_submissions', 'main_subjects')) {
                $table->string('main_subjects', 50)->nullable()->after('qualification');
            }
            if (!Schema::hasColumn('admission_submissions', 'year_of_passing')) {
                $table->string('year_of_passing', 4)->nullable()->after('main_subjects');
            }
            if (!Schema::hasColumn('admission_submissions', 'division')) {
                $table->string('division', 50)->nullable()->after('year_of_passing');
            }
            if (!Schema::hasColumn('admission_submissions', 'percentage_of_marks')) {
                $table->decimal('percentage_of_marks', 5, 2)->nullable()->after('division');
            }

            if (!Schema::hasColumn('admission_submissions', 'city')) {
                $table->string('city', 50)->nullable()->after('percentage_of_marks');
            }
            if (!Schema::hasColumn('admission_submissions', 'district')) {
                $table->string('district', 50)->nullable()->after('city');
            }
            if (!Schema::hasColumn('admission_submissions', 'contact_state')) {
                $table->string('contact_state', 50)->nullable()->after('district');
            }
            if (!Schema::hasColumn('admission_submissions', 'pin_code')) {
                $table->string('pin_code', 6)->nullable()->after('contact_state');
            }
            if (!Schema::hasColumn('admission_submissions', 'mobile')) {
                $table->string('mobile', 10)->nullable()->after('pin_code');
            }
            if (!Schema::hasColumn('admission_submissions', 'email')) {
                $table->string('email', 50)->nullable()->after('mobile');
            }

            if (!Schema::hasColumn('admission_submissions', 'disability')) {
                $table->enum('disability', ['Yes', 'No'])->nullable()->after('email');
            }
            if (!Schema::hasColumn('admission_submissions', 'disability_type')) {
                $table->string('disability_type', 50)->nullable()->after('disability');
            }
            if (!Schema::hasColumn('admission_submissions', 'employment_status')) {
                $table->enum('employment_status', ['Unemployed', 'Government Employee', 'Private Employee', 'Self Employed'])->nullable()->after('disability_type');
            }
            if (!Schema::hasColumn('admission_submissions', 'family_income')) {
                $table->decimal('family_income', 12, 2)->nullable()->after('employment_status');
            }
            if (!Schema::hasColumn('admission_submissions', 'bpl')) {
                $table->enum('bpl', ['Yes', 'No'])->nullable()->after('family_income');
            }

            if (!Schema::hasColumn('admission_submissions', 'status')) {
                $table->enum('status', ['Pending', 'Approved', 'Rejected'])->default('Pending')->after('bpl');
            }
        });

        Schema::table('admission_submissions', function (Blueprint $table) {
            if (Schema::hasColumn('admission_submissions', 'mobile')) {
                try {
                    $table->unique(['mobile'], 'admission_submissions_mobile_unique');
                } catch (\Throwable $e) {
                }
            }
            if (Schema::hasColumn('admission_submissions', 'email')) {
                try {
                    $table->unique(['email'], 'admission_submissions_email_unique');
                } catch (\Throwable $e) {
                }
            }
        });
    }

    public function down(): void
    {
        Schema::table('admission_submissions', function (Blueprint $table) {
            foreach ([
                'programme_name',
                'candidate_name',
                'father_or_husband_name',
                'mother_name',
                'date_of_birth',
                'gender',
                'category',
                'marital_status',
                'nationality',
                'personal_state',
                'qualification',
                'main_subjects',
                'year_of_passing',
                'division',
                'percentage_of_marks',
                'city',
                'district',
                'contact_state',
                'pin_code',
                'mobile',
                'email',
                'disability',
                'disability_type',
                'employment_status',
                'family_income',
                'bpl',
                'status',
            ] as $col) {
                if (Schema::hasColumn('admission_submissions', $col)) {
                    $table->dropColumn($col);
                }
            }
        });

        Schema::table('admission_submissions', function (Blueprint $table) {
            try {
                $table->dropUnique('admission_submissions_mobile_unique');
            } catch (\Throwable $e) {
            }
            try {
                $table->dropUnique('admission_submissions_email_unique');
            } catch (\Throwable $e) {
            }
        });
    }
};
