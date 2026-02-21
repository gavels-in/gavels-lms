<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('additional_fees', function (Blueprint $table) {
            if (!Schema::hasColumn('additional_fees', 'installment_no')) {
                $table->unsignedInteger('installment_no')->nullable()->after('fee_type');
            }

            if (!Schema::hasColumn('additional_fees', 'due_date')) {
                $table->date('due_date')->nullable()->after('installment_no');
            }
        });
    }

    public function down(): void
    {
        Schema::table('additional_fees', function (Blueprint $table) {
            if (Schema::hasColumn('additional_fees', 'due_date')) {
                $table->dropColumn('due_date');
            }

            if (Schema::hasColumn('additional_fees', 'installment_no')) {
                $table->dropColumn('installment_no');
            }
        });
    }
};
