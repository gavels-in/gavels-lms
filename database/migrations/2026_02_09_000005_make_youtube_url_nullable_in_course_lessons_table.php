<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        $driver = DB::getDriverName();

        if ($driver === 'sqlite') {
            // SQLite cannot reliably alter column nullability without table rebuild.
            // We keep the column as-is; PDF lessons will store empty string for youtube_url.
            return;
        }

        if ($driver === 'mysql') {
            DB::statement("ALTER TABLE course_lessons MODIFY youtube_url VARCHAR(255) NULL");
            return;
        }

        // Fallback: no-op for unsupported drivers.
    }

    public function down(): void
    {
        $driver = DB::getDriverName();

        if ($driver === 'sqlite') {
            return;
        }

        if ($driver === 'mysql') {
            DB::statement("ALTER TABLE course_lessons MODIFY youtube_url VARCHAR(255) NOT NULL");
            return;
        }
    }
};
