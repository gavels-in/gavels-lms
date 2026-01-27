<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Course;
use App\Models\Enrollment;
use App\Models\Fee;
use App\Models\StudentFee;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

class StudentManagementController extends Controller
{
    /* ===============================
     * STUDENT LIST
     * =============================== */
    public function index()
    {
        $students = User::where('role', 'student')->latest()->get();

        if (auth()->user()->role === 'super_admin') {
            return view('super-admin.students.index', compact('students'));
        }

        return view('admin.students.index', compact('students'));
    }

    /* ===============================
     * CREATE STUDENT
     * =============================== */
    public function create()
    {
        if (auth()->user()->role === 'super_admin') {
            abort(403);
        }

        return view('admin.students.create');
    }

    public function store(Request $request)
    {
        if (auth()->user()->role === 'super_admin') {
            abort(403);
        }

        $validated = $request->validate([
            'name'     => 'required|string|max:255',
            'email'    => 'required|email|unique:users',
            'password' => 'required|string|min:8|confirmed',
        ]);

        User::create([
            'name'     => $validated['name'],
            'email'    => $validated['email'],
            'password' => Hash::make($validated['password']),
            'role'     => 'student',
        ]);

        return redirect()->route('admin.students.index')
            ->with('success', 'Student created successfully');
    }

    /* ===============================
     * EDIT / UPDATE
     * =============================== */
    public function edit(User $student)
    {
        if ($student->role !== 'student') {
            abort(403);
        }

        return view('admin.students.edit', compact('student'));
    }

    public function update(Request $request, User $student)
    {
        if ($student->role !== 'student') {
            abort(403);
        }

        $validated = $request->validate([
            'name'     => 'required|string|max:255',
            'email'    => 'required|email|unique:users,email,' . $student->id,
            'password' => 'nullable|string|min:8|confirmed',
        ]);

        $data = [
            'name'  => $validated['name'],
            'email' => $validated['email'],
        ];

        if (!empty($validated['password'])) {
            $data['password'] = Hash::make($validated['password']);
        }

        $student->update($data);

        return redirect()->route('admin.students.index')
            ->with('success', 'Student updated successfully');
    }

    /* ===============================
     * SHOW STUDENT
     * =============================== */
    public function show(User $student)
    {
        if ($student->role !== 'student') {
            abort(404);
        }

        $student->load('enrollments.course', 'enrollments.studentFee');

        return view('admin.students.show', compact('student'));
    }

    /* ===============================
     * ASSIGN COURSE FORM
     * =============================== */
    public function assignCourse(User $student)
    {
        if ($student->role !== 'student') {
            abort(404);
        }

        $courses = Course::all();

        return view('admin.students.assign-course', compact('student', 'courses'));
    }

    /* ===============================
     * STORE COURSE ASSIGNMENT
     * Enrollment is decoupled from fee: existing enrollment must NOT block.
     * student_fees is the single source of truth; auto-create when missing.
     * =============================== */
    public function storeCourseAssignment(Request $request, User $student)
    {
        if ($student->role !== 'student') {
            abort(404);
        }

        $validated = $request->validate([
            'course_id' => 'required|exists:courses,id',
        ]);

        $course = Course::findOrFail($validated['course_id']);

        // Enrollment firstOrCreate: reuse if exists, never block on "already enrolled"
        $enrollment = Enrollment::firstOrCreate(
            [
                'user_id'   => $student->id,
                'course_id' => $course->id,
            ],
            ['status' => 'enrolled']
        );

        // student_fees must exist for fee amount/status and Manage Installments.
        // Idempotent: create only if missing, using approved course fee.
        $courseFee = Fee::where('course_id', $course->id)->first();
        if ($courseFee && (isset($courseFee->status) && strtolower($courseFee->status) === 'approved')) {
            StudentFee::firstOrCreate(
                ['enrollment_id' => $enrollment->id],
                [
                    'total_fee' => (float) $courseFee->total_amount,
                    'status'    => 'pending',
                ]
            );
        }

        // If enrollment already existed, send to fees page instead of showing error
        if (!$enrollment->wasRecentlyCreated) {
            return redirect()->route('admin.students.fees.index', $student)
                ->with('success', 'Already enrolled. Proceed to Fee / Manage Installments below.');
        }

        return redirect()->route('admin.students.show', $student)
            ->with('success', 'Course assigned successfully');
    }

    /* ===============================
     * DELETE STUDENT
     * =============================== */
    public function destroy(User $student)
    {
        if ($student->role !== 'student') {
            abort(403);
        }

        $student->delete();

        return redirect()->route('admin.students.index')
            ->with('success', 'Student deleted successfully');
    }
}
