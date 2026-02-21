<?php

namespace App\Http\Middleware;

use App\Models\Enrollment;
use App\Models\Lesson;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

class CheckLessonAccess
{
    public function handle(Request $request, Closure $next): Response
    {
        $lesson = $request->route('lesson');

        if (!$lesson instanceof Lesson) {
            $lesson = Lesson::findOrFail($lesson);
        }

        if ($lesson->is_free) {
            return $next($request);
        }

        $enrollment = Enrollment::where('user_id', Auth::id())
            ->where('course_id', $lesson->course_id)
            ->where('status', 'enrolled')
            ->first();

        if (!$enrollment) {
            abort(403, 'You must be enrolled in this course to access this lesson.');
        }

        if ($enrollment->access_expires_at !== null && $enrollment->access_expires_at->lt(now())) {
            abort(403, 'Access expired for this course.');
        }

        return $next($request);
    }
}
