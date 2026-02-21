<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            if (!Schema::hasColumn('users', 'razorpay_key_id')) {
                $table->string('razorpay_key_id')->nullable()->after('admin_id');
            }
            if (!Schema::hasColumn('users', 'razorpay_key_secret')) {
                $table->text('razorpay_key_secret')->nullable()->after('razorpay_key_id');
            }
            if (!Schema::hasColumn('users', 'razorpay_webhook_secret')) {
                $table->text('razorpay_webhook_secret')->nullable()->after('razorpay_key_secret');
            }
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $columns = [];
            foreach (['razorpay_key_id', 'razorpay_key_secret', 'razorpay_webhook_secret'] as $col) {
                if (Schema::hasColumn('users', $col)) {
                    $columns[] = $col;
                }
            }

            if (!empty($columns)) {
                $table->dropColumn($columns);
            }
        });
    }
};
