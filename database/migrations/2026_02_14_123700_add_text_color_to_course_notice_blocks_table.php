<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('course_notice_blocks')) {
            return;
        }

        Schema::table('course_notice_blocks', function (Blueprint $table) {
            if (!Schema::hasColumn('course_notice_blocks', 'text_color')) {
                $table->string('text_color', 20)->nullable()->after('bg_color');
            }
        });
    }

    public function down(): void
    {
        if (!Schema::hasTable('course_notice_blocks')) {
            return;
        }

        Schema::table('course_notice_blocks', function (Blueprint $table) {
            if (Schema::hasColumn('course_notice_blocks', 'text_color')) {
                $table->dropColumn('text_color');
            }
        });
    }
};
