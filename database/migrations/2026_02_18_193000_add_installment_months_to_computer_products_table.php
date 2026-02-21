<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('computer_products', function (Blueprint $table) {
            $table->unsignedInteger('installment_months')->nullable()->after('deposit_amount');
        });

        DB::table('computer_products')
            ->whereNull('installment_months')
            ->update([
                'installment_months' => DB::raw('GREATEST(total_installments, 1)'),
            ]);
    }

    public function down(): void
    {
        Schema::table('computer_products', function (Blueprint $table) {
            $table->dropColumn('installment_months');
        });
    }
};
