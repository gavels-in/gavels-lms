<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('panchayats')) {
            return;
        }

        if (Schema::hasColumn('panchayats', 'intro_video_url')) {
            return;
        }

        Schema::table('panchayats', function (Blueprint $table) {
            $table->string('intro_video_url')->nullable()->after('admin_id');
        });
    }

    public function down(): void
    {
        if (!Schema::hasTable('panchayats')) {
            return;
        }

        if (!Schema::hasColumn('panchayats', 'intro_video_url')) {
            return;
        }

        Schema::table('panchayats', function (Blueprint $table) {
            $table->dropColumn('intro_video_url');
        });
    }
};
