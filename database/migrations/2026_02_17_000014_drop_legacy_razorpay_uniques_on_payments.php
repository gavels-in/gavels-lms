<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        foreach ([
            'uq_razorpay_payment',
            'uq_razorpay_order',
            'payments_razorpay_payment_id_unique',
            'payments_razorpay_order_id_unique',
        ] as $indexName) {
            if ($this->indexExists('payments', $indexName)) {
                DB::statement("ALTER TABLE `payments` DROP INDEX `{$indexName}`");
            }
        }
    }

    public function down(): void
    {
        if (Schema::hasColumn('payments', 'razorpay_payment_id') && !$this->indexExists('payments', 'uq_razorpay_payment')) {
            DB::statement('ALTER TABLE `payments` ADD UNIQUE `uq_razorpay_payment` (`razorpay_payment_id`)');
        }

        if (Schema::hasColumn('payments', 'razorpay_order_id') && !$this->indexExists('payments', 'uq_razorpay_order')) {
            DB::statement('ALTER TABLE `payments` ADD UNIQUE `uq_razorpay_order` (`razorpay_order_id`)');
        }
    }

    private function indexExists(string $table, string $indexName): bool
    {
        $dbName = DB::getDatabaseName();

        $rows = DB::select(
            'SELECT 1 FROM information_schema.statistics WHERE table_schema = ? AND table_name = ? AND index_name = ? LIMIT 1',
            [$dbName, $table, $indexName]
        );

        return !empty($rows);
    }
};
