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
            $table->enum('delivery_mode', ['pickup', 'courier'])->default('courier')->after('expected_delivery_date');
            $table->longText('delivery_address')->nullable()->after('delivery_mode');
            $table->string('courier_tracking_id', 120)->nullable()->after('delivery_address');
        });

        DB::table('computer_requests')
            ->whereNull('delivery_mode')
            ->update(['delivery_mode' => 'courier']);
    }

    public function down(): void
    {
        Schema::table('computer_requests', function (Blueprint $table): void {
            $table->dropColumn(['delivery_mode', 'delivery_address', 'courier_tracking_id']);
        });
    }
};
