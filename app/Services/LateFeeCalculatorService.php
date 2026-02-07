<?php

namespace App\Services;

use App\Models\StudentInstallment;
use Carbon\Carbon;
use Illuminate\Support\Collection;

/**
 * Single source of truth for late fee calculation. Runtime-only; never stores late fee in DB.
 *
 * Slabs are read from course_late_fee_rules (DB). No in-memory defaults.
 * payable = installment.amount + late_fee (NEVER subtract late fee from amount).
 *
 * GUARD: days_late = max(today - due_date, 0). NEVER depends on paid_amount or payment history.
 * GUARD: Marking an installment PAID must NOT reduce days_late of others or recalculate slabs.
 * GUARD: Paid installments are COMPLETELY ignored. Use ONLY pending installments.
 *
 * Plan A: Each pending installment → its own days_late → slab → late_fee.
 * Plan B: CUMULATIVE. Each pending → days_late → slab → late_fee. SUM all. Apply SUM only on last pending.
 */
class LateFeeCalculatorService
{
    public function __construct(
        ?CourseLateFeeRuleProvider $ruleProvider = null
    ) {
        $this->ruleProvider = $ruleProvider ?? app(CourseLateFeeRuleProvider::class);
    }

    private CourseLateFeeRuleProvider $ruleProvider;

    /**
     * Slabs from course_late_fee_rules. Structure: ['from_days'=>int, 'to_days'=>int|null, 'amount'=>float]
     * to_days = null means open-ended. No fallback; empty if no rules.
     */
    private function rulesForPlan(string $plan, ?int $courseId): array
    {
        if ($courseId === null) {
            return [];
        }
        return $this->ruleProvider->getRulesForCourseAndPlan($courseId, $plan);
    }

    /**
     * Plan A if course has Plan A rules; Plan B if course has Plan B rules; else A.
     */
    public function getActivePlan(?int $courseId = null): string
    {
        if ($courseId !== null && !empty($this->ruleProvider->getRulesForCourseAndPlan($courseId, 'B'))) {
            return 'B';
        }
        return 'A';
    }

    /**
     * days_late = max(today - due_date, 0). Only for pending installments.
     * GUARD: NEVER depends on paid_amount or payment history. Only due_date and asOf.
     */
    public function calculateDaysLate(StudentInstallment $installment, ?\DateTimeInterface $asOf = null): int
    {
        if ($installment->status === 'paid') {
            return 0;
        }
        return $this->computeDaysLateForPending($installment, $asOf);
    }

    /**
     * days_late = max(today - due_date, 0). For PENDING only.
     * GUARD: Derived ONLY from due_date and asOf. No paid_amount, no payment history.
     */
    private function computeDaysLateForPending(StudentInstallment $installment, ?\DateTimeInterface $asOf = null): int
    {
        $dueDate = $installment->due_date;
        if (!$dueDate) {
            return 0;
        }
        $asOf = $asOf ? Carbon::parse($asOf)->startOfDay() : now()->startOfDay();
        $due = Carbon::parse($dueDate)->startOfDay();

        if ($due->lt($asOf)) {
            return (int) $due->diffInDays($asOf);
        }
        return 0;
    }

    /**
     * Plan A: Per-installment late fee. PENDING only.
     * GUARD: Paid → return null immediately. days_late never depends on payment.
     */
    public function calculatePlanA(StudentInstallment $installment, ?\DateTimeInterface $asOf = null, ?int $courseId = null): array
    {
        if ($installment->status === 'paid') {
            return ['days_late' => null, 'slab_label' => null, 'late_fee_amount' => null];
        }

        $daysLate = $this->calculateDaysLate($installment, $asOf);
        if ($daysLate <= 0) {
            return ['days_late' => 0, 'slab_label' => null, 'late_fee_amount' => null];
        }

        $rule = $this->getApplicableRule($daysLate, 'A', $courseId);
        if (!$rule) {
            return ['days_late' => $daysLate, 'slab_label' => null, 'late_fee_amount' => null];
        }

        return [
            'days_late'       => $daysLate,
            'slab_label'      => $this->formatSlabLabel($rule),
            'late_fee_amount' => round((float) ($rule['amount'] ?? 0), 2),
        ];
    }

/**
     * Plan B: CUMULATIVE late fee.
     * 1. Filter installments where status = pending.
     * 2. Last pending = highest installment_no among pending.
     * 3. For cumulative: consider ALL installments with installment_no <= last_pending (entire payment sequence).
     *    Each: days_late = max(today - due_date, 0) → slab → late_fee_amount. SUM all.
     * 4. Apply total_late_fee ONLY to last pending. Others get late_fee_amount=null, slab_label=null.
     * GUARD: days_late depends only on due_date and today. Paid installments are included in cumulative sum
     * (they were pending when the sequence started; we sum based on due_date, not status).
     */
    public function calculatePlanB(Collection $installments, ?\DateTimeInterface $asOf = null, ?int $courseId = null): array
    {
        $pending = $installments->filter(fn ($i) => ($i->status ?? null) === 'pending')
            ->sortBy('installment_no')
            ->values();

        if ($pending->isEmpty()) {
            return [
                'total_days_late'        => null,
                'slab_label'             => null,
                'late_fee_amount'        => null,
                'applied_installment_id' => null,
            ];
        }

        $lastPending = $pending->sortByDesc('installment_no')->first();
        $lastInstallmentNo = (int) ($lastPending->installment_no ?? 0);

        $totalLateFee = 0.0;
        $inSequence = $installments->filter(fn ($i) => (int) ($i->installment_no ?? 0) <= $lastInstallmentNo);

        foreach ($inSequence as $inst) {
            $daysLate = max(0, $this->computeDaysLateForPending($inst, $asOf));

            $rule = $daysLate > 0 ? $this->getApplicableRule($daysLate, 'B', $courseId) : null;
            if ($rule) {
                $totalLateFee += (float) ($rule['amount'] ?? 0);
            }
        }

        $slabLabel = $totalLateFee > 0 ? 'Cumulative' : null;

        return [
            'total_days_late'        => null,
            'slab_label'             => $slabLabel,
            'late_fee_amount'        => $totalLateFee > 0 ? round($totalLateFee, 2) : null,
            'applied_installment_id' => $lastPending->id,
        ];
    }

