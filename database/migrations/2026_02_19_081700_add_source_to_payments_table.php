<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('payments')) {
            return;
        }

        Schema::table('payments', function (Blueprint $table) {
            if (!Schema::hasColumn('payments', 'source')) {
                $table->enum('source', ['razorpay', 'manual', 'system', 'exam'])
                    ->nullable()
                    ->after('status');
            }
        });
    }

    public function down(): void
    {
        if (!Schema::hasTable('payments') || !Schema::hasColumn('payments', 'source')) {
            return;
        }

        Schema::table('payments', function (Blueprint $table) {
            $table->dropColumn('source');
        });
    }
};
