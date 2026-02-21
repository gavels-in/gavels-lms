<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AdditionalFee;
use App\Models\Course;
use App\Models\Enrollment;
use App\Models\StudentFee;
use App\Models\StudentInstallment;
use App\Models\User;
use App\Services\CourseAssignmentService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class AdminStudentFeeController extends Controller
{
    private function computeStatusForFee(StudentFee $studentFee, float $paidTotal, int $installmentCount): string
    {
        $totalFee = (float) ($studentFee->total_fee ?? 0)
            + (float) AdditionalFee::query()->where('student_fee_id', (int) $studentFee->id)->sum('amount');

        if ($installmentCount <= 0 && $paidTotal <= 0.00001) {
            return 'pending';
        }
        if ($totalFee <= 0.00001 && $paidTotal <= 0.00001) {
            return 'pending';
        }
        if ($totalFee > 0.00001 && $paidTotal >= $totalFee - 0.01) {
            return 'completed';
        }
        if ($paidTotal > 0.00001) {
            return 'active';
        }

        return 'pending';
    }

    /**
     * List all student fees (one row per enrollment; a student can have multiple courses).
     * Fetches ALL student_fees via Eloquent relationships — no single-record assumption.
     */
    public function index()
    {
        $studentFees = StudentFee::with(['enrollment.user', 'enrollment.course', 'installments', 'additionalFees'])
            ->orderBy('enrollment_id')
            ->orderBy('id')
            ->get();

        return view('admin.student-fees.index', compact('studentFees'));
    }

    public function create()
    {
        $studentsQuery = User::query()->orderBy('name');
        if (auth()->check() && auth()->user()->isAdmin()) {
            $studentsQuery->where('role', 'student')->where('admin_id', (int) auth()->id());
        }
        $students = $studentsQuery->get();

        $courses = Course::orderBy('title')->get();
        return view('admin.student-fees.create', compact('students', 'courses'));
    }

    /**
     * Show form to create student fee for a specific student
     */
    public function createForStudent(User $student)
    {
        // Verify student role
        if ($student->role !== 'student') {
            abort(404);
        }

        $courses = Course::with('fee')->orderBy('title')->get();

        return view('admin.student-fees.create-for-student', compact('student', 'courses'));
    }

    /**
     * Show student fee details with installments
     */
    public function show(StudentFee $studentFee)
    {
        $studentFee->load(['enrollment.user', 'enrollment.course', 'installments', 'additionalFees']);

        return view('admin.student-fees.show', compact('studentFee'));
    }

    /**
     * Store student fee and create installments.
     * Uses CourseAssignmentService: blocks when status in (pending, approved); allows when no record or status=completed.
     */
    public function store(Request $request, CourseAssignmentService $assignmentService)
    {
        $validated = $request->validate([
            'student_id' => ['required', 'exists:users,id'],
            'course_id' => ['required', 'exists:courses,id'],
            'installments' => ['required', 'array', 'min:1'],
            'installments.*.amount' => ['required', 'numeric', 'min:0.01'],
            'installments.*.due_date' => ['required', 'date'],
        ], [
            'installments.*.amount.required' => 'Each installment amount is required.',
            'installments.*.due_date.required' => 'Each installment due date is required.',
        ]);

        if (!User::where('id', $validated['student_id'])->exists()) {
            return back()->withErrors(['student_id' => 'Selected student does not exist.'])->withInput();
        }

        $student = User::findOrFail($validated['student_id']);
        if ($student->role !== 'student') {
            return back()->with('error', 'Invalid student.')->withInput();
        }

        $course = Course::findOrFail($validated['course_id']);
        $check = $assignmentService->canAssignCourse($student, $course);
        if (!$check['allowed']) {
            return back()->with('error', $check['message'] ?? 'Course already active.')->withInput();
        }

        $courseFee = $course->fee;

        $enrollment = $assignmentService->ensureEnrollment($student, $course);
        $baseTotalFee = $courseFee
            ? (float) ($courseFee->total_fee ?? 0)
            : (float) ($course->price ?? 0);

        $totalInstallments = (float) collect($validated['installments'])->sum(function ($row) {
            return (float) ($row['amount'] ?? 0);
        });
        if (abs($totalInstallments - $baseTotalFee) > 0.01) {
            return back()->with('error', 'Sum of installments (' . number_format($totalInstallments, 2) . ') must equal base course total (' . number_format($baseTotalFee, 2) . ').')->withInput();
        }

        DB::transaction(function () use ($assignmentService, $enrollment, $baseTotalFee, $validated) {
            $studentFee = $assignmentService->createStudentFee(
                $enrollment,
                $baseTotalFee,
                CourseAssignmentService::STATUS_PENDING
            );

            foreach ($validated['installments'] as $index => $row) {
                $baseAmount = max(0, (float) ($row['amount'] ?? 0));
                $finalAmount = $baseAmount;

                $studentFee->installments()->create([
                    'installment_no' => $index + 1,
                    'amount' => $finalAmount,
                    'base_amount' => $baseAmount,
                    'due_date' => $row['due_date'],
                    'status' => 'pending',
                ]);
            }
        });

        return redirect()->route('admin.student-fees.index')
            ->with('success', 'Student fee assigned successfully.');
    }

    /**
     * Split student fee into installments (alternative method)
     */
    public function splitIntoInstallments(Request $request, StudentFee $studentFee)
    {
        $studentFee->loadMissing('enrollment.user');
        $studentId = $studentFee->enrollment?->user_id;
        if (!$studentId || !User::where('id', $studentId)->exists()) {
            return back()->withErrors(['student_id' => 'Student record is missing.']);
        }
        // SAFETY: If any installment is already paid, block — do not recreate or modify
        if ($studentFee->installments()->where('status', 'paid')->exists()) {
            return back()->with('error', 'Installments already paid. Course or fee cannot be reassigned.');
        }

        $validated = $request->validate([
            'installment_count' => ['required', 'integer', 'min:1', 'max:12'],
            'first_due_date' => ['required', 'date'],
            'interval_days' => ['required', 'integer', 'min:1'],
        ]);

        $baseTotalFee = max(0, (float) ($studentFee->total_fee ?? 0));

        // Calculate installment amount using base fee only.
        $installmentAmount = $validated['installment_count'] > 0
            ? $baseTotalFee / (int) $validated['installment_count']
            : 0;

        // Create installments
        $dueDate = \Carbon\Carbon::parse($validated['first_due_date']);
        for ($i = 1; $i <= $validated['installment_count']; $i++) {
            $baseAmount = max(0, (float) $installmentAmount);
            $finalAmount = $baseAmount;

            $studentFee->installments()->create([
                'installment_no' => $i,
                'amount' => $finalAmount,
                'base_amount' => $baseAmount,
                'due_date' => $dueDate->copy(),
                'status' => 'pending',
            ]);

            $dueDate->addDays($validated['interval_days']);
        }

        // Update student fee status to active
        $studentFee->update(['status' => 'active']);

        return back()->with('success', 'Student fee split into installments successfully.');
    }

    /**
     * One-time maintenance: recompute ALL student fee statuses from paid installments.
     * Safe: updates only StudentFee.status.
     */
    public function recomputeAllStatuses()
    {
        $updated = 0;
        $total = 0;

        StudentFee::query()
            ->select(['id', 'total_fee', 'status'])
            ->orderBy('id')
            ->chunkById(200, function ($fees) use (&$updated, &$total) {
                foreach ($fees as $fee) {
                    $total++;

                    $paidTotal = (float) StudentInstallment::where('student_fee_id', (int) $fee->id)
                        ->where('status', 'paid')
                        ->get()
                        ->sum(function ($i) {
                            return (float) ($i->paid_amount ?? $i->amount ?? 0);
                        });

                    $installmentCount = (int) StudentInstallment::where('student_fee_id', (int) $fee->id)->count();
                    $newStatus = $this->computeStatusForFee($fee, $paidTotal, $installmentCount);

                    if (($fee->status ?? null) !== $newStatus) {
                        StudentFee::where('id', (int) $fee->id)->update(['status' => $newStatus]);
                        $updated++;
                    }
                }
            });

        return back()->with('success', "Recomputed fee statuses. Updated {$updated} of {$total} record(s)." );
    }
}