    /**
     * Get display data for admin. Paid installments return null.
     * GUARD: If paid, return immediately. Do NOT modify days_late of any other installment.
     */
    public function getDisplayData(StudentInstallment $installment, Collection $allInstallments, string $plan, ?int $courseId = null): array
    {
        if ($installment->status === 'paid') {
            return [
                'days_late'             => null,
                'total_days_late'       => null,
                'slab_label'            => null,
                'late_fee_amount'       => null,
                'applied_installment_id' => null,
            ];
        }

        $courseId = $courseId ?? $installment->studentFee?->enrollment?->course_id;

        if ($plan === 'A') {
            $planA = $this->calculatePlanA($installment, null, $courseId);
            return [
                'days_late'             => $planA['days_late'],
                'total_days_late'       => null,
                'slab_label'            => $planA['slab_label'],
                'late_fee_amount'       => $planA['late_fee_amount'],
                'applied_installment_id' => null,
            ];
        }

        $planB = $this->calculatePlanB($allInstallments, null, $courseId);
        $daysLate = $this->calculateDaysLate($installment);
        $isLastPending = (int) $installment->id === (int) $planB['applied_installment_id'];

        if ($isLastPending) {
            return [
                'days_late'             => $daysLate,
                'total_days_late'       => $planB['total_days_late'],
                'slab_label'            => $planB['slab_label'],
                'late_fee_amount'       => $planB['late_fee_amount'],
                'applied_installment_id' => $planB['applied_installment_id'],
            ];
        }

        return [
            'days_late'             => $daysLate,
            'total_days_late'       => null,
            'slab_label'            => null,
            'late_fee_amount'       => null,
            'applied_installment_id' => null,
        ];
    }

    /**
     * payable = base + late_fee. NEVER base - late_fee.
     * GUARD: If paid, return base only. Do NOT recalculate or modify others.
     */
    public function getPayable(StudentInstallment $installment, Collection $allInstallments, ?\DateTimeInterface $asOf = null, ?int $courseId = null): float
    {
        $base = (float) $installment->amount;
        if ($installment->status === 'paid') {
            return $base;
        }

        $courseId = $courseId ?? $installment->studentFee?->enrollment?->course_id;
        $plan = $this->getActivePlan($courseId);

        if ($plan === 'A') {
            $planA = $this->calculatePlanA($installment, $asOf, $courseId);
            $lateFee = $planA['late_fee_amount'] ?? 0;
            return round($base + $lateFee, 2);
        }

        if ($plan === 'B') {
            $planB = $this->calculatePlanB($allInstallments, $asOf, $courseId);
            $isLastPending = (int) $installment->id === (int) $planB['applied_installment_id'];
            if (!$isLastPending) {
                return $base;
            }
            $lateFee = $planB['late_fee_amount'] ?? 0;
            return round($base + $lateFee, 2);
        }

        return $base;
    }

    /**
     * First slab where days_late BETWEEN from_days AND to_days, or to_days IS NULL (open-ended).
     */
    private function getApplicableRule(int $daysLate, string $plan, ?int $courseId): ?array
    {
        $rules = $this->rulesForPlan($plan, $courseId);
        foreach ($rules as $rule) {
            $from = (int) ($rule['from_days'] ?? 0);
            $to = $rule['to_days'] ?? null;
            $matches = $daysLate >= $from;
            if ($to !== null) {
                $matches = $matches && $daysLate <= (int) $to;
            }
            if ($matches) {
                return $rule;
            }
        }
        return null;
    }

    private function formatSlabLabel(array $rule): string
    {
        $from = (int) ($rule['from_days'] ?? 0);
        $to = $rule['to_days'] ?? null;
        if ($to === null || $to >= 999) {
            return $from . '+ days';
        }
        return $from . '–' . $to . ' days';
    }
}
