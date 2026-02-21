<?php

namespace App\Http\Middleware;

use App\Models\Enrollment;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

class EnsureStudentEnrolled
{
    public function handle(Request $request, Closure $next): Response
    {
        if (!Auth::check()) {
            return redirect('/login');
        }

        $user = Auth::user();
        if (!$user || !method_exists($user, 'isStudent') || !$user->isStudent()) {
            abort(403);
        }

        $hasEnrollment = Enrollment::query()
            ->where('user_id', (int) Auth::id())
            ->exists();

        if (!$hasEnrollment) {
            abort(403, 'Enrollment required.');
        }

        return $next($request);
    }
}
