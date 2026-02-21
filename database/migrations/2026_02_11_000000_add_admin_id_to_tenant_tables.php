<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            if (!Schema::hasColumn('users', 'admin_id')) {
                $table->foreignId('admin_id')->nullable()->after('panchayat_id')->constrained('users')->nullOnDelete();
                $table->index(['admin_id', 'role'], 'users_admin_id_role_index');
            }
        });

        Schema::table('enrollments', function (Blueprint $table) {
            if (!Schema::hasColumn('enrollments', 'admin_id')) {
                $table->foreignId('admin_id')->nullable()->after('id')->constrained('users')->nullOnDelete();
                $table->index(['admin_id'], 'enrollments_admin_id_index');
            }
        });

        Schema::table('student_fees', function (Blueprint $table) {
            if (!Schema::hasColumn('student_fees', 'admin_id')) {
                $table->foreignId('admin_id')->nullable()->after('id')->constrained('users')->nullOnDelete();
                $table->index(['admin_id'], 'student_fees_admin_id_index');
            }
        });

        Schema::table('student_installments', function (Blueprint $table) {
            if (!Schema::hasColumn('student_installments', 'admin_id')) {
                $table->foreignId('admin_id')->nullable()->after('id')->constrained('users')->nullOnDelete();
                $table->index(['admin_id'], 'student_installments_admin_id_index');
            }
        });

        DB::table('users')
            ->where('role', 'student')
            ->whereNull('admin_id')
            ->update(['admin_id' => 1]);

        DB::table('enrollments')
            ->whereNull('admin_id')
            ->update(['admin_id' => 1]);

        DB::table('student_fees')
            ->whereNull('admin_id')
            ->update(['admin_id' => 1]);

        DB::table('student_installments')
            ->whereNull('admin_id')
            ->update(['admin_id' => 1]);

        if (Schema::hasColumn('payments', 'admin_id')) {
            DB::table('payments')
                ->whereNull('admin_id')
                ->update(['admin_id' => 1]);
        }

        if (Schema::hasColumn('razorpay_settings', 'admin_id')) {
            DB::table('razorpay_settings')
                ->whereNull('admin_id')
                ->update(['admin_id' => 1]);
        }
    }

    public function down(): void
    {
        Schema::table('student_installments', function (Blueprint $table) {
            if (Schema::hasColumn('student_installments', 'admin_id')) {
                $table->dropIndex('student_installments_admin_id_index');
                $table->dropConstrainedForeignId('admin_id');
            }
        });

        Schema::table('student_fees', function (Blueprint $table) {
            if (Schema::hasColumn('student_fees', 'admin_id')) {
                $table->dropIndex('student_fees_admin_id_index');
                $table->dropConstrainedForeignId('admin_id');
            }
        });

        Schema::table('enrollments', function (Blueprint $table) {
            if (Schema::hasColumn('enrollments', 'admin_id')) {
                $table->dropIndex('enrollments_admin_id_index');
                $table->dropConstrainedForeignId('admin_id');
            }
        });

        Schema::table('users', function (Blueprint $table) {
            if (Schema::hasColumn('users', 'admin_id')) {
                $table->dropIndex('users_admin_id_role_index');
                $table->dropConstrainedForeignId('admin_id');
            }
        });
    }
};
