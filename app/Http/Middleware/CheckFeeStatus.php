<?php

namespace App\Http\Middleware;

use App\Models\Enrollment;
use App\Models\Lesson;
use App\Models\Payment;
use App\Models\StudentFee;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

class CheckFeeStatus
{
    public function handle(Request $request, Closure $next): Response
    {
        $lesson = $request->route('lesson');
        
        if (!$lesson instanceof Lesson) {
            $lesson = Lesson::with('course')->find($lesson);
        } else {
            $lesson->load('course');
        }

        if (!$lesson) {
            return $next($request);
        }

        $course = $lesson->course;

        $enrollment = Enrollment::where('user_id', Auth::id())
            ->where('course_id', $course->id)
            ->where('status', 'enrolled')
            ->with('studentFee.installments')
            ->first();

        if (!$enrollment) {
            abort(403, 'You are not enrolled in this course.');
        }

        if ($enrollment->access_expires_at !== null && $enrollment->access_expires_at->lt(now())) {
            abort(403, 'Access expired for this course.');
        }

        $studentFee = $enrollment->studentFee;

        if (!$studentFee || $studentFee->installments->isEmpty()) {
            return $next($request);
        }

        $installments = $studentFee->installments;
        $paidInstallments = Payment::where('user_id', Auth::id())
            ->whereIn('installment_id', $installments->pluck('id'))
            ->pluck('installment_id')
            ->toArray();

        $hasOverdue = $installments
            ->where('status', 'pending')
            ->whereNotIn('id', $paidInstallments)
            ->filter(function ($installment) {
                return $installment->isOverdue();
            })
            ->isNotEmpty();

        if ($hasOverdue) {
            abort(403, 'Access blocked. You have overdue installments. Please pay to continue.');
        }

        return $next($request);
    }
}
