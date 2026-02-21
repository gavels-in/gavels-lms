<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Course;
use App\Models\Enrollment;
use App\Models\User;
use App\Services\CourseAssignmentService;
use Illuminate\Http\Request;

class StudentFeeController extends Controller
{
    /**
     * Show student's enrolled courses with fee assignment status.
     */
    public function index(User $student)
    {
        if ($student->role !== 'student') {
            abort(404);
        }

        if (auth()->check() && auth()->user()->isAdmin() && (int) ($student->admin_id ?? 0) !== (int) auth()->id()) {
            abort(403);
        }

        $enrollments = Enrollment::where('user_id', $student->id)
            ->where('status', 'enrolled')
            ->with(['course.fee', 'studentFee.installments', 'studentFee.additionalFees'])
            ->get();

        return view('admin.students.fees.index', compact('student', 'enrollments'));
    }

    /**
     * Assign fee to student for a course.
     */
    public function assign(Request $request, User $student, Course $course, CourseAssignmentService $assignmentService)
    {
        if ($student->role !== 'student') {
            abort(404);
        }

        if (auth()->check() && auth()->user()->isAdmin() && (int) ($student->admin_id ?? 0) !== (int) auth()->id()) {
            abort(403);
        }

        $check = $assignmentService->canAssignCourse($student, $course);
        if (!$check['allowed']) {
            return back()->with('error', $check['message'] ?? 'Course already active.');
        }

        $course->load('fee');
        $courseFee = $course->fee;

        $enrollment = $assignmentService->ensureEnrollment($student, $course);
        $totalFee = $courseFee
            ? (float) ($courseFee->total_fee ?? 0)
            : (float) ($course->price ?? 0);
        $assignmentService->createStudentFee($enrollment, $totalFee, CourseAssignmentService::STATUS_PENDING);

        return back()->with('success', 'Fee assigned successfully.');
    }
}
