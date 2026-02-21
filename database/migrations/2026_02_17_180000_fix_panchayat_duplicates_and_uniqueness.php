<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    private string $uniqueIndexName = 'panchayats_institute_id_name_unique';

    public function up(): void
    {
        if (!Schema::hasTable('panchayats')) {
            return;
        }

        // Keep sequential execution (no explicit transaction) because MySQL DDL
        // statements here can trigger implicit commits.
        $this->backfillNullInstituteIds();
        $this->mergeDuplicatePanchayats();
        $this->enforceInstituteIdMandatory();
        $this->addUniqueConstraint();
    }

    public function down(): void
    {
        if (!Schema::hasTable('panchayats')) {
            return;
        }

        if ($this->indexExists('panchayats', $this->uniqueIndexName)) {
            Schema::table('panchayats', function (Blueprint $table) {
                $table->dropUnique($this->uniqueIndexName);
            });
        }
    }

    private function backfillNullInstituteIds(): void
    {
        if (!Schema::hasColumn('panchayats', 'institute_id')) {
            return;
        }

        if (!Schema::hasTable('users') || !Schema::hasColumn('panchayats', 'admin_id') || !Schema::hasColumn('users', 'institute_id')) {
            return;
        }

        DB::statement(
            "UPDATE panchayats p
            JOIN users a ON a.id = p.admin_id
            SET p.institute_id = a.institute_id
            WHERE p.institute_id IS NULL
              AND a.institute_id IS NOT NULL"
        );
    }

    private function mergeDuplicatePanchayats(): void
    {
        if (!Schema::hasColumn('panchayats', 'institute_id') || !Schema::hasColumn('panchayats', 'name')) {
            return;
        }

        $duplicateGroups = DB::table('panchayats')
            ->select('institute_id', 'name', DB::raw('COUNT(*) as total'))
            ->whereNotNull('institute_id')
            ->groupBy('institute_id', 'name')
            ->havingRaw('COUNT(*) > 1')
            ->get();

        foreach ($duplicateGroups as $group) {
            $ids = DB::table('panchayats')
                ->where('institute_id', (int) $group->institute_id)
                ->where('name', (string) $group->name)
                ->orderByDesc('created_at')
                ->orderByDesc('id')
                ->pluck('id')
                ->values();

            if ($ids->count() < 2) {
                continue;
            }

            $keepId = (int) $ids->first();
            $duplicateIds = $ids->slice(1)->map(fn ($id) => (int) $id)->values();

            if ($duplicateIds->isEmpty()) {
                continue;
            }

            if (Schema::hasTable('users') && Schema::hasColumn('users', 'panchayat_id')) {
                DB::table('users')
                    ->whereIn('panchayat_id', $duplicateIds->all())
                    ->update(['panchayat_id' => $keepId]);
            }

            if (Schema::hasTable('student_intro_status') && Schema::hasColumn('student_intro_status', 'panchayat_id')) {
                foreach ($duplicateIds as $duplicateId) {
                    $statusRows = DB::table('student_intro_status')
                        ->where('panchayat_id', (int) $duplicateId)
                        ->get(['student_id', 'watched_at', 'created_at']);

                    foreach ($statusRows as $statusRow) {
                        DB::table('student_intro_status')->updateOrInsert(
                            [
                                'student_id' => (int) $statusRow->student_id,
                                'panchayat_id' => $keepId,
                            ],
                            [
                                'watched_at' => $statusRow->watched_at,
                                'created_at' => $statusRow->created_at ?? now(),
                            ]
                        );
                    }

                    DB::table('student_intro_status')
                        ->where('panchayat_id', (int) $duplicateId)
                        ->delete();
                }
            }

            DB::table('panchayats')
                ->whereIn('id', $duplicateIds->all())
                ->delete();
        }
    }

    private function addUniqueConstraint(): void
    {
        if (!Schema::hasColumn('panchayats', 'institute_id') || !Schema::hasColumn('panchayats', 'name')) {
            return;
        }

        if ($this->indexExists('panchayats', $this->uniqueIndexName)) {
            return;
        }

        Schema::table('panchayats', function (Blueprint $table) {
            $table->unique(['institute_id', 'name'], $this->uniqueIndexName);
        });
    }

    private function enforceInstituteIdMandatory(): void
    {
        if (!Schema::hasColumn('panchayats', 'institute_id')) {
            return;
        }

        // If institute_id is part of a foreign key (especially ON DELETE SET NULL),
        // MySQL can reject NOT NULL conversion. In that case, keep schema compatible.
        if ($this->hasForeignKeyOnColumn('panchayats', 'institute_id')) {
            return;
        }

        $nullCount = (int) DB::table('panchayats')->whereNull('institute_id')->count();
        if ($nullCount > 0) {
            return;
        }

        DB::statement('ALTER TABLE panchayats MODIFY institute_id BIGINT UNSIGNED NOT NULL');
    }

    private function indexExists(string $tableName, string $indexName): bool
    {
        $database = DB::connection()->getDatabaseName();
        if (!$database) {
            return false;
        }

        $row = DB::selectOne(
            'SELECT COUNT(1) AS total FROM information_schema.statistics WHERE table_schema = ? AND table_name = ? AND index_name = ?',
            [$database, $tableName, $indexName]
        );

        return ((int) ($row->total ?? 0)) > 0;
    }

    private function hasForeignKeyOnColumn(string $tableName, string $columnName): bool
    {
        $database = DB::connection()->getDatabaseName();
        if (!$database) {
            return false;
        }

        $row = DB::selectOne(
            'SELECT COUNT(1) AS total FROM information_schema.key_column_usage WHERE table_schema = ? AND table_name = ? AND column_name = ? AND referenced_table_name IS NOT NULL',
            [$database, $tableName, $columnName]
        );

        return ((int) ($row->total ?? 0)) > 0;
    }
};
