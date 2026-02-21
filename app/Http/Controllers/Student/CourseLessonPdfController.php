<?php

namespace App\Http\Controllers\Student;

use App\Http\Controllers\Controller;
use App\Models\Course;
use App\Models\CourseLesson;
use App\Models\Enrollment;
use App\Services\StudentVisibilityService;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;

class CourseLessonPdfController extends Controller
{
    public function view(Course $course, CourseLesson $courseLesson)
    {
        $this->assertAccess($course, $courseLesson);

        $path = Storage::disk('local')->path($courseLesson->content_url);

        return response()->file($path, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => 'inline; filename="lesson.pdf"',
        ]);
    }

    public function download(Course $course, CourseLesson $courseLesson)
    {
        $this->assertAccess($course, $courseLesson);

        if (!(bool) $courseLesson->allow_download) {
            abort(403);
        }

        return Storage::disk('local')->download(
            $courseLesson->content_url,
            'lesson.pdf',
            ['Content-Type' => 'application/pdf']
        );
    }

    private function assertAccess(Course $course, CourseLesson $courseLesson): void
    {
        if ((int) $courseLesson->course_id !== (int) $course->id) {
            abort(404);
        }

        if (($courseLesson->type ?? null) !== 'pdf') {
            abort(404);
        }

        if (!$courseLesson->content_url || !Storage::disk('local')->exists($courseLesson->content_url)) {
            abort(404);
        }

        if ($course->status !== 'active') {
            abort(404);
        }

        $visibility = app(StudentVisibilityService::class);
        $isEligible = $visibility->isCourseEligibleForUser((int) Auth::id(), (int) $course->id);

        if (!$isEligible) {
            abort(403);
        }

        $enrollment = Enrollment::where('user_id', Auth::id())
            ->where('course_id', $course->id)
            ->where('status', 'enrolled')
            ->first();

        $hasAccess = (bool) $courseLesson->is_free || (bool) $enrollment;

        if (!$hasAccess) {
            abort(403);
        }
    }
}
