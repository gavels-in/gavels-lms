<?php

namespace App\Http\Controllers\Student;

use App\Http\Controllers\Controller;
use App\Models\Course;
use App\Services\StudentVisibilityService;

class CourseController extends Controller
{
    public function index()
    {
        $userId = (int) auth()->id();
        $visibility = app(StudentVisibilityService::class);

        $eligibleEnrollments = $visibility->eligibleEnrollmentsForUser($userId);
        $courseIds = $eligibleEnrollments->pluck('course_id')->map(fn ($v) => (int) $v)->unique()->values()->toArray();

        $courses = empty($courseIds)
            ? Course::query()
                ->where('status', 'active')
                ->with('admin')
                ->latest()
                ->get()
            : Course::whereIn('id', $courseIds)
                ->where('status', 'active')
                ->with('admin')
                ->latest()
                ->get();
        
        return view('student.courses.index', compact('courses'));
    }

    public function show(Course $course)
    {
        if ($course->status !== 'active') {
            abort(404);
        }

        $visibility = app(StudentVisibilityService::class);
        if (!$visibility->isCourseEligibleForUser((int) auth()->id(), (int) $course->id)) {
            abort(404);
        }

        $course->load('admin');
        return view('student.courses.show', compact('course'));
    }
}
