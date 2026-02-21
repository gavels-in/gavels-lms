<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('computer_requests', function (Blueprint $table) {
            $table->id();
            $table->foreignId('institute_id')->nullable()->constrained('institutes')->nullOnDelete();
            $table->foreignId('admin_id')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('student_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('computer_product_id')->constrained('computer_products')->cascadeOnDelete();
            $table->enum('status', [
                'pending',
                'approved',
                'rejected',
                'issued',
                'delivered',
                'return_requested',
                'return_approved',
                'returned',
                'refund_completed',
            ])->default('pending');
            $table->boolean('deposit_paid')->default(false);
            $table->timestamp('issue_date')->nullable();
            $table->timestamp('expected_delivery_date')->nullable();
            $table->timestamp('return_requested_at')->nullable();
            $table->timestamp('return_deadline')->nullable();
            $table->timestamp('return_completed_at')->nullable();
            $table->decimal('refund_amount', 10, 2)->nullable();
            $table->string('refund_transaction_ref', 120)->nullable();
            $table->timestamp('created_at')->useCurrent();

            $table->index(['student_id', 'status'], 'computer_requests_student_status_idx');
            $table->index(['admin_id', 'status'], 'computer_requests_admin_status_idx');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('computer_requests');
    }
};
