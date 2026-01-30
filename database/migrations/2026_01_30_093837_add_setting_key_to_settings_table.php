<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasColumn('settings', 'setting_key')) {
            Schema::table('settings', function (Blueprint $table) {
                $table->string('setting_key')->after('id');
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasColumn('settings', 'setting_key')) {
            Schema::table('settings', function (Blueprint $table) {
                $table->dropColumn('setting_key');
            });
        }
    }
};