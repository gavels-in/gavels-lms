<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('users') && !Schema::hasColumn('users', 'late_admission_fee')) {
            Schema::table('users', function (Blueprint $table) {
                $table->decimal('late_admission_fee', 10, 2)
                    ->default(0)
                    ->after('admission_session_id');
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('users') && Schema::hasColumn('users', 'late_admission_fee')) {
            Schema::table('users', function (Blueprint $table) {
                $table->dropColumn('late_admission_fee');
            });
        }
    }
};
