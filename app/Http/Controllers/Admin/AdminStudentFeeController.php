<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Course;
use App\Models\Enrollment;
use App\Models\StudentFee;
use App\Models\User;
use App\Services\CourseAssignmentService;
use Illuminate\Http\Request;

class AdminStudentFeeController extends Controller
{
    /**
     * List all student fees (one row per enrollment; a student can have multiple courses).
     * Fetches ALL student_fees via Eloquent relationships — no single-record assumption.
     */
    public function index()
    {
        $studentFees = StudentFee::with(['enrollment.user', 'enrollment.course', 'installments'])
            ->orderBy('enrollment_id')
            ->orderBy('id')
            ->get();

        return view('admin.student-fees.index', compact('studentFees'));
    }

    public function create()
    {
        $students = User::orderBy('name')->get();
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
        $studentFee->load(['enrollment.user', 'enrollment.course', 'installments']);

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
        if (!$courseFee) {
            return back()->with('error', 'Course fee template not found.')->withInput();
        }
        if (isset($courseFee->status) && strtolower((string) $courseFee->status) !== 'approved') {
            return back()->with('error', 'Course fee is not approved yet.')->withInput();
        }

        $enrollment = $assignmentService->ensureEnrollment($student, $course);
        $totalFee = (float) ($courseFee->total_fee ?? 0);
        $studentFee = $assignmentService->createStudentFee($enrollment, $totalFee, CourseAssignmentService::STATUS_PENDING);

        $totalInstallments = collect($validated['installments'])->sum('amount');
        if (abs($totalInstallments - $studentFee->total_fee) > 0.01) {
            return back()->with('error', 'Sum of installments (' . number_format($totalInstallments, 2) . ') must equal total fee (' . number_format($studentFee->total_fee, 2) . ').')->withInput();
        }

        foreach ($validated['installments'] as $index => $row) {
            $studentFee->installments()->create([
                'installment_no' => $index + 1,
                'amount' => (float) $row['amount'],
                'due_date' => $row['due_date'],
                'status' => 'pending',
            ]);
        }

        return redirect()->route('admin.student-fees.index')
            ->with('success', 'Student fee assigned successfully.');
    }

    /**
     * Split student fee into installments (alternative method)
     */
    public function splitIntoInstallments(Request $request, StudentFee $studentFee)
    {
        $studentFee->loadMissing('enrollment');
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

        // Calculate installment amount
        $installmentAmount = $studentFee->total_fee / $validated['installment_count'];

        // Create installments
        $dueDate = \Carbon\Carbon::parse($validated['first_due_date']);
        for ($i = 1; $i <= $validated['installment_count']; $i++) {
            $studentFee->installments()->create([
                'installment_no' => $i,
                'amount' => $installmentAmount,
                'due_date' => $dueDate->copy(),
                'status' => 'pending',
            ]);

            $dueDate->addDays($validated['interval_days']);
        }

        // Update student fee status to active
        $studentFee->update(['status' => 'active']);

        return back()->with('success', 'Student fee split into installments successfully.');
    }
}
