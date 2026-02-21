<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('enrollments', function (Blueprint $table) {
            if (!Schema::hasColumn('enrollments', 'computer_assigned')) {
                $table->boolean('computer_assigned')->default(false)->after('access_expires_at');
            }
            if (!Schema::hasColumn('enrollments', 'computer_asset_id')) {
                $table->unsignedBigInteger('computer_asset_id')->nullable()->after('computer_assigned');
            }
            if (!Schema::hasColumn('enrollments', 'computer_model')) {
                $table->string('computer_model', 120)->nullable()->after('computer_asset_id');
            }
            if (!Schema::hasColumn('enrollments', 'market_price')) {
                $table->decimal('market_price', 10, 2)->default(0)->after('computer_model');
            }
            if (!Schema::hasColumn('enrollments', 'deposit_amount')) {
                $table->decimal('deposit_amount', 10, 2)->default(0)->after('market_price');
            }
            if (!Schema::hasColumn('enrollments', 'monthly_amount')) {
                $table->decimal('monthly_amount', 10, 2)->default(0)->after('deposit_amount');
            }
            if (!Schema::hasColumn('enrollments', 'duration_months')) {
                $table->unsignedInteger('duration_months')->default(0)->after('monthly_amount');
            }
            if (!Schema::hasColumn('enrollments', 'total_computer_amount')) {
                $table->decimal('total_computer_amount', 10, 2)->default(0)->after('duration_months');
            }
            if (!Schema::hasColumn('enrollments', 'one_time_charge')) {
                $table->decimal('one_time_charge', 10, 2)->default(0)->after('total_computer_amount');
            }
            if (!Schema::hasColumn('enrollments', 'repair_deduction_rule_type')) {
                $table->string('repair_deduction_rule_type', 20)->nullable()->after('one_time_charge');
            }
            if (!Schema::hasColumn('enrollments', 'repair_deduction_rule_value')) {
                $table->decimal('repair_deduction_rule_value', 10, 2)->default(0)->after('repair_deduction_rule_type');
            }
            if (!Schema::hasColumn('enrollments', 'refundable')) {
                $table->boolean('refundable')->default(true)->after('repair_deduction_rule_value');
            }
            if (!Schema::hasColumn('enrollments', 'repair_cost')) {
                $table->decimal('repair_cost', 10, 2)->default(0)->after('refundable');
            }
            if (!Schema::hasColumn('enrollments', 'refund_amount')) {
                $table->decimal('refund_amount', 10, 2)->default(0)->after('repair_cost');
            }
            if (!Schema::hasColumn('enrollments', 'computer_status')) {
                $table->string('computer_status', 20)->default('not_issued')->after('refund_amount');
            }
        });
    }

    public function down(): void
    {
        Schema::table('enrollments', function (Blueprint $table) {
            $columns = [
                'computer_status',
                'refund_amount',
                'repair_cost',
                'refundable',
                'repair_deduction_rule_value',
                'repair_deduction_rule_type',
                'one_time_charge',
                'total_computer_amount',
                'duration_months',
                'monthly_amount',
                'deposit_amount',
                'market_price',
                'computer_model',
                'computer_asset_id',
                'computer_assigned',
            ];

            foreach ($columns as $column) {
                if (Schema::hasColumn('enrollments', $column)) {
                    $table->dropColumn($column);
                }
            }
        });
    }
};
