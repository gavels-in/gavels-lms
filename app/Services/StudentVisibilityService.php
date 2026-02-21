<?php

namespace App\Services;

use App\Models\CourseSection;
use App\Models\Enrollment;
use App\Models\StudentFee;
use App\Models\StudentInstallment;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Collection;


class StudentVisibilityService
{
    public function isUserBlocked(int $userId): bool
    {
        $hasManuallyBlockedEnrollment = Enrollment::where('user_id', $userId)
            ->where('status', 'blocked')
            ->exists();

        if ($hasManuallyBlockedEnrollment) {
            return true;
        }

        $pendingInstallments = StudentInstallment::where('status', 'pending')
            ->whereNotNull('due_date')
            ->whereHas('studentFee', function ($q) use ($userId) {
                $q->whereIn('status', ['active', 'completed'])
                    ->whereHas('enrollment', function ($q2) use ($userId) {
                        $q2->where('user_id', $userId)
                            ->where('status', 'enrolled');
                    });
            })
            ->get();

        return $pendingInstallments->contains(function ($installment) {
            return method_exists($installment, 'isOverdue')
                ? $installment->isOverdue()
                : false;
        });
    }

    public function eligibleEnrollmentsForUser(int $userId)
    {
        // Opportunistically mark expired enrollments
        Enrollment::where('user_id', $userId)
            ->where('status', 'enrolled')
            ->whereNotNull('access_expires_at')
            ->where('access_expires_at', '<', now())
            ->update(['status' => 'expired']);

        return Enrollment::where('user_id', $userId)
            ->where('status', 'enrolled')
            ->with(['course:id,title,status,duration_months', 'studentFee.installments'])
            ->orderByDesc('id')
            ->get()
            ->filter(function ($enrollment) {
                if (!$enrollment->course || ($enrollment->course->status ?? null) !== 'active') {
                    return false;
                }

                $effectiveExpiry = $enrollment->access_expires_at
                    ? Carbon::parse($enrollment->access_expires_at)->endOfDay()
                    : Carbon::parse($enrollment->created_at ?? now())
                        ->addDays(max(1, (int) ($enrollment->course?->duration_months ?? 365)))
                        ->endOfDay();

                if ($effectiveExpiry->lt(now())) {
                    return false;
                }

                $fee = $enrollment->studentFee;
                if (!$fee) {
                    return false;
                }

                $installments = $fee->installments ?? collect();
                $feeStatus = (string) ($fee->status ?? '');
                $hasPaidInstallment = $installments
                    ->where('status', 'paid')
                    ->isNotEmpty();

                $isAccessibleFeeStatus = in_array($feeStatus, ['active', 'completed'], true)
                    || ($feeStatus === 'pending' && $hasPaidInstallment);

                if (!$isAccessibleFeeStatus) {
                    return false;
                }

                $hasOverdue = $installments
                    ->where('status', 'pending')
                    ->filter(fn ($inst) => method_exists($inst, 'isOverdue') ? $inst->isOverdue() : false)
                    ->isNotEmpty();

                return !$hasOverdue;
            })
            ->values();
    }

    public function isCourseEligibleForUser(int $userId, int $courseId): bool
    {
        return $this->eligibleEnrollmentsForUser($userId)
            ->contains(fn ($e) => (int) ($e->course_id ?? 0) === $courseId);
    }

    public function visibleSectionsWithLessonsForCourse(int $courseId): Collection
    {
        return CourseSection::where('course_id', $courseId)
            ->where(function ($q) {
                $q->whereNull('status')
                    ->orWhereIn('status', ['active', 'published']);
            })
            ->orderBy('sort_order')
            ->with(['lessons' => function ($q) {
                $q->visibleForStudent()->orderBy('sort_order');
            }])
            ->get();
    }

    public function visibilitySignatureForUser(int $userId): string
    {
        $enrollments = Enrollment::where('user_id', $userId)
            ->select(['id', 'course_id', 'status'])
            ->orderBy('id')
            ->get();

        $enrollmentSig = $enrollments
            ->map(fn ($e) => (int) $e->id . ':' . (int) $e->course_id . ':' . (string) $e->status)
            ->implode('|');

        $feeSig = StudentFee::whereHas('enrollment', fn ($q) => $q->where('user_id', $userId))
            ->select(['id', 'enrollment_id', 'status', 'total_fee'])
            ->orderBy('id')
            ->get()
            ->map(fn ($f) => (int) $f->id . ':' . (int) $f->enrollment_id . ':' . (string) $f->status . ':' . (string) $f->total_fee)
            ->implode('|');

        // installments table has timestamps disabled in this project, so use status + due_date + paid_at
        $installmentSig = StudentInstallment::whereHas('studentFee.enrollment', fn ($q) => $q->where('user_id', $userId))
            ->select(['id', 'student_fee_id', 'installment_no', 'status', 'due_date', 'paid_at', 'amount', 'paid_amount'])
            ->orderBy('id')
            ->get()
            ->map(function ($i) {
                $due = $i->due_date ? $i->due_date->format('Y-m-d') : '';
                $paidAt = $i->paid_at ? $i->paid_at->format('Y-m-d H:i:s') : '';
                return (int) $i->id
                    . ':' . (int) $i->student_fee_id
                    . ':' . (int) $i->installment_no
                    . ':' . (string) $i->status
                    . ':' . $due
                    . ':' . $paidAt
                    . ':' . (string) ($i->amount ?? '')
                    . ':' . (string) ($i->paid_amount ?? '');
            })
            ->implode('|');

        return sha1($enrollmentSig . '|' . $feeSig . '|' . $installmentSig);
    }
}
