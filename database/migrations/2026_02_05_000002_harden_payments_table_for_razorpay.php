<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('payments', function (Blueprint $table) {
            if (!Schema::hasColumn('payments', 'admin_id')) {
                $table->foreignId('admin_id')->nullable()->after('id')->constrained('users')->nullOnDelete();
            }

            if (!Schema::hasColumn('payments', 'status')) {
                $table->string('status')->default('success')->after('razorpay_order_id');
            }
        });

        Schema::table('payments', function (Blueprint $table) {
            if (!Schema::hasColumn('payments', 'razorpay_payment_id') || !Schema::hasColumn('payments', 'razorpay_order_id')) {
                return;
            }

            $table->unique(['razorpay_payment_id'], 'payments_razorpay_payment_id_unique');
            $table->unique(['razorpay_order_id'], 'payments_razorpay_order_id_unique');
        });
    }

    public function down(): void
    {
        Schema::table('payments', function (Blueprint $table) {
            $table->dropUnique('payments_razorpay_payment_id_unique');
            $table->dropUnique('payments_razorpay_order_id_unique');

            if (Schema::hasColumn('payments', 'status')) {
                $table->dropColumn('status');
            }

            if (Schema::hasColumn('payments', 'admin_id')) {
                $table->dropConstrainedForeignId('admin_id');
            }
        });
    }
};
