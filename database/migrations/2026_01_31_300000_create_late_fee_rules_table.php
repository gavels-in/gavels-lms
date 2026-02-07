<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('late_fee_rules', function (Blueprint $table) {
            $table->id();
            $table->string('plan_type', 1);
            $table->unsignedInteger('from_days');
            $table->unsignedInteger('to_days');
            $table->string('fee_type', 20);
            $table->decimal('fee_value', 12, 2);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('late_fee_rules');
    }
};
