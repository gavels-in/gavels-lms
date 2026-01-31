<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        $tableName = 'enrollments';

        $duplicates = DB::table($tableName)
            ->select('user_id', 'course_id', DB::raw('MAX(id) as keep_id'), DB::raw('COUNT(*) as cnt'))
            ->groupBy('user_id', 'course_id')
            ->having('cnt', '>', 1)
            ->get();

        foreach ($duplicates as $row) {
            $toDelete = DB::table($tableName)
                ->where('user_id', $row->user_id)
                ->where('course_id', $row->course_id)
                ->where('id', '!=', $row->keep_id)
                ->pluck('id');

            foreach ($toDelete as $oldId) {
                DB::table('student_fees')->where('enrollment_id', $oldId)->update(['enrollment_id' => $row->keep_id]);
                DB::table($tableName)->where('id', $oldId)->delete();
            }
        }

        $indexExists = DB::selectOne("
            SELECT 1 FROM information_schema.statistics
            WHERE table_schema = DATABASE()
            AND table_name = ?
            AND index_name = 'enrollments_user_id_course_id_unique'
        ", [$tableName]);

        if (!$indexExists) {
            Schema::table($tableName, function (Blueprint $table) {
                $table->unique(['user_id', 'course_id']);
            });
        }
    }

    public function down(): void
    {
        $indexExists = DB::selectOne("
            SELECT 1 FROM information_schema.statistics
            WHERE table_schema = DATABASE()
            AND table_name = 'enrollments'
            AND index_name = 'enrollments_user_id_course_id_unique'
        ");
        if ($indexExists) {
            Schema::table('enrollments', function (Blueprint $table) {
                $table->dropUnique(['user_id', 'course_id']);
            });
        }
    }
};
