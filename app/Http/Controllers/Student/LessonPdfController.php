<?php

namespace App\Http\Controllers\Student;

use App\Http\Controllers\Controller;
use App\Models\Course;
use App\Models\Enrollment;
use App\Models\Lesson;
use App\Services\StudentVisibilityService;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;

class LessonPdfController extends Controller
{
    public function view(Course $course, Lesson $lesson)
    {
        $this->assertAccess($course, $lesson);

        $path = Storage::disk('local')->path($lesson->content_url);

        return response()->file($path, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => 'inline; filename="lesson.pdf"',
        ]);
    }

    public function download(Course $course, Lesson $lesson)
    {
        $this->assertAccess($course, $lesson);

        if (!$lesson->allow_download) {
            abort(403);
        }

        return Storage::disk('local')->download(
            $lesson->content_url,
            'lesson.pdf',
            ['Content-Type' => 'application/pdf']
        );
    }

    private function assertAccess(Course $course, Lesson $lesson): void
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

        if ($course->status !== 'active') {
            abort(404);
        }

        // Use centralized eligibility logic (fee status, enrollment active, etc.)
        $visibility = app(StudentVisibilityService::class);
        $isEligible = $visibility->isCourseEligibleForUser((int) Auth::id(), (int) $course->id);

        if (!$isEligible) {
            abort(403);
        }

        // Also require enrollment row to exist for this course
        $enrollment = Enrollment::where('user_id', Auth::id())
            ->where('course_id', $course->id)
            ->where('status', 'enrolled')
            ->first();

        $hasAccess = (bool) $lesson->is_free || (bool) $enrollment;

        if (!$hasAccess) {
            abort(403);
        }
    }
}
