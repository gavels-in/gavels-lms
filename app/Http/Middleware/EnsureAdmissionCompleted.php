<?php

namespace App\Http\Middleware;

use App\Models\Enrollment;
use App\Models\StudentInstallment;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

class EnsureAdmissionCompleted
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
            return redirect()->route('student.dashboard');
        }

        $admissionFeePaid = StudentInstallment::query()
            ->whereHas('studentFee', function ($q) {
                $q->where('student_id', (int) Auth::id());
            })
            ->where('installment_no', 1)
            ->where('status', 'paid')
            ->exists();

        if (!$admissionFeePaid) {
            return $next($request);
        }

        $postFeeLoginCount = (int) ($user->admission_post_fee_login_count ?? 0);
        if ($postFeeLoginCount < 3) {
            return $next($request);
        }

        if (!(bool) ($user->profile_completed ?? false) || !(bool) ($user->documents_completed ?? false)) {
            return redirect()->route('student.dashboard');
        }

        if ((string) ($user->student_status ?? 'REGISTERED') !== 'ACTIVE') {
            return redirect()->route('student.dashboard');
        }

        return $next($request);
    }
}
