<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Course;
use App\Models\CourseLesson;
use App\Models\CourseSection;
use Illuminate\Support\Facades\Storage;

class CourseLessonPdfController extends Controller
{
    public function view(Course $course, CourseSection $courseSection, CourseLesson $courseLesson)
    {
        $this->assertCourseLesson($course, $courseSection, $courseLesson);

        $path = Storage::disk('local')->path($courseLesson->content_url);

        return response()->file($path, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => 'inline; filename="lesson.pdf"',
        ]);
    }

    public function download(Course $course, CourseSection $courseSection, CourseLesson $courseLesson)
    {
        $this->assertCourseLesson($course, $courseSection, $courseLesson);

        return Storage::disk('local')->download(
            $courseLesson->content_url,
            'lesson.pdf',
            ['Content-Type' => 'application/pdf']
        );
    }

    private function assertCourseLesson(Course $course, CourseSection $courseSection, CourseLesson $courseLesson): void
    {
        if ((int) $courseLesson->course_id !== (int) $course->id) {
            abort(404);
        }

        if ((int) $courseSection->course_id !== (int) $course->id || (int) $courseLesson->course_section_id !== (int) $courseSection->id) {
            abort(404);
        }

        if (($courseLesson->type ?? null) !== 'pdf') {
            abort(404);
        }

        if (!$courseLesson->content_url || !Storage::disk('local')->exists($courseLesson->content_url)) {
            abort(404);
        }
    }
}
