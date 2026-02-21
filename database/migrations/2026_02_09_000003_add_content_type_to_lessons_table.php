<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('lessons', function (Blueprint $table) {
            if (!Schema::hasColumn('lessons', 'content_type')) {
                $table->string('content_type', 20)->nullable()->after('title');
            }
        });

        // Backfill from existing `type` column if present.
        if (Schema::hasColumn('lessons', 'type') && Schema::hasColumn('lessons', 'content_type')) {
            DB::table('lessons')->whereNull('content_type')->update([
                'content_type' => DB::raw('type'),
            ]);
        }
    }

    public function down(): void
    {
        Schema::table('lessons', function (Blueprint $table) {
            if (Schema::hasColumn('lessons', 'content_type')) {
                $table->dropColumn('content_type');
            }
        });
    }
};
