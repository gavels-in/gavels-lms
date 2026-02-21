<?php

namespace App\Http\Controllers\Student;

use App\Http\Controllers\Controller;
use App\Models\Course;
use App\Models\CourseSection;
use App\Services\StudentVisibilityService;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;

class CourseSectionPdfController extends Controller
{
    public function view(Course $course, CourseSection $courseSection)
    {
        $this->assertAccess($course, $courseSection);

        $path = Storage::disk('local')->path($courseSection->pdf_path);

        return response()->file($path, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => 'inline; filename="' . ($courseSection->pdf_name ?: 'section.pdf') . '"',
        ]);
    }

    public function download(Course $course, CourseSection $courseSection)
    {
        $this->assertAccess($course, $courseSection);

        return Storage::disk('local')->download(
            $courseSection->pdf_path,
            $courseSection->pdf_name ?: 'section.pdf',
            ['Content-Type' => 'application/pdf']
        );
    }

    private function assertAccess(Course $course, CourseSection $courseSection): void
    {
        if ((int) $courseSection->course_id !== (int) $course->id) {
            abort(404);
        }

        if (!$courseSection->pdf_path || !Storage::disk('local')->exists($courseSection->pdf_path)) {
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

        if (($courseSection->status ?? 'active') !== 'active') {
            abort(404);
        }
    }
}
