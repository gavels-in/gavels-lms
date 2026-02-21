<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('additional_fees', function (Blueprint $table) {
            if (!Schema::hasColumn('additional_fees', 'enrollment_id')) {
                $table->unsignedBigInteger('enrollment_id')->nullable()->after('student_id')->index();
            }
            if (!Schema::hasColumn('additional_fees', 'asset_id')) {
                $table->unsignedBigInteger('asset_id')->nullable()->after('enrollment_id')->index();
            }
            if (!Schema::hasColumn('additional_fees', 'reference')) {
                $table->string('reference', 120)->nullable()->after('status');
            }
            if (!Schema::hasColumn('additional_fees', 'notes')) {
                $table->text('notes')->nullable()->after('reference');
            }
            if (!Schema::hasColumn('additional_fees', 'paid_at')) {
                $table->timestamp('paid_at')->nullable()->after('notes');
            }
        });
    }

    public function down(): void
    {
        Schema::table('additional_fees', function (Blueprint $table) {
            foreach (['paid_at', 'notes', 'reference', 'asset_id', 'enrollment_id'] as $column) {
                if (Schema::hasColumn('additional_fees', $column)) {
                    $table->dropColumn($column);
                }
            }
        });
    }
};
