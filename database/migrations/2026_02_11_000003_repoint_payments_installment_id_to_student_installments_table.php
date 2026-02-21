<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('payments') || !Schema::hasTable('student_installments')) {
            return;
        }

        if (!Schema::hasColumn('payments', 'installment_id')) {
            return;
        }

        // Backfill: if there are old payments referencing legacy installments rows,
        // copy those installments into student_installments so FK can be added safely.
        if (Schema::hasTable('installments')) {
            $exists = DB::table('payments')->count();
            if ($exists > 0) {
                DB::statement(
                    "INSERT INTO student_installments (id, student_fee_id, installment_no, amount, due_date, status, paid_amount, paid_at)\n" .
                    "SELECT i.id, i.fee_id, i.installment_no, i.amount, i.due_date, i.status, i.paid_amount, i.paid_at\n" .
                    "FROM installments i\n" .
                    "INNER JOIN payments p ON p.installment_id = i.id\n" .
                    "LEFT JOIN student_installments si ON si.id = i.id\n" .
                    "WHERE si.id IS NULL"
                );
            }
        }

        try {
            $row = DB::selectOne(
                "SELECT CONSTRAINT_NAME AS name\n" .
                "FROM information_schema.KEY_COLUMN_USAGE\n" .
                "WHERE TABLE_SCHEMA = DATABASE()\n" .
                "  AND TABLE_NAME = 'payments'\n" .
                "  AND COLUMN_NAME = 'installment_id'\n" .
                "  AND REFERENCED_TABLE_NAME IS NOT NULL\n" .
                "LIMIT 1"
            );

            if ($row && !empty($row->name)) {
                DB::statement('ALTER TABLE `payments` DROP FOREIGN KEY `' . $row->name . '`');
            }
        } catch (\Throwable $e) {
            // ignore
        }

        Schema::table('payments', function (Blueprint $table) {
            $table->foreign('installment_id')
                ->references('id')
                ->on('student_installments')
                ->onDelete('cascade');
        });
    }

    public function down(): void
    {
        if (!Schema::hasTable('payments') || !Schema::hasTable('installments')) {
            return;
        }

        if (!Schema::hasColumn('payments', 'installment_id')) {
            return;
        }

        try {
            $row = DB::selectOne(
                "SELECT CONSTRAINT_NAME AS name\n" .
                "FROM information_schema.KEY_COLUMN_USAGE\n" .
                "WHERE TABLE_SCHEMA = DATABASE()\n" .
                "  AND TABLE_NAME = 'payments'\n" .
                "  AND COLUMN_NAME = 'installment_id'\n" .
                "  AND REFERENCED_TABLE_NAME IS NOT NULL\n" .
                "LIMIT 1"
            );

            if ($row && !empty($row->name)) {
                DB::statement('ALTER TABLE `payments` DROP FOREIGN KEY `' . $row->name . '`');
            }
        } catch (\Throwable $e) {
            // ignore
        }

        Schema::table('payments', function (Blueprint $table) {
            $table->foreign('installment_id')
                ->references('id')
                ->on('installments')
                ->onDelete('cascade');
        });
    }
};
