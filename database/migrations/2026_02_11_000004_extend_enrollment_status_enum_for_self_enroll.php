<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('enrollments') || !Schema::hasColumn('enrollments', 'status')) {
            return;
        }

        // Extend enum to support self-enrollment + expiry flow.
        DB::statement("ALTER TABLE `enrollments` MODIFY `status` ENUM('pending','enrolled','expired','blocked') NOT NULL DEFAULT 'enrolled'");
    }

    public function down(): void
    {
        if (!Schema::hasTable('enrollments') || !Schema::hasColumn('enrollments', 'status')) {
            return;
        }

        // Revert to original enum.
        // Any rows with 'pending'/'expired' must be handled before rollback.
        DB::statement("ALTER TABLE `enrollments` MODIFY `status` ENUM('enrolled','blocked') NOT NULL DEFAULT 'enrolled'");
    }
};
