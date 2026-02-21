<?php

namespace App\Http\Controllers\Student;

use App\Http\Controllers\Controller;
use App\Models\Course;
use App\Models\CourseSection;
use App\Models\Enrollment;
use Illuminate\Support\Facades\Auth;

class CourseContentController extends Controller
{
    public function show(Course $course)
    {
        if ($course->status !== 'active') {
            abort(404);
        }

        $enrollment = Enrollment::where('user_id', Auth::id())
            ->where('course_id', $course->id)
            ->where('status', 'enrolled')
            ->first();

        if (!$enrollment) {
            abort(403);
        }

        $sections = CourseSection::where('course_id', $course->id)
            ->where('status', 'active')
            ->orderBy('sort_order')
            ->with(['lessons' => function ($q) {
                $q->visibleForStudent()->orderBy('sort_order');
            }])
            ->get();

        return view('student.courses.content', compact('course', 'sections'));
    }
}
