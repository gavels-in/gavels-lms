<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasColumn('payments', 'installment_id')) {
            DB::statement('ALTER TABLE `payments` MODIFY `installment_id` BIGINT UNSIGNED NULL');
        }

        Schema::table('payments', function (Blueprint $table) {
            if (!Schema::hasColumn('payments', 'additional_fee_id')) {
                $table->unsignedBigInteger('additional_fee_id')->nullable()->after('installment_id');
                $table->index('additional_fee_id', 'payments_additional_fee_id_index');
            }
        });
    }

    public function down(): void
    {
        Schema::table('payments', function (Blueprint $table) {
            if (Schema::hasColumn('payments', 'additional_fee_id')) {
                $table->dropIndex('payments_additional_fee_id_index');
                $table->dropColumn('additional_fee_id');
            }
        });

        if (Schema::hasColumn('payments', 'installment_id')) {
            DB::statement('ALTER TABLE `payments` MODIFY `installment_id` BIGINT UNSIGNED NOT NULL');
        }
    }
};
