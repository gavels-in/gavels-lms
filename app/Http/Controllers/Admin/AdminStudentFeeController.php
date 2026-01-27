<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Course;
use App\Models\Enrollment;
use App\Models\Fee;
use App\Models\Installment;
use App\Models\StudentFee;
use App\Models\User;
use Illuminate\Http\Request;

class AdminStudentFeeController extends Controller
{
    /**
     * List all student fees
     */
    public function index()
    {
        $studentFees = StudentFee::with(['enrollment.user', 'enrollment.course', 'installments'])
            ->latest()
            ->get();

        return view('admin.student-fees.index', compact('studentFees'));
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
     * Store student fee - copy total_fee from course fee and create installments
     */
    public function store(Request $request)
    {
        $validated = $request->validate([
            'student_id' => ['required', 'exists:users,id'],
            'course_id' => ['required', 'exists:courses,id'],
            'installments' => ['required', 'array', 'min:1'],
            'installments.*.amount' => ['required', 'numeric', 'min:0.01'],
            'installments.*.due_date' => ['required', 'date'],
        ]);

        $student = User::findOrFail($validated['student_id']);
        if ($student->role !== 'student') {
            return back()->with('error', 'Invalid student.')->withInput();
        }

        $enrollment = Enrollment::firstOrCreate(
            [
                'user_id' => $validated['student_id'],
                'course_id' => $validated['course_id'],
            ],
            [
                'status' => 'enrolled',
            ]
        );

        $courseFee = Course::findOrFail($validated['course_id'])->fee;
        if (!$courseFee) {
            return back()->with('error', 'Course fee template not found.')->withInput();
        }

        if (isset($courseFee->status) && strtolower($courseFee->status) !== 'approved') {
            return back()->with('error', 'Course fee is not approved yet.')->withInput();
        }

        $existingStudentFee = StudentFee::where('enrollment_id', $enrollment->id)->with('installments')->first();
        if ($existingStudentFee) {
            if ($existingStudentFee->installments->isNotEmpty()) {
                return back()->with('error', 'Student fee already exists with installments for this enrollment.')->withInput();
            }
            $studentFee = $existingStudentFee;
        } else {
            $studentFee = StudentFee::create([
                'enrollment_id' => $enrollment->id,
                'total_fee' => $courseFee->total_amount,
                'status' => 'pending',
            ]);
        }

        $totalInstallments = collect($validated['installments'])->sum('amount');

        if (abs($totalInstallments - $studentFee->total_fee) > 0.01) {
            return back()->with('error', 'Sum of installments (' . number_format($totalInstallments, 2) . ') must equal total fee (' . number_format($studentFee->total_fee, 2) . ').')->withInput();
        }

        foreach ($validated['installments'] as $index => $installmentData) {
            $studentFee->installments()->create([
                'installment_no' => $index + 1,
                'amount' => $installmentData['amount'],
                'due_date' => $installmentData['due_date'],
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
