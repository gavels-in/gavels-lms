<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('payments', function (Blueprint $table) {
            try {
                $table->dropUnique('payments_razorpay_payment_id_unique');
            } catch (\Throwable $e) {
                // Index may not exist in some environments.
            }

            try {
                $table->dropUnique('payments_razorpay_order_id_unique');
            } catch (\Throwable $e) {
                // Index may not exist in some environments.
            }
        });
    }

    public function down(): void
    {
        Schema::table('payments', function (Blueprint $table) {
            if (Schema::hasColumn('payments', 'razorpay_payment_id')) {
                $table->unique(['razorpay_payment_id'], 'payments_razorpay_payment_id_unique');
            }

            if (Schema::hasColumn('payments', 'razorpay_order_id')) {
                $table->unique(['razorpay_order_id'], 'payments_razorpay_order_id_unique');
            }
        });
    }
};
