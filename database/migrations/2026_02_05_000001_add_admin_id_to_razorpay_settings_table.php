<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('razorpay_settings', function (Blueprint $table) {
            if (!Schema::hasColumn('razorpay_settings', 'admin_id')) {
                $table->foreignId('admin_id')->nullable()->after('id')->constrained('users')->nullOnDelete();
            }
        });

        Schema::table('razorpay_settings', function (Blueprint $table) {
            $table->unique(['admin_id'], 'razorpay_settings_admin_id_unique');
        });
    }

    public function down(): void
    {
        Schema::table('razorpay_settings', function (Blueprint $table) {
            $table->dropUnique('razorpay_settings_admin_id_unique');

            if (Schema::hasColumn('razorpay_settings', 'admin_id')) {
                $table->dropConstrainedForeignId('admin_id');
            }
        });
    }
};
