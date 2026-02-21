<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Course;
use App\Models\CourseLesson;
use App\Models\CourseSection;
use Illuminate\Http\Request;

class CourseLessonController extends Controller
{
    public function index(Course $course, CourseSection $courseSection)
    {
        if ((int) $courseSection->course_id !== (int) $course->id) {
            abort(404);
        }

        $lessons = CourseLesson::where('section_id', $courseSection->id)->orderBy('position')->get();

        return view('admin.course-lessons.index', ['course' => $course, 'section' => $courseSection, 'lessons' => $lessons]);
    }

    public function create(Course $course, CourseSection $courseSection)
    {
        if ((int) $courseSection->course_id !== (int) $course->id) {
            abort(404);
        }

        return view('admin.course-lessons.create', ['course' => $course, 'section' => $courseSection]);
    }

    public function store(Request $request, Course $course, CourseSection $courseSection)
    {
        if ((int) $courseSection->course_id !== (int) $course->id) {
            abort(404);
        }

        $validated = $request->validate([
            'title' => ['required', 'string', 'max:255'],
            'youtube_url' => ['required', 'string', 'max:2048'],
            'publish_at' => ['nullable', 'date'],
            'status' => ['required', 'in:draft,active'],
            'position' => ['required', 'integer'],
        ]);

        CourseLesson::create([
            'section_id' => $courseSection->id,
            'title' => $validated['title'],
            'youtube_url' => $validated['youtube_url'],
            'publish_at' => $validated['publish_at'] ?? null,
            'status' => $validated['status'],
            'position' => (int) $validated['position'],
        ]);

        return redirect()->route('admin.courses.sections.lessons.index', [$course, $courseSection])
            ->with('success', 'Lesson created successfully.');
    }

    public function edit(Course $course, CourseSection $courseSection, CourseLesson $courseLesson)
    {
        if ((int) $courseSection->course_id !== (int) $course->id || (int) $courseLesson->section_id !== (int) $courseSection->id) {
            abort(404);
        }

        return view('admin.course-lessons.edit', ['course' => $course, 'section' => $courseSection, 'lesson' => $courseLesson]);
    }

    public function update(Request $request, Course $course, CourseSection $courseSection, CourseLesson $courseLesson)
    {
        if ((int) $courseSection->course_id !== (int) $course->id || (int) $courseLesson->section_id !== (int) $courseSection->id) {
            abort(404);
        }

        $validated = $request->validate([
            'title' => ['required', 'string', 'max:255'],
            'youtube_url' => ['required', 'string', 'max:2048'],
            'publish_at' => ['nullable', 'date'],
            'status' => ['required', 'in:draft,active'],
            'position' => ['required', 'integer'],
        ]);

        $courseLesson->update([
            'title' => $validated['title'],
            'youtube_url' => $validated['youtube_url'],
            'publish_at' => $validated['publish_at'] ?? null,
            'status' => $validated['status'],
            'position' => (int) $validated['position'],
        ]);

        return redirect()->route('admin.courses.sections.lessons.index', [$course, $courseSection])
            ->with('success', 'Lesson updated successfully.');
    }

    public function destroy(Course $course, CourseSection $courseSection, CourseLesson $courseLesson)
    {
        if ((int) $courseSection->course_id !== (int) $course->id || (int) $courseLesson->section_id !== (int) $courseSection->id) {
            abort(404);
        }

        $courseLesson->delete();

        return redirect()->route('admin.courses.sections.lessons.index', [$course, $courseSection])
            ->with('success', 'Lesson deleted successfully.');
    }
}
