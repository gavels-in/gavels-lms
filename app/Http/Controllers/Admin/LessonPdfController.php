<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Course;
use App\Models\Lesson;
use Illuminate\Support\Facades\Storage;

class LessonPdfController extends Controller
{
    public function view(Course $course, Lesson $lesson)
    {
        $this->assertCourseLesson($course, $lesson);

        $path = Storage::disk('local')->path($lesson->content_url);

        return response()->file($path, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => 'inline; filename="lesson.pdf"',
        ]);
    }

    public function download(Course $course, Lesson $lesson)
    {
        $this->assertCourseLesson($course, $lesson);

        return Storage::disk('local')->download(
            $lesson->content_url,
            'lesson.pdf',
            ['Content-Type' => 'application/pdf']
        );
    }

    private function assertCourseLesson(Course $course, Lesson $lesson): void
    {
        if ((int) $lesson->course_id !== (int) $course->id) {
            abort(404);
        }

        if (($lesson->content_type ?? $lesson->type ?? null) !== 'pdf') {
            abort(404);
        }

        if (!$lesson->content_url || !Storage::disk('local')->exists($lesson->content_url)) {
            abort(404);
        }
    }
}
