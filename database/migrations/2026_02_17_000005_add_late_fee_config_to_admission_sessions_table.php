<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('admission_sessions')) {
            Schema::table('admission_sessions', function (Blueprint $table) {
                if (!Schema::hasColumn('admission_sessions', 'late_fee_after_days')) {
                    $table->unsignedInteger('late_fee_after_days')
                        ->nullable()
                        ->after('end_date');
                }

                if (!Schema::hasColumn('admission_sessions', 'late_admission_fee')) {
                    $table->decimal('late_admission_fee', 10, 2)
                        ->default(0)
                        ->after('late_fee_after_days');
                }
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('admission_sessions')) {
            Schema::table('admission_sessions', function (Blueprint $table) {
                if (Schema::hasColumn('admission_sessions', 'late_admission_fee')) {
                    $table->dropColumn('late_admission_fee');
                }
                if (Schema::hasColumn('admission_sessions', 'late_fee_after_days')) {
                    $table->dropColumn('late_fee_after_days');
                }
            });
        }
    }
};
