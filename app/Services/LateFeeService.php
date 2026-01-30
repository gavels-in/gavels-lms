<?php

namespace App\Services;

use App\Models\Setting;
use App\Models\StudentInstallment;
use Illuminate\Support\Collection;

/**
 * Late fee calculation at runtime only. NOTHING stored in DB.
 *
 * Mode A (per_installment): late fee of the installment being paid is added when that installment is marked paid. No dependency on last or other pending.
 * Mode B (last_installment): late fee added ONLY when the LAST UNPAID installment is paid; then total late fee of ALL unpaid installments is added. isLastUnpaidInstallment() used ONLY for Mode B.
 */
class LateFeeService
{
    /**
     * Get admin-configured late fee mode.
     */
    public static function getMode(): string
    {
        $value = Setting::get('late_fee_mode', 'last_installment');

        return $value === 'per_installment'
            ? 'per_installment'
            : 'last_installment';
    }

    /**
     * Final payable amount for UI / payment gateway.
     */
    public static function payableAmountForInstallment(StudentInstallment $installment): float
    {
        $baseAmount = (float) $installment->amount;
        $lateFee = self::lateFeeAmountForPayment($installment);

        return $baseAmount + $lateFee;
    }

    /**
     * Late fee amount to ADD during payment action ONLY.
     * Called from Mark Paid / Pay Now / webhook. NEVER during rendering.
     *
     * Mode A: this installment's late fee (no guard).
     * Mode B: total late fee of ALL unpaid installments, ONLY when current is the last unpaid.
     */
    public static function lateFeeAmountForPayment(StudentInstallment $installment): float
    {
        $mode = self::getMode();

        if ($mode === 'per_installment') {
            return self::computeLateFeeForInstallment($installment);
        }

        // Mode B: late fee ONLY when last unpaid installment is paid
        if (! self::isLastUnpaidInstallment($installment)) {
            return 0.0;
        }

        return self::computeTotalLateFeeForUnpaidInstallments($installment->student_fee_id);
    }

    /**
     * Used ONLY for Mode B. True iff current installment is the last unpaid (pending order by due_date desc, first).
     */
    public static function isLastUnpaidInstallment(StudentInstallment $installment): bool
    {
        if ($installment->status === 'paid') {
            return false;
        }

        $lastUnpaid = StudentInstallment::where('student_fee_id', $installment->student_fee_id)
            ->where('status', 'pending')
            ->orderBy('due_date', 'desc')
            ->first();

        if ($lastUnpaid === null) {
            return false;
        }

        return (int) $lastUnpaid->id === (int) $installment->id;
    }

    /**
     * Sum of late fees for ALL UNPAID installments of this student_fee (runtime only).
     * Used ONLY in Mode B when paying the last unpaid installment.
     */
    public static function computeTotalLateFeeForUnpaidInstallments(int $studentFeeId): float
    {
        $installments = StudentInstallment::with('lateFees')
            ->where('student_fee_id', $studentFeeId)
            ->where('status', 'pending')
            ->get();

        $total = 0.0;
        foreach ($installments as $inst) {
            $total += self::computeLateFeeForInstallment($inst);
        }

        return $total;
    }

    /**
     * Compute late fee for a single installment (runtime only).
     */
    public static function computeLateFeeForInstallment(StudentInstallment $installment): float
    {
        if (! $installment->due_date) {
            return 0.0;
        }

        $daysLate = max(
            0,
            (int) $installment->due_date
                ->copy()
                ->startOfDay()
                ->diffInDays(now()->startOfDay(), false)
        );

        if ($daysLate <= 0) {
            return 0.0;
        }

        $installment->loadMissing('lateFees');

        return self::getLateFeeForDaysLate($daysLate, $installment->lateFees);
    }

    /**
     * Pick late fee slab based on days late.
     */
    public static function getLateFeeForDaysLate(int $daysLate, $lateFees): float
    {
        $collection = $lateFees instanceof Collection
            ? $lateFees
            : collect($lateFees);

        $slab = $collection->first(function ($lf) use ($daysLate) {
            return self::slabMatchesDays($lf, $daysLate);
        });

        return $slab ? (float) ($slab->late_amount ?? 0) : 0.0;
    }

    /**
     * Slab matcher (1–3, 4–7, 8+).
     */
    private static function slabMatchesDays($lf, int $daysLate): bool
    {
        $from = (int) $lf->days_from;
        $to   = (int) $lf->days_to;

        if ($daysLate < $from) {
            return false;
        }

        if ($to >= 999 || $to === 0) {
            return true;
        }

        return $daysLate <= $to;
    }
}