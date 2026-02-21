<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('computer_installments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('institute_id')->nullable()->constrained('institutes')->nullOnDelete();
            $table->foreignId('admin_id')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('request_id')->constrained('computer_requests')->cascadeOnDelete();
            $table->unsignedInteger('installment_number');
            $table->decimal('amount', 10, 2);
            $table->date('due_date');
            $table->timestamp('paid_at')->nullable();
            $table->enum('status', ['pending', 'paid'])->default('pending');
            $table->timestamp('created_at')->useCurrent();

            $table->unique(['request_id', 'installment_number'], 'computer_installments_req_no_unique');
            $table->index(['request_id', 'status'], 'computer_installments_req_status_idx');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('computer_installments');
    }
};
