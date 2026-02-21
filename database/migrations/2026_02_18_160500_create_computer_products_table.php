<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('computer_products', function (Blueprint $table) {
            $table->id();
            $table->foreignId('institute_id')->nullable()->constrained('institutes')->nullOnDelete();
            $table->foreignId('admin_id')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('course_id')->constrained('courses')->cascadeOnDelete();
            $table->decimal('price', 10, 2);
            $table->decimal('deposit_amount', 10, 2);
            $table->decimal('installment_amount', 10, 2);
            $table->unsignedInteger('total_installments')->default(0);
            $table->longText('terms_text')->nullable();
            $table->enum('eligibility_rule', ['second_installment_paid'])->default('second_installment_paid');
            $table->boolean('is_active')->default(true);
            $table->timestamp('created_at')->useCurrent();

            $table->index(['admin_id', 'course_id', 'is_active'], 'computer_products_admin_course_active_idx');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('computer_products');
    }
};
