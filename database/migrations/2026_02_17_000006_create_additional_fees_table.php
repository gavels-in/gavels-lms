<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('additional_fees')) {
            Schema::create('additional_fees', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('institute_id')->nullable()->index();
                $table->unsignedBigInteger('admin_id')->nullable()->index();
                $table->foreignId('student_id')->constrained('users')->cascadeOnDelete();
                $table->foreignId('student_fee_id')->nullable()->constrained('student_fees')->cascadeOnDelete();
                $table->string('fee_type', 50);
                $table->decimal('amount', 10, 2)->default(0);
                $table->string('status', 20)->default('pending');
                $table->timestamps();

                $table->index(['student_id', 'fee_type']);
                $table->unique(['student_fee_id', 'fee_type'], 'uniq_additional_fee_type_per_student_fee');
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('additional_fees')) {
            Schema::dropIfExists('additional_fees');
        }
    }
};
