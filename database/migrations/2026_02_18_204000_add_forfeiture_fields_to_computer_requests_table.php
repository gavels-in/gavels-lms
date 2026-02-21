<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('computer_requests', function (Blueprint $table): void {
            $table->boolean('deposit_forfeited')->default(false)->after('refund_transaction_ref');
            $table->timestamp('forfeited_at')->nullable()->after('deposit_forfeited');
        });

        DB::statement("ALTER TABLE computer_requests MODIFY status ENUM('pending','approved','rejected','issued','delivered','return_requested','return_approved','returned','refund_completed','forfeited') NOT NULL DEFAULT 'pending'");
    }

    public function down(): void
    {
        DB::statement("ALTER TABLE computer_requests MODIFY status ENUM('pending','approved','rejected','issued','delivered','return_requested','return_approved','returned','refund_completed') NOT NULL DEFAULT 'pending'");

        Schema::table('computer_requests', function (Blueprint $table): void {
            $table->dropColumn(['deposit_forfeited', 'forfeited_at']);
        });
    }
};
