<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('institutes')) {
            Schema::create('institutes', function (Blueprint $table) {
                $table->id();
                $table->string('name');
                $table->timestamp('created_at')->useCurrent();
            });
        }

        // Admins are users.role='admin' in this codebase
        Schema::table('users', function (Blueprint $table) {
            if (!Schema::hasColumn('users', 'institute_id')) {
                $table->foreignId('institute_id')->nullable()->after('id')->constrained('institutes')->nullOnDelete();
                $table->index(['institute_id', 'role'], 'users_institute_id_role_index');
            }
        });

        $tablesToTag = [
            // core
            'courses',
            'enrollments',
            'payments',
            'student_fees',
            'student_installments',
            // tenant-side entities
            'panchayats',
            // settings/branding/slugs/notices
            'admin_slugs',
            'admin_brand_settings',
            'course_notice_blocks',
            'razorpay_settings',
            'settings',
            // academics
            'subjects',
            'sections',
            'course_sections',
            'course_lessons',
            'course_lesson_progresses',
            'attendance_marks',
        ];

        foreach ($tablesToTag as $tableName) {
            if (!Schema::hasTable($tableName)) {
                continue;
            }

            Schema::table($tableName, function (Blueprint $table) use ($tableName) {
                if (!Schema::hasColumn($tableName, 'institute_id')) {
                    $table->foreignId('institute_id')->nullable()->after('id')->constrained('institutes')->nullOnDelete();
                    $table->index(['institute_id'], "{$tableName}_institute_id_index");
                }
            });
        }

        if (!Schema::hasTable('audit_logs')) {
            Schema::create('audit_logs', function (Blueprint $table) {
                $table->id();
                $table->foreignId('institute_id')->constrained('institutes')->cascadeOnDelete();
                $table->foreignId('admin_id')->nullable()->constrained('users')->nullOnDelete();
                $table->string('action_type', 60);
                $table->string('target_type', 80);
                $table->unsignedBigInteger('target_id')->nullable();
                $table->json('old_value')->nullable();
                $table->json('new_value')->nullable();
                $table->timestamp('created_at')->useCurrent();

                $table->index(['institute_id', 'action_type'], 'audit_logs_institute_action_index');
                $table->index(['target_type', 'target_id'], 'audit_logs_target_index');
            });
        }

        // ============================
        // Backfill institutes and institute_id
        // ============================

        // 1) Create 1 institute per admin (users.role='admin') and assign institute_id
        $adminUsers = DB::table('users')
            ->select(['id', 'name'])
            ->where('role', 'admin')
            ->orderBy('id')
            ->get();

        foreach ($adminUsers as $admin) {
            $existingInstituteId = DB::table('users')->where('id', (int) $admin->id)->value('institute_id');
            if (!empty($existingInstituteId)) {
                continue;
            }

            $instituteId = DB::table('institutes')->insertGetId([
                'name' => (string) ($admin->name ?? ('Institute ' . $admin->id)),
                'created_at' => now(),
            ]);

            DB::table('users')
                ->where('id', (int) $admin->id)
                ->update(['institute_id' => $instituteId]);
        }

        // 2) Super admin: if present, keep institute_id null (super admin sees all). If you prefer, you can assign one.

        // 3) Students + panchayats inherit institute_id via users.admin_id (admin user)
        if (Schema::hasColumn('users', 'admin_id') && Schema::hasColumn('users', 'institute_id')) {
            DB::statement(
                "UPDATE users u \n" .
                "JOIN users a ON a.id = u.admin_id \n" .
                "SET u.institute_id = a.institute_id \n" .
                "WHERE u.institute_id IS NULL \n" .
                "AND u.admin_id IS NOT NULL \n" .
                "AND a.institute_id IS NOT NULL"
            );
        }

        // 4) Courses inherit via created_by (admin user)
        if (Schema::hasTable('courses') && Schema::hasColumn('courses', 'created_by') && Schema::hasColumn('courses', 'institute_id')) {
            DB::statement(
                "UPDATE courses c \n" .
                "JOIN users a ON a.id = c.created_by \n" .
                "SET c.institute_id = a.institute_id \n" .
                "WHERE c.institute_id IS NULL \n" .
                "AND a.institute_id IS NOT NULL"
            );
        }

        // 5) Tables that have admin_id -> inherit via admin user
        $adminIdTables = [
            'enrollments',
            'student_fees',
            'student_installments',
            'course_notice_blocks',
            'admin_slugs',
            'admin_brand_settings',
            'razorpay_settings',
        ];

        foreach ($adminIdTables as $t) {
            if (!Schema::hasTable($t) || !Schema::hasColumn($t, 'admin_id') || !Schema::hasColumn($t, 'institute_id')) {
                continue;
            }

            DB::statement(
                "UPDATE {$t} x \n" .
                "JOIN users a ON a.id = x.admin_id \n" .
                "SET x.institute_id = a.institute_id \n" .
                "WHERE x.institute_id IS NULL \n" .
                "AND x.admin_id IS NOT NULL \n" .
                "AND a.institute_id IS NOT NULL"
            );
        }

        // 6) Payments: prefer payments.admin_id if it exists, else derive through installments->student_fees (if available)
        if (Schema::hasTable('payments') && Schema::hasColumn('payments', 'institute_id')) {
            if (Schema::hasColumn('payments', 'admin_id')) {
                DB::statement(
                    "UPDATE payments p \n" .
                    "JOIN users a ON a.id = p.admin_id \n" .
                    "SET p.institute_id = a.institute_id \n" .
                    "WHERE p.institute_id IS NULL \n" .
                    "AND p.admin_id IS NOT NULL \n" .
                    "AND a.institute_id IS NOT NULL"
                );
            } elseif (Schema::hasTable('student_installments') && Schema::hasColumn('payments', 'installment_id') && Schema::hasColumn('student_installments', 'admin_id')) {
                DB::statement(
                    "UPDATE payments p \n" .
                    "JOIN student_installments si ON si.id = p.installment_id \n" .
                    "JOIN users a ON a.id = si.admin_id \n" .
                    "SET p.institute_id = a.institute_id \n" .
                    "WHERE p.institute_id IS NULL \n" .
                    "AND si.admin_id IS NOT NULL \n" .
                    "AND a.institute_id IS NOT NULL"
                );
            }
        }

        // 7) Remaining tables: attempt to backfill via created_by if present
        $createdByTables = [
            'subjects',
            'sections',
            'course_sections',
            'course_lessons',
        ];

        foreach ($createdByTables as $t) {
            if (!Schema::hasTable($t) || !Schema::hasColumn($t, 'created_by') || !Schema::hasColumn($t, 'institute_id')) {
                continue;
            }

            DB::statement(
                "UPDATE {$t} x \n" .
                "JOIN users a ON a.id = x.created_by \n" .
                "SET x.institute_id = a.institute_id \n" .
                "WHERE x.institute_id IS NULL \n" .
                "AND a.institute_id IS NOT NULL"
            );
        }

        // Note: We intentionally do NOT force NOT NULL here to preserve backward compatibility.
        // Enforcement is applied at the application layer next.
    }

    public function down(): void
    {
        // Backward-safe down: only drop what we created.
        if (Schema::hasTable('audit_logs')) {
            Schema::drop('audit_logs');
        }

        $tablesToUntag = [
            'attendance_marks',
            'course_lesson_progresses',
            'course_lessons',
            'course_sections',
            'sections',
            'subjects',
            'settings',
            'razorpay_settings',
            'course_notice_blocks',
            'admin_brand_settings',
            'admin_slugs',
            'panchayats',
            'student_installments',
            'student_fees',
            'payments',
            'enrollments',
            'courses',
        ];

        foreach ($tablesToUntag as $tableName) {
            if (!Schema::hasTable($tableName) || !Schema::hasColumn($tableName, 'institute_id')) {
                continue;
            }

            Schema::table($tableName, function (Blueprint $table) use ($tableName) {
                $indexName = "{$tableName}_institute_id_index";
                if (Schema::hasColumn($tableName, 'institute_id')) {
                    try {
                        $table->dropIndex($indexName);
                    } catch (\Throwable $e) {
                        // ignore
                    }
                    $table->dropConstrainedForeignId('institute_id');
                }
            });
        }

        if (Schema::hasColumn('users', 'institute_id')) {
            Schema::table('users', function (Blueprint $table) {
                try {
                    $table->dropIndex('users_institute_id_role_index');
                } catch (\Throwable $e) {
                    // ignore
                }
                $table->dropConstrainedForeignId('institute_id');
            });
        }

        if (Schema::hasTable('institutes')) {
            Schema::drop('institutes');
        }
    }
};
