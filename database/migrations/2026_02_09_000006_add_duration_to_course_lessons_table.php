<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasColumn('course_lessons', 'duration')) {
            Schema::table('course_lessons', function (Blueprint $table) {
                $table->integer('duration')->nullable()->after('content_url');
            });
        }

        if (!Schema::hasColumn('course_lessons', 'youtube_video_id')) {
            Schema::table('course_lessons', function (Blueprint $table) {
                $table->string('youtube_video_id')->nullable()->after('duration');
            });
        }

        if (!Schema::hasColumn('course_lessons', 'video_duration_seconds')) {
            Schema::table('course_lessons', function (Blueprint $table) {
                $table->integer('video_duration_seconds')->nullable()->after('youtube_video_id');
            });
        }
    }

    public function down(): void
    {
        $toDrop = [];
        foreach (['duration', 'youtube_video_id', 'video_duration_seconds'] as $col) {
            if (Schema::hasColumn('course_lessons', $col)) {
                $toDrop[] = $col;
            }
        }

        if (!empty($toDrop)) {
            Schema::table('course_lessons', function (Blueprint $table) use ($toDrop) {
                $table->dropColumn($toDrop);
            });
        }
    }
};
