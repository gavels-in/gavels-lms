<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Course;
use App\Models\Enrollment;
use App\Models\StudentFee;
use App\Models\User;
use App\Services\CourseAssignmentService;
use Illuminate\Http\Request;

class StudentFeeController extends Controller
{
    /**
     * Show student's enrolled courses with fee assignment status.
     * Load existing student_fees + installments per enrollment.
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

        return view('admin.students.fees.index', compact('student', 'enrollments'));
    }

    /**
     * Assign fee to student for a course.
     * Rules: no record → allow + create; status=completed → allow + create NEW;
     * status in (pending, approved) → block, "Course already active".
     * Route: POST /admin/students/{student}/fees/assign/{course}
     */
    public function assign(Request $request, User $student, Course $course, CourseAssignmentService $assignmentService)
    {
        if ($student->role !== 'student') {
            abort(404);
        }

        $check = $assignmentService->canAssignCourse($student, $course);
        if (!$check['allowed']) {
            return back()->with('error', $check['message'] ?? 'Course already active.');
        }

        $course->load('fee');
        $courseFee = $course->fee;
        if (!$courseFee) {
            return back()->with('error', 'Course fee not found.');
        }
        if (isset($courseFee->status) && strtolower((string) $courseFee->status) !== 'approved') {
            return back()->with('error', 'Course fee is not approved yet.');
        }

        $enrollment = $assignmentService->ensureEnrollment($student, $course);
        $totalAmount = (float) ($courseFee->total_amount ?? 0);
        $assignmentService->createStudentFee($enrollment, $totalAmount, CourseAssignmentService::STATUS_PENDING);

        return back()->with('success', 'Fee assigned successfully.');
    }
}
