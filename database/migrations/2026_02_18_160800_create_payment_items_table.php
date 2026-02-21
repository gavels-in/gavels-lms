<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('payment_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('institute_id')->nullable()->constrained('institutes')->nullOnDelete();
            $table->foreignId('admin_id')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('payment_id')->constrained('payments')->cascadeOnDelete();
            $table->enum('type', ['course', 'computer']);
            $table->unsignedBigInteger('reference_id');
            $table->decimal('amount', 10, 2);
            $table->timestamp('created_at')->useCurrent();

            $table->index(['payment_id', 'type'], 'payment_items_payment_type_idx');
            $table->index(['type', 'reference_id'], 'payment_items_type_reference_idx');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('payment_items');
    }
};
