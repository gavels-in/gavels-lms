<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        if (Schema::hasTable('assets')) {
            Schema::drop('assets');
        }

        if (Schema::hasTable('enrollments')) {
            try {
                DB::statement('ALTER TABLE enrollments DROP FOREIGN KEY enrollments_computer_asset_id_foreign');
            } catch (\Throwable $e) {
                // Ignore if foreign key does not exist.
            }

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

        if (Schema::hasTable('payments')) {
            Schema::table('payments', function (Blueprint $table) {
                if (Schema::hasColumn('payments', 'additional_fee_id')) {
                    try {
                        $table->dropIndex('payments_additional_fee_id_index');
                    } catch (\Throwable $e) {
                        // Ignore if index does not exist.
                    }

                    $table->dropColumn('additional_fee_id');
                }
            });
        }

        if (Schema::hasTable('additional_fees')) {
            Schema::table('additional_fees', function (Blueprint $table) {
                $columns = [
                    'asset_id',
                    'enrollment_id',
                    'installment_no',
                    'due_date',
                ];

                foreach ($columns as $column) {
                    if (Schema::hasColumn('additional_fees', $column)) {
                        $table->dropColumn($column);
                    }
                }
            });
        }
    }

    public function down(): void
    {
        if (!Schema::hasTable('assets')) {
            Schema::create('assets', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('institute_id')->nullable()->index();
                $table->unsignedBigInteger('admin_id')->nullable()->index();
                $table->string('asset_type', 40)->default('computer')->index();
                $table->string('model_name', 120);
                $table->string('serial_no', 120)->nullable()->index();
                $table->decimal('market_price', 10, 2)->default(0);
                $table->string('status', 20)->default('active')->index();
                $table->timestamp('created_at')->useCurrent();
            });
        }

        if (Schema::hasTable('enrollments')) {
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

        if (Schema::hasTable('additional_fees')) {
            Schema::table('additional_fees', function (Blueprint $table) {
                if (!Schema::hasColumn('additional_fees', 'enrollment_id')) {
                    $table->unsignedBigInteger('enrollment_id')->nullable()->after('student_id')->index();
                }
                if (!Schema::hasColumn('additional_fees', 'asset_id')) {
                    $table->unsignedBigInteger('asset_id')->nullable()->after('enrollment_id')->index();
                }
                if (!Schema::hasColumn('additional_fees', 'installment_no')) {
                    $table->unsignedInteger('installment_no')->nullable()->after('fee_type');
                }
                if (!Schema::hasColumn('additional_fees', 'due_date')) {
                    $table->date('due_date')->nullable()->after('installment_no');
                }
            });
        }

        if (Schema::hasTable('payments')) {
            Schema::table('payments', function (Blueprint $table) {
                if (!Schema::hasColumn('payments', 'additional_fee_id')) {
                    $table->unsignedBigInteger('additional_fee_id')->nullable()->after('installment_id');
                    $table->index('additional_fee_id', 'payments_additional_fee_id_index');
                }
            });
        }
    }
};
