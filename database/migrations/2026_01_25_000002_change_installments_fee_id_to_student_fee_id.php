<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('installments', function (Blueprint $table) {

            // add column safely
            if (!Schema::hasColumn('installments', 'student_fee_id')) {

                $table->unsignedBigInteger('student_fee_id')
                      ->nullable()
                      ->after('enrollment_id');

                $table->foreign('student_fee_id')
                      ->references('id')
                      ->on('student_fees')
                      ->onDelete('cascade');
            }
        });
    }

    public function down(): void
    {
        Schema::table('installments', function (Blueprint $table) {

            if (Schema::hasColumn('installments', 'student_fee_id')) {

                $table->dropForeign(['student_fee_id']);
                $table->dropColumn('student_fee_id');
            }
        });
    }
};