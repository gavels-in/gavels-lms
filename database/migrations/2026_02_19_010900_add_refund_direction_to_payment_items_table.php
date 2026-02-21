<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('payment_items')) {
            return;
        }

        Schema::table('payment_items', function (Blueprint $table): void {
            if (!Schema::hasColumn('payment_items', 'direction')) {
                $table->enum('direction', ['credit', 'debit'])->default('credit')->after('type');
                $table->index(['type', 'direction'], 'payment_items_type_direction_idx');
            }
        });

        DB::statement("ALTER TABLE payment_items MODIFY type ENUM('course','computer','refund') NOT NULL");
    }

    public function down(): void
    {
        if (!Schema::hasTable('payment_items')) {
            return;
        }

        DB::statement("ALTER TABLE payment_items MODIFY type ENUM('course','computer') NOT NULL");

        Schema::table('payment_items', function (Blueprint $table): void {
            if (Schema::hasColumn('payment_items', 'direction')) {
                $table->dropIndex('payment_items_type_direction_idx');
                $table->dropColumn('direction');
            }
        });
    }
};
