<?php

namespace App\Http\Middleware;

use App\Models\Enrollment;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

class CheckEnrollment
{
    public function handle(Request $request, Closure $next): Response
    {
        $courseId = $request->route('course') ?? $request->route('id');

        if (!$courseId) {
            abort(404);
        }

        $enrollment = Enrollment::where('user_id', Auth::id())
            ->where('course_id', $courseId)
            ->where('status', 'enrolled')
            ->first();

        if (!$enrollment) {
            abort(403, 'You must be enrolled in this course to access it.');
        }

        return $next($request);
    }
}
