<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Course;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Validation\Rule;

/**
 * Admin UI for managing course-wise late fee rules (course_late_fee_rules table).
 * No late fee calculation here. No changes to LateFeeCalculatorService.
 */
class LateFeeRuleController extends Controller
{
    public function index()
    {
        $courses = Course::orderBy('title')->get(['id', 'title']);
        $rulesGrouped = $this->loadRulesGroupedByCourseAndPlan();

        return view('admin.late-fee-rules.index', [
            'courses'       => $courses,
            'rulesGrouped' => $rulesGrouped,
        ]);
    }

    public function create()
    {
        $courses = Course::orderBy('title')->get(['id', 'title']);

        return view('admin.late-fee-rules.create', [
            'courses' => $courses,
        ]);
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'course_id' => ['required', 'integer', 'exists:courses,id'],
            'plan'      => ['required', Rule::in(['A', 'B'])],
            'slab_1_amount' => ['required', 'numeric', 'min:0'],
            'slab_2_amount' => ['required', 'numeric', 'min:0'],
            'slab_3_amount' => ['required', 'numeric', 'min:0'],
        ]);

        $courseId = (int) $validated['course_id'];
        $plan = $validated['plan'];

        DB::transaction(function () use ($courseId, $plan, $validated) {
            DB::table('course_late_fee_rules')
                ->where('course_id', $courseId)
                ->where('plan', $plan)
                ->delete();

            $hasIsActive = Schema::hasColumn('course_late_fee_rules', 'is_active');

            $slabs = [
                ['from_days' => 1, 'to_days' => 3, 'amount' => (float) $validated['slab_1_amount']],
                ['from_days' => 4, 'to_days' => 7, 'amount' => (float) $validated['slab_2_amount']],
                ['from_days' => 8, 'to_days' => 999, 'amount' => (float) $validated['slab_3_amount']],
            ];

            foreach ($slabs as $slab) {
                $row = [
                    'course_id'  => $courseId,
                    'plan'       => $plan,
                    'from_days'  => $slab['from_days'],
                    'to_days'    => $slab['to_days'],
                    'amount'     => $slab['amount'],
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
            ->route('admin.late-fee-rules.index')
            ->with('success', 'Late fee rules saved successfully.');
    }

    public function edit(Request $request, int $id)
    {
        $courseId = $id;
        $plan = $request->query('plan');
        if (!in_array($plan, ['A', 'B'])) {
            return redirect()->route('admin.late-fee-rules.index')
                ->with('error', 'Invalid plan.');
        }

        $course = Course::find($courseId);
        if (!$course) {
            return redirect()->route('admin.late-fee-rules.index')
                ->with('error', 'Course not found.');
        }

        $rules = $this->loadRulesForCourseAndPlan($courseId, $plan);
        if ($rules->count() !== 3) {
            return redirect()->route('admin.late-fee-rules.index')
                ->with('error', 'Rules not found or incomplete.');
        }

        $courses = Course::orderBy('title')->get(['id', 'title']);

        return view('admin.late-fee-rules.edit', [
            'courses' => $courses,
            'course'  => $course,
            'plan'    => $plan,
            'rules'   => $rules,
        ]);
    }

    public function update(Request $request, int $id)
    {
        $courseId = $id;
        $validated = $request->validate([
            'plan'           => ['required', Rule::in(['A', 'B'])],
            'slab_1_amount'  => ['required', 'numeric', 'min:0'],
            'slab_2_amount'  => ['required', 'numeric', 'min:0'],
            'slab_3_amount'  => ['required', 'numeric', 'min:0'],
        ]);

        $plan = $validated['plan'];

        DB::transaction(function () use ($courseId, $plan, $validated) {
            DB::table('course_late_fee_rules')
                ->where('course_id', $courseId)
                ->where('plan', $plan)
                ->delete();

            $hasIsActive = Schema::hasColumn('course_late_fee_rules', 'is_active');

            $slabs = [
                ['from_days' => 1, 'to_days' => 3, 'amount' => (float) $validated['slab_1_amount']],
                ['from_days' => 4, 'to_days' => 7, 'amount' => (float) $validated['slab_2_amount']],
                ['from_days' => 8, 'to_days' => 999, 'amount' => (float) $validated['slab_3_amount']],
            ];

            foreach ($slabs as $slab) {
                $row = [
                    'course_id'  => $courseId,
                    'plan'       => $plan,
                    'from_days'  => $slab['from_days'],
                    'to_days'    => $slab['to_days'],
                    'amount'     => $slab['amount'],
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
            ->route('admin.late-fee-rules.index')
            ->with('success', 'Late fee rules updated successfully.');
    }

    public function destroy(Request $request, int $id)
    {
        $courseId = $id;
        $plan = $request->input('plan');
        if (!in_array($plan, ['A', 'B'])) {
            return redirect()->route('admin.late-fee-rules.index')
                ->with('error', 'Invalid plan.');
        }

        DB::table('course_late_fee_rules')
            ->where('course_id', $courseId)
            ->where('plan', $plan)
            ->delete();

        return redirect()
            ->route('admin.late-fee-rules.index')
            ->with('success', 'Late fee rules deleted.');
    }

    public function setPlan(Request $request)
    {
        $request->validate(['plan' => 'required|in:A,B']);
        return redirect()
            ->route('admin.late-fee-rules.index')
            ->with('info', 'Plan is determined per course from saved rules.');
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

    private function loadRulesForCourseAndPlan(int $courseId, string $plan): \Illuminate\Support\Collection
    {
        if (!Schema::hasTable('course_late_fee_rules')) {
            return collect();
        }

        return DB::table('course_late_fee_rules')
            ->where('course_id', $courseId)
            ->where('plan', $plan)
            ->orderBy('from_days')
            ->get();
    }
}
