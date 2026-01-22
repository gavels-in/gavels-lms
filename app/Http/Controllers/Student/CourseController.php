<?php

namespace App\Http\Controllers\Student;

use App\Http\Controllers\Controller;
use App\Models\Course;

class CourseController extends Controller
{
    public function index()
    {
        $courses = Course::where('status', 'active')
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

        $course->load('admin');
        return view('student.courses.show', compact('course'));
    }
}
