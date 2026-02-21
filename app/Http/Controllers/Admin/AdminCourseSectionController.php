<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Course;
use App\Models\CourseSection;
use Illuminate\Http\Request;

class AdminCourseSectionController extends Controller
{
    public function index(Course $course)
    {
        $sections = CourseSection::where('course_id', $course->id)
            ->orderBy('sort_order')
            ->get();

        return view('admin.courses.sections.index', compact('course', 'sections'));
    }

    public function create(Course $course)
    {
        return view('admin.courses.sections.create', compact('course'));
    }

    public function store(Request $request, Course $course)
    {
        $validated = $request->validate([
            'title' => ['required', 'string', 'max:255'],
            'sort_order' => ['required', 'integer'],
            'status' => ['required', 'in:active,inactive'],
        ]);

        CourseSection::create([
            'course_id' => $course->id,
            'title' => $validated['title'],
            'sort_order' => (int) $validated['sort_order'],
            'status' => $validated['status'],
        ]);

        return redirect()
            ->route('admin.courses.sections.index', $course)
            ->with('success', 'Section created successfully.');
    }

    public function edit(Course $course, CourseSection $courseSection)
    {
        if ((int) $courseSection->course_id !== (int) $course->id) {
            abort(404);
        }

        return view('admin.courses.sections.edit', ['course' => $course, 'section' => $courseSection]);
    }

    public function update(Request $request, Course $course, CourseSection $courseSection)
    {
        if ((int) $courseSection->course_id !== (int) $course->id) {
            abort(404);
        }

        $validated = $request->validate([
            'title' => ['required', 'string', 'max:255'],
            'sort_order' => ['required', 'integer'],
            'status' => ['required', 'in:active,inactive'],
        ]);

        $courseSection->update([
            'title' => $validated['title'],
            'sort_order' => (int) $validated['sort_order'],
            'status' => $validated['status'],
        ]);

        return redirect()
            ->route('admin.courses.sections.index', $course)
            ->with('success', 'Section updated successfully.');
    }

    public function destroy(Course $course, CourseSection $courseSection)
    {
        if ((int) $courseSection->course_id !== (int) $course->id) {
            abort(404);
        }

        $courseSection->delete();

        return redirect()
            ->route('admin.courses.sections.index', $course)
            ->with('success', 'Section deleted successfully.');
    }
}
