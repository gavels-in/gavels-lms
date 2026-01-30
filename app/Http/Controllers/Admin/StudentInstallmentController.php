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
                ? max(0, $inst->due_date->startOfDay()->diffInDays(now()->startOfDay(), false))
                : 0;

            $inst->days_late = $daysLate;

            $inst->applied_late_fee = null;

            if ($daysLate > 0) {
                $inst->applied_late_fee = $inst->lateFees
                    ->first(fn ($lf) => $daysLate >= $lf->days_from && $daysLate <= $lf->days_to)
                    ?->late_amount;
            }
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

        $studentFee = $studentInstallment->studentFee;

        $pendingCount = $studentFee->installments()->where('status', 'pending')->count();

        $totalLateFee = 0;

        // ✅ ONLY LAST INSTALLMENT COLLECTS ALL LATE FEES
        if ($pendingCount === 1) {
            foreach ($studentFee->installments as $inst) {
                $daysLate = $inst->due_date
                    ? max(0, $inst->due_date->startOfDay()->diffInDays(now()->startOfDay(), false))
                    : 0;

                if ($daysLate <= 0) continue;

                $late = $inst->lateFees
                    ->first(fn ($lf) => $daysLate >= $lf->days_from && $daysLate <= $lf->days_to)
                    ?->late_amount;

                $totalLateFee += (float) ($late ?? 0);
            }
        }

        $studentInstallment->update([
            'status'      => 'paid',
            'paid_at'     => now(),
            'paid_amount' => $studentInstallment->amount + $totalLateFee,
        ]);

        return back()->with('success', 'Installment marked as paid');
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
            'late_fee_8'    => 'nullable|numeric|min:0',
        ]);

        $studentInstallment->update([
            'amount'   => $data['amount'],
            'due_date' => $data['due_date'],
        ]);

        $slabs = [
            [1, 3,   $data['late_fee_1_3'] ?? 0],
            [4, 7,   $data['late_fee_4_7'] ?? 0],
            [8, 999, $data['late_fee_8'] ?? 0],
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