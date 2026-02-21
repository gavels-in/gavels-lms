<?php

namespace App\Http\Controllers\Student;

use App\Http\Controllers\Controller;
use App\Models\Course;
use App\Models\CourseLesson;
use App\Models\CourseLessonProgress;
use App\Services\StudentVisibilityService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class CourseLessonProgressController extends Controller
{
    public function __construct(private StudentVisibilityService $visibility)
    {
    }

    public function complete(Request $request, Course $course, CourseLesson $courseLesson)
    {
        if ((int) $courseLesson->course_id !== (int) $course->id) {
            abort(404);
        }

        $userId = (int) Auth::id();
        $isEligible = $this->visibility->isCourseEligibleForUser($userId, (int) $course->id);
        if (!$courseLesson->is_free && !$isEligible) {
            abort(403);
        }

        $progress = CourseLessonProgress::firstOrNew([
            'user_id' => $userId,
            'course_lesson_id' => $courseLesson->id,
        ]);
        $progress->course_id = $course->id;
        if (!$progress->first_viewed_at) {
            $progress->first_viewed_at = now();
        }
        $progress->last_viewed_at = now();
        $progress->completed_at = now();
        $progress->save();

        return back();
    }

    public function uncomplete(Request $request, Course $course, CourseLesson $courseLesson)
    {
        if ((int) $courseLesson->course_id !== (int) $course->id) {
            abort(404);
        }

        $userId = (int) Auth::id();
        $isEligible = $this->visibility->isCourseEligibleForUser($userId, (int) $course->id);
        if (!$courseLesson->is_free && !$isEligible) {
            abort(403);
        }

        $progress = CourseLessonProgress::firstOrNew([
            'user_id' => $userId,
            'course_lesson_id' => $courseLesson->id,
        ]);
        $progress->course_id = $course->id;
        if (!$progress->first_viewed_at) {
            $progress->first_viewed_at = now();
        }
        $progress->last_viewed_at = now();
        $progress->completed_at = null;
        $progress->save();

        return back();
    }
}
