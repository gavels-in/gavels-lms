<?php

use App\Models\Enrollment;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('enrollments', function (Blueprint $table) {
            if (! Schema::hasColumn('enrollments', 'access_expires_at')) {
                $table->timestamp('access_expires_at')->nullable()->after('created_at');
            }
        });

        if (! Schema::hasColumn('enrollments', 'access_expires_at')) {
            return;
        }

        // Backfill only when NULL: access_expires_at = created_at + course.duration_months
        // Chunked update in PHP to keep it portable across DB drivers.
        Enrollment::query()
            ->whereNull('access_expires_at')
            ->with('course:id,duration_months')
            ->orderBy('id')
            ->chunkById(500, function ($enrollments) {
                foreach ($enrollments as $enr) {
                    $days = (int) ($enr->course?->duration_months ?? 365);
                    if ($days <= 0) {
                        $days = 365;
                    }
                    $created = $enr->created_at ? Carbon::parse($enr->created_at) : now();
                    $enr->access_expires_at = $created->copy()->addDays($days);
                    $enr->save();
                }
            });
    }

    public function down(): void
    {
        Schema::table('enrollments', function (Blueprint $table) {
            if (Schema::hasColumn('enrollments', 'access_expires_at')) {
                $table->dropColumn('access_expires_at');
            }
        });
    }
};
