<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('admission_sessions')) {
            Schema::create('admission_sessions', function (Blueprint $table) {
                $table->id();
                $table->foreignId('admin_id')->constrained('users')->cascadeOnDelete();
                $table->string('session_name');
                $table->date('start_date')->nullable();
                $table->date('end_date')->nullable();
                $table->boolean('is_active')->default(true);
                $table->timestamps();

                $table->index(['admin_id', 'is_active'], 'admission_sessions_admin_active_index');
                $table->index(['admin_id', 'start_date'], 'admission_sessions_admin_start_date_index');
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('admission_sessions')) {
            Schema::dropIfExists('admission_sessions');
        }
    }
};
