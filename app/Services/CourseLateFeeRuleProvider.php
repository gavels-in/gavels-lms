<?php

namespace App\Services;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Read-only provider for course-specific late fee rules from course_late_fee_rules.
 * Fetches rules by course_id + plan. Returns array only. No calculations.
 * Supports: is_active filter, to_days NULL (open-ended slab).
 */
class CourseLateFeeRuleProvider
{
    /**
     * Fetch rules for a course and plan. Returns array of rule arrays.
     * Structure: ['from_days' => int, 'to_days' => int|null, 'amount' => float]
     * to_days = null means open-ended (days_late >= from_days).
     * Only returns rules where is_active = 1 (if column exists).
     */
    public function getRulesForCourseAndPlan(int $courseId, string $plan): array
    {
        if (!Schema::hasTable('course_late_fee_rules')) {
            return [];
        }

        $query = DB::table('course_late_fee_rules')
            ->where('course_id', $courseId)
            ->where('plan', $plan)
            ->orderBy('from_days');

        if (Schema::hasColumn('course_late_fee_rules', 'is_active')) {
            $query->where('is_active', 1);
        }

        $rows = $query->get();

        if ($rows->isEmpty()) {
            return [];
        }

        return $rows->map(fn ($row) => [
            'from_days' => (int) $row->from_days,
            'to_days'   => isset($row->to_days) && $row->to_days !== null ? (int) $row->to_days : null,
            'amount'    => (float) $row->amount,
        ])->all();
    }
}
