<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\InstallmentLateFee;
use App\Models\StudentFee;
use App\Models\StudentInstallment;
use Illuminate\Http\Request;

class StudentInstallmentController extends Controller
{
    public function index(Request $request)
    {
        $studentFee = StudentFee::findOrFail($request->route('studentFee'));

        $installments = StudentInstallment::with('lateFees')
            ->where('student_fee_id', $studentFee->id)
            ->orderBy('installment_no')
            ->get();

        foreach ($installments as $inst) {
            $daysLate = $inst->due_date
                ? max(0, (int) $inst->due_date->copy()->startOfDay()->diffInDays(now()->startOfDay(), false))
                : 0;

            $inst->days_late = $daysLate;
            $inst->applied_late_fee = $daysLate > 0
                ? $this->getLateFeeForDaysLate($daysLate, $inst->lateFees)
                : null;
        }

        return view('admin.students.fees.installments', [
            'studentFee'   => $studentFee,
            'installments' => $installments,
        ]);
    }

    public function store(Request $request, StudentFee $studentFee)
    {
        $data = $request->validate([
            'amount'   => 'required|numeric|min:1',
            'due_date' => 'required|date',
        ]);

        StudentInstallment::create([
            'student_fee_id' => $studentFee->id,
            'installment_no' => StudentInstallment::where('student_fee_id', $studentFee->id)->max('installment_no') + 1,
            'amount'         => $data['amount'],
            'due_date'       => $data['due_date'],
            'status'         => 'pending',
        ]);

        return back()->with('success', 'Installment added');
    }

    public function markPaid(StudentInstallment $studentInstallment)
    {
        if ($studentInstallment->status === 'paid') {
            return back()->with('error', 'Already paid');
        }

        $studentInstallment->load('lateFees');

        // Late fee is charged only on the last installment; use cumulative late fee (all overdue installments)
        $lateAmount = 0.0;
        if ($this->isLastInstallment($studentInstallment)) {
            $lateAmount = $this->computeTotalLateFeeForStudentFee($studentInstallment->student_fee_id);
        }

        $paidAmount = (float) $studentInstallment->amount + $lateAmount;

        $studentInstallment->update([
            'status'      => 'paid',
            'paid_at'     => now(),
            'paid_amount' => $paidAmount,
        ]);

        return back()->with('success', 'Installment marked as paid');
    }

    /**
     * True iff this installment is the last one for its student_fee (installment_no == total installments).
     */
    private function isLastInstallment(StudentInstallment $installment): bool
    {
        $totalInstallments = StudentInstallment::where('student_fee_id', $installment->student_fee_id)
            ->max('installment_no');

        return $totalInstallments !== null && (int) $installment->installment_no === (int) $totalInstallments;
    }

    /**
     * Total late fee for a student_fee: sum of late fees for ALL overdue installments (runtime only, not stored).
     */
    private function computeTotalLateFeeForStudentFee(int $studentFeeId): float
    {
        $installments = StudentInstallment::with('lateFees')
            ->where('student_fee_id', $studentFeeId)
            ->get();

        $total = 0.0;
        foreach ($installments as $inst) {
            $total += $this->computeLateFeeForInstallment($inst);
        }

        return $total;
    }

    /**
     * Compute late fee for one installment at runtime (not stored in DB).
     * Trigger: current_date > due_date. Uses this installment's slabs only.
     */
    private function computeLateFeeForInstallment(StudentInstallment $installment): float
    {
        if (!$installment->due_date) {
            return 0.0;
        }

        $daysLate = max(0, (int) $installment->due_date->copy()->startOfDay()->diffInDays(now()->startOfDay(), false));

        if ($daysLate <= 0) {
            return 0.0;
        }

        return $this->getLateFeeForDaysLate($daysLate, $installment->lateFees);
    }

    /**
     * Return late fee amount for given days_late from slab collection (runtime only).
     * 8+ slab: days_to >= 999 or days_to === 0 is treated as unbounded so days_late >= 8 always uses 8+ slab.
     */
    private function getLateFeeForDaysLate(int $daysLate, $lateFees): float
    {
        $slab = $lateFees->first(function ($lf) use ($daysLate) {
            $from = (int) $lf->days_from;
            $to   = (int) $lf->days_to;
            if ($daysLate < $from) {
                return false;
            }
            // Unbounded upper: 8+ slab (days_to >= 999 or legacy 0) matches any days_late >= days_from
            if ($to >= 999 || $to === 0) {
                return true;
            }
            return $daysLate <= $to;
        });

        return $slab !== null ? (float) ($slab->late_amount ?? 0) : 0.0;
    }

    public function markUnpaid(StudentInstallment $studentInstallment)
    {
        if ($studentInstallment->status !== 'paid') {
            return back()->with('error', 'Only paid installments can be marked unpaid');
        }

        $studentInstallment->update([
            'status'      => 'pending',
            'paid_at'     => null,
            'paid_amount' => null,
        ]);

        return back()->with('success', 'Installment marked as unpaid');
    }

    public function edit(StudentInstallment $studentInstallment)
    {
        $studentInstallment->load('lateFees');

        return view('admin.students.fees.installment-edit', [
            'installment' => $studentInstallment,
            'studentFee'  => $studentInstallment->studentFee,
        ]);
    }

    public function update(Request $request, StudentInstallment $studentInstallment)
    {
        $data = $request->validate([
            'amount'        => 'required|numeric|min:1',
            'due_date'      => 'required|date',
            'late_fee_1_3'  => 'nullable|numeric|min:0',
            'late_fee_4_7'  => 'nullable|numeric|min:0',
            'late_fee_8_plus' => 'nullable|numeric|min:0',
        ]);

        $studentInstallment->update([
            'amount'   => $data['amount'],
            'due_date' => $data['due_date'],
        ]);

        $slabs = [
            [1, 3,   (float) ($data['late_fee_1_3'] ?? 0)],
            [4, 7,   (float) ($data['late_fee_4_7'] ?? 0)],
            [8, 999, (float) ($data['late_fee_8_plus'] ?? 0)],
        ];

        foreach ($slabs as [$from, $to, $amt]) {
            InstallmentLateFee::updateOrCreate(
                [
                    'installment_id' => $studentInstallment->id,
                    'days_from'      => $from,
                    'days_to'        => $to,
                ],
                ['late_amount' => $amt]
            );
        }

        return redirect()
            ->route('admin.student-fees.installments.index', $studentInstallment->studentFee)
            ->with('success', 'Installment updated');
    }

    public function destroy(StudentInstallment $studentInstallment)
    {
        if ($studentInstallment->status !== 'pending') {
            return back()->with('error', 'Paid installment cannot be deleted');
        }

        $studentInstallment->delete();

        return back()->with('success', 'Installment deleted');
    }
}