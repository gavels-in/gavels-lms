<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Course;
use App\Models\CourseSection;
use Illuminate\Support\Facades\Storage;

class CourseSectionPdfController extends Controller
{
    public function view(Course $course, CourseSection $courseSection)
    {
        if ((int) $courseSection->course_id !== (int) $course->id) {
            abort(404);
        }

        if (!$courseSection->pdf_path || !Storage::disk('local')->exists($courseSection->pdf_path)) {
            abort(404);
        }

        $path = Storage::disk('local')->path($courseSection->pdf_path);

        return response()->file($path, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => 'inline; filename="' . ($courseSection->pdf_name ?: 'section.pdf') . '"',
        ]);
    }

    public function download(Course $course, CourseSection $courseSection)
    {
        if ((int) $courseSection->course_id !== (int) $course->id) {
            abort(404);
        }

        if (!$courseSection->pdf_path || !Storage::disk('local')->exists($courseSection->pdf_path)) {
            abort(404);
        }

        return Storage::disk('local')->download(
            $courseSection->pdf_path,
            $courseSection->pdf_name ?: 'section.pdf',
            ['Content-Type' => 'application/pdf']
        );
    }
}
