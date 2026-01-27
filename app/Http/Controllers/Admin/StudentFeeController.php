<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Course;
use App\Models\Enrollment;
use App\Models\Fee;
use App\Models\Installment;
use App\Models\StudentFee;
use App\Models\StudentInstallment;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class StudentFeeController extends Controller
{
    /**
     * Show student's enrolled courses with fee assignment status.
     * Fee amount/status come from studentFee relation (single source of truth).
     * Auto-create student_fees when enrollment exists + approved course fee, so
     * "Manage Installments" works without 404. Idempotent: no duplicate per enrollment.
     * Route: GET /admin/students/{student}/fees
     */
    public function index(User $student)
    {
        if ($student->role !== 'student') {
            abort(404);
        }

        $enrollments = Enrollment::where('user_id', $student->id)
            ->where('status', 'enrolled')
            ->with(['course.fee', 'studentFee.installments'])
            ->get();

        // Enrollment decoupled from fee: ensure student_fees exists when approved course fee exists
        foreach ($enrollments as $enrollment) {
            $courseFee = $enrollment->course->fee ?? null;
            if (!$courseFee || (isset($courseFee->status) && strtolower($courseFee->status) !== 'approved')) {
                continue;
            }
            StudentFee::firstOrCreate(
                ['enrollment_id' => $enrollment->id],
                [
                    'total_fee' => (float) ($courseFee->total_amount ?? 0),
                    'status'    => 'pending',
                ]
            );
        }

        $enrollments = Enrollment::where('user_id', $student->id)
            ->where('status', 'enrolled')
            ->with(['course.fee', 'studentFee.installments'])
            ->get();

        return view('admin.students.fees.index', compact('student', 'enrollments'));
    }

    /**
     * Assign fee to student for a course. Idempotent: uses firstOrCreate so
     * enrollment is decoupled from fee; no duplicate student_fees per enrollment.
     * Route: POST /admin/students/{student}/fees/assign/{course}
     */
    public function assign(Request $request, User $student, Course $course)
    {
        if ($student->role !== 'student') {
            abort(404);
        }

        $enrollment = Enrollment::where('user_id', $student->id)
            ->where('course_id', $course->id)
            ->where('status', 'enrolled')
            ->firstOrFail();

        $course->load('fee');
        $courseFee = $course->fee;
        if (!$courseFee) {
            return back()->with('error', 'Course fee not found.');
        }

        if (isset($courseFee->status) && strtolower($courseFee->status) !== 'approved') {
            return back()->with('error', 'Course fee is not approved yet.');
        }

        // Idempotent: create student_fees only if not exists; reuse if exists.
        $studentFee = StudentFee::firstOrCreate(
            ['enrollment_id' => $enrollment->id],
            [
                'total_fee' => (float) $courseFee->total_amount,
                'status'    => 'pending',
            ]
        );

        $message = $studentFee->wasRecentlyCreated
            ? 'Fee assigned successfully.'
            : 'Student fee already assigned for this course.';

        return back()->with('success', $message);
    }
}
