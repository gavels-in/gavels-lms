<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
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
                $table->timestamps();
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('assets')) {
            Schema::dropIfExists('assets');
        }
    }
};
