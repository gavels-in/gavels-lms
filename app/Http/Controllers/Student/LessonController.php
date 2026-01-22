<?php

namespace App\Http\Controllers\Student;

use App\Http\Controllers\Controller;
use App\Models\Course;
use App\Models\Enrollment;
use App\Models\Lesson;
use Illuminate\Support\Facades\Auth;

class LessonController extends Controller
{
    public function index(Course $course)
    {
        if ($course->status !== 'active') {
            abort(404);
        }

        $lessons = $course->lessons()->orderBy('order')->get();
        $enrollment = Enrollment::where('user_id', Auth::id())
            ->where('course_id', $course->id)
            ->where('status', 'enrolled')
            ->first();

        return view('student.lessons.index', compact('course', 'lessons', 'enrollment'));
    }

    public function show(Lesson $lesson)
    {
        $lesson->load('course');

        if ($lesson->course->status !== 'active') {
            abort(404);
        }

        $enrollment = Enrollment::where('user_id', Auth::id())
            ->where('course_id', $lesson->course_id)
            ->where('status', 'enrolled')
            ->first();

        $hasAccess = $lesson->is_free || ($enrollment && $enrollment->status === 'enrolled');

        if (!$hasAccess) {
            return view('student.lessons.locked', compact('lesson'));
        }

        return view('student.lessons.show', compact('lesson'));
    }
}
