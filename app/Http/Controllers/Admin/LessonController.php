<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Course;
use App\Models\Lesson;
use Illuminate\Http\Request;

class LessonController extends Controller
{
    public function index(Course $course)
    {
        $lessons = $course->lessons()->orderBy('order')->get();
        return view('admin.lessons.index', compact('course', 'lessons'));
    }

    public function create(Course $course)
    {
        return view('admin.lessons.create', compact('course'));
    }

    public function store(Request $request, Course $course)
    {
        $validated = $request->validate([
            'title' => ['required', 'string', 'max:255'],
            'type' => ['required', 'in:video,pdf'],
            'content_url' => ['required', 'string'],
            'order' => ['required', 'integer', 'min:0'],
            'is_free' => ['boolean'],
        ]);

        $course->lessons()->create([
            'title' => $validated['title'],
            'type' => $validated['type'],
            'content_url' => $validated['content_url'],
            'order' => $validated['order'],
            'is_free' => $request->has('is_free'),
        ]);

        return redirect()->route('admin.courses.lessons.index', $course)
            ->with('success', 'Lesson created successfully.');
    }

    public function show(Lesson $lesson)
    {
        $lesson->load('course');
        return view('admin.lessons.show', compact('lesson'));
    }

    public function edit(Course $course, Lesson $lesson)
    {
        return view('admin.lessons.edit', compact('course', 'lesson'));
    }

    public function update(Request $request, Course $course, Lesson $lesson)
    {
        $validated = $request->validate([
            'title' => ['required', 'string', 'max:255'],
            'type' => ['required', 'in:video,pdf'],
            'content_url' => ['required', 'string'],
            'order' => ['required', 'integer', 'min:0'],
            'is_free' => ['boolean'],
        ]);

        $lesson->update([
            'title' => $validated['title'],
            'type' => $validated['type'],
            'content_url' => $validated['content_url'],
            'order' => $validated['order'],
            'is_free' => $request->has('is_free'),
        ]);

        return redirect()->route('admin.courses.lessons.index', $course)
            ->with('success', 'Lesson updated successfully.');
    }

    public function destroy(Course $course, Lesson $lesson)
    {
        $lesson->delete();
        return redirect()->route('admin.courses.lessons.index', $course)
            ->with('success', 'Lesson deleted successfully.');
    }
}
