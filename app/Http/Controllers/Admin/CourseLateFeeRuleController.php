<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Course;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Validation\Rule;

/**
 * Admin UI for managing course-wise late fee rules.
 * Saves rules to course_late_fee_rules. No late fee calculation here.
 */
class CourseLateFeeRuleController extends Controller
{
    public function index(Request $request)
    {
        $courses = Course::orderBy('title')->get(['id', 'title']);
        $rulesGrouped = $this->loadRulesGroupedByCourseAndPlan();
        $selectedCourseId = $request->query('course_id') ? (int) $request->query('course_id') : null;

        return view('admin.courses.late-fee-rules.index', [
            'courses'          => $courses,
            'rulesGrouped'     => $rulesGrouped,
            'selectedCourseId' => $selectedCourseId,
        ]);
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'course_id' => ['required', 'integer', 'exists:courses,id'],
            'plan'      => ['required', Rule::in(['A', 'B'])],
            'slabs'     => ['required', 'array', 'size:3'],
            'slabs.0.from_days' => ['required', 'integer', 'min:0'],
            'slabs.0.to_days'   => ['required', 'integer', 'min:0', 'gte:slabs.0.from_days'],
            'slabs.0.amount'    => ['required', 'numeric', 'min:0'],
            'slabs.1.from_days' => ['required', 'integer', 'min:0'],
            'slabs.1.to_days'   => ['required', 'integer', 'min:0', 'gte:slabs.1.from_days'],
            'slabs.1.amount'    => ['required', 'numeric', 'min:0'],
            'slabs.2.from_days' => ['required', 'integer', 'min:0'],
            'slabs.2.to_days'   => ['nullable', 'integer', 'min:0', 'gte:slabs.2.from_days'],
            'slabs.2.amount'    => ['required', 'numeric', 'min:0'],
        ]);

        $courseId = (int) $validated['course_id'];
        $plan = $validated['plan'];

        DB::transaction(function () use ($courseId, $plan, $validated) {
            DB::table('course_late_fee_rules')
                ->where('course_id', $courseId)
                ->where('plan', $plan)
                ->delete();

            $hasIsActive = Schema::hasColumn('course_late_fee_rules', 'is_active');

            foreach ($validated['slabs'] as $slab) {
                $toDaysVal = $slab['to_days'] ?? '';
                $toDays = ($toDaysVal !== '' && $toDaysVal !== null)
                    ? (int) $toDaysVal
                    : 999;

                $row = [
                    'course_id'  => $courseId,
                    'plan'       => $plan,
                    'from_days'  => (int) $slab['from_days'],
                    'to_days'    => $toDays,
                    'amount'     => (float) $slab['amount'],
                    'created_at' => now(),
                    'updated_at' => now(),
                ];
                if ($hasIsActive) {
                    $row['is_active'] = 1;
                }
                DB::table('course_late_fee_rules')->insert($row);
            }
        });

        return redirect()
            ->route('admin.courses.late-fee-rules.index')
            ->with('success', 'Late fee rules saved successfully.');
    }

    private function loadRulesGroupedByCourseAndPlan(): array
    {
        if (!Schema::hasTable('course_late_fee_rules')) {
            return [];
        }

        $rules = DB::table('course_late_fee_rules')
            ->orderBy('course_id')
            ->orderBy('plan')
            ->orderBy('from_days')
            ->get();

        $grouped = [];
        $courseIds = $rules->pluck('course_id')->unique();
        $courses = Course::whereIn('id', $courseIds)->get()->keyBy('id');

        foreach ($rules as $rule) {
            $courseId = $rule->course_id;
            $plan = $rule->plan;
            if (!isset($grouped[$courseId])) {
                $grouped[$courseId] = [
                    'course' => $courses->get($courseId),
                    'plans'  => [],
                ];
            }
            if (!isset($grouped[$courseId]['plans'][$plan])) {
                $grouped[$courseId]['plans'][$plan] = [];
            }
            $grouped[$courseId]['plans'][$plan][] = $rule;
        }

        return $grouped;
    }

}
