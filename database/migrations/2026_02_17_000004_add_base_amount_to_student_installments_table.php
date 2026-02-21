<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('student_installments') && !Schema::hasColumn('student_installments', 'base_amount')) {
            Schema::table('student_installments', function (Blueprint $table) {
                $table->decimal('base_amount', 10, 2)
                    ->nullable()
                    ->after('amount');
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('student_installments') && Schema::hasColumn('student_installments', 'base_amount')) {
            Schema::table('student_installments', function (Blueprint $table) {
                $table->dropColumn('base_amount');
            });
        }
    }
};
