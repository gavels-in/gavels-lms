<?php

namespace App\Http\Middleware;

use App\Models\Panchayat;
use App\Models\StudentIntroStatus;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

class EnsurePanchayatIntroWatched
{
    public function handle(Request $request, Closure $next): Response
    {
        if (!Auth::check()) {
            return redirect('/login');
        }

        $user = Auth::user();

        if (!$user || !$user->isStudent()) {
            return $next($request);
        }

        $assignedPanchayatId = (int) ($user->panchayat_id ?? 0);
        $panchayat = null;

        if ($assignedPanchayatId > 0) {
            $panchayat = Panchayat::withoutGlobalScopes()->find($assignedPanchayatId);
        }

        $introUrl = (string) ($panchayat->intro_video_url ?? '');
        if (!$panchayat || trim($introUrl) === '') {
            return $next($request);
        }

        if ($request->routeIs('student.intro-video.show') || $request->routeIs('student.intro-video.complete')) {
            return $next($request);
        }

        if ($request->routeIs('student.dashboard')) {
            return $next($request);
        }

        if ($request->routeIs('student.courses.*') || $request->routeIs('student.fees.*')) {
            return $next($request);
        }

        if ($request->routeIs('student.visibility.status')) {
            return $next($request);
        }

        if ($request->routeIs('student.ai.*')) {
            return $next($request);
        }

        $alreadyWatched = StudentIntroStatus::query()
            ->where('student_id', (int) $user->id)
            ->where('panchayat_id', (int) $panchayat->id)
            ->whereNotNull('watched_at')
            ->exists();

        if ($alreadyWatched) {
            return $next($request);
        }

        return redirect()->route('student.dashboard');
    }
}
