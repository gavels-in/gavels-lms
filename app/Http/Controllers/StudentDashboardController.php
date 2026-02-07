<?php

namespace App\Http\Controllers;

use App\Models\Enrollment;
use App\Models\Payment;
use App\Models\StudentFee;
use App\Models\StudentInstallment;
use Carbon\Carbon;

class StudentDashboardController extends Controller
{
    public function dashboard()
    {
        $userId = auth()->id();

        $enrolledCoursesCount = Enrollment::where('user_id', $userId)->count();

        // Aggregate across ALL enrolled courses (student_fees via enrollment)
        $totalFee = (float) StudentFee::whereHas('enrollment', fn ($q) => $q->where('user_id', $userId))->sum('total_fee');

        // Paid = sum of installment base amount where status=paid (do not sum paid_amount)
        $paidAmount = (float) StudentInstallment::whereHas('studentFee', fn ($q) => $q->whereHas('enrollment', fn ($q2) => $q2->where('user_id', $userId)))
            ->where('status', 'paid')
            ->sum('amount');

        $dueAmount = max(0, $totalFee - $paidAmount);

        $courses = Enrollment::where('user_id', $userId)
            ->with('course:id,title')
            ->orderByDesc('created_at')
            ->get();

        // Per-course fee summary: fetch all student_fee ids then load (all rows preserved)
        $studentFeeIds = StudentFee::whereHas('enrollment', fn ($q) => $q->where('user_id', $userId))->orderBy('id')->pluck('id')->toArray();
        $studentFees = StudentFee::whereIn('id', $studentFeeIds)
            ->with(['enrollment.course:id,title', 'installments'])
            ->orderBy('id')
            ->get();

        // Build list with [] only — no key by course_id; never overwrite; one entry per row
        $courseFeeSummaries = [];
        foreach ($studentFees as $sf) {
            $paid = (float) $sf->installments->where('status', 'paid')->sum('amount');
            $total = (float) $sf->total_fee;
            $courseFeeSummaries[] = (object) [
                'courseName'   => $sf->enrollment?->course?->title ?? '—',
                'courseId'     => $sf->enrollment?->course_id,
                'studentFeeId' => $sf->id,
                'totalFee'     => $total,
                'paidAmount'   => $paid,
                'pendingAmount'=> max(0, $total - $paid),
            ];
        }
        // Pass plain array with sequential keys so view iterates all items (no single-object iteration)
        $courseFeeSummaries = array_values($courseFeeSummaries);

        // Fee alert at runtime: pending installments only, one strongest message (no DB writes)
        $feeAlert = $this->computeFeeAlert($studentFees);

        $recentPayments = Payment::where('user_id', $userId)
            ->orderByDesc('paid_at')
            ->limit(5)
            ->get();

        return view('student.dashboard', [
            'enrolledCoursesCount'  => $enrolledCoursesCount,
            'totalFee'             => $totalFee,
            'paidAmount'           => $paidAmount,
            'dueAmount'            => $dueAmount,
            'courses'              => $courses,
            'courseFeeSummaries'   => $courseFeeSummaries,
            'recentPayments'       => $recentPayments,
            'feeAlert'             => $feeAlert,
        ]);
    }

    /**
     * Compute a single fee alert from pending installments (runtime only, no DB writes).
     * Priority: overdue > due today > due in 1–3 days.
     */
    private function computeFeeAlert($studentFees): ?string
    {
        $pendingDueDates = [];
        foreach ($studentFees as $sf) {
            foreach ($sf->installments ?? [] as $inst) {
                if (($inst->status ?? '') === 'pending' && $inst->due_date) {
                    $pendingDueDates[] = Carbon::parse($inst->due_date)->startOfDay();
                }
            }
        }
        if (empty($pendingDueDates)) {
            return null;
        }

        $today = Carbon::today();
        $overdue = collect($pendingDueDates)->filter(fn ($d) => $d->lt($today))->isNotEmpty();
        $dueToday = collect($pendingDueDates)->filter(fn ($d) => $d->eq($today))->isNotEmpty();
        $upcoming = collect($pendingDueDates)->filter(fn ($d) => $d->gt($today))->sort()->values();

        if ($overdue) {
            return '❗ Fee overdue';
        }
        if ($dueToday) {
            return '⏰ Fee due today';
        }
        if ($upcoming->isNotEmpty()) {
            $nearest = $upcoming->first();
            $days = (int) $today->diffInDays($nearest, false);
            if ($days >= 1 && $days <= 3) {
                return '⚠️ Next fee due in ' . $days . ' day' . ($days > 1 ? 's' : '');
            }
        }

        return null;
    }
}
