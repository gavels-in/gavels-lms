<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\InstallmentLateFee;
use App\Models\StudentFee;
use App\Models\StudentInstallment;
use App\Services\LateFeeService;
use Illuminate\Http\Request;

class StudentInstallmentController extends Controller
{
    /**
     * Manage Installments page. DISPLAY ONLY: late fee is read-only info per row (Blade uses LateFeeService::computeLateFeeForInstallment).
     * Late fee is NEVER added during rendering. Added ONLY in markPaid() when final installment AND all earlier paid.
     */
    public function index(Request $request)
    {
        $studentFee = StudentFee::findOrFail($request->route('studentFee'));

        $installments = StudentInstallment::with('lateFees')
            ->where('student_fee_id', $studentFee->id)
            ->orderBy('installment_no')
            ->get();

        foreach ($installments as $inst) {
            $inst->days_late = $inst->due_date
                ? max(0, (int) $inst->due_date->copy()->startOfDay()->diffInDays(now()->startOfDay(), false))
                : 0;
        }

        $allocatedFee = (float) $installments->sum('amount');

        return view('admin.students.fees.installments', [
            'studentFee'    => $studentFee,
            'installments'  => $installments,
            'lateFeeMode'   => LateFeeService::getMode(),
            'allocatedFee'  => $allocatedFee,
        ]);
    }

    public function store(Request $request, StudentFee $studentFee)
    {
        $data = $request->validate([
            'amount'   => 'required|numeric|min:1',
            'due_date' => 'required|date',
        ]);

        $allocated = (float) StudentInstallment::where('student_fee_id', $studentFee->id)->sum('amount');
        $totalFee = (float) $studentFee->total_fee;
        $newTotal = $allocated + (float) $data['amount'];
        if ($newTotal > $totalFee) {
            return back()->with('error', 'Installment total cannot exceed course total fee.');
        }

        StudentInstallment::create([
            'student_fee_id' => $studentFee->id,
            'installment_no' => StudentInstallment::where('student_fee_id', $studentFee->id)->max('installment_no') + 1,
            'amount'         => $data['amount'],
            'due_date'       => $data['due_date'],
            'status'         => 'pending',
        ]);

        return back()->with('success', 'Installment added');
    }

    /**
     * Mark installment as paid. Late fee is ADDED HERE ONLY (not during rendering).
     * MODE CHECK FIRST: Mode A and Mode B use completely separate paths. Mode A unchanged.
     */
    public function markPaid(StudentInstallment $studentInstallment)
    {
        if ($studentInstallment->status === 'paid') {
            return back()->with('error', 'Already paid');
        }

        $studentInstallment->load('lateFees');

        $earliestPending = StudentInstallment::where('student_fee_id', $studentInstallment->student_fee_id)
            ->where('status', 'pending')
            ->orderBy('installment_no', 'asc')
            ->first();
        if ($earliestPending !== null && (int) $studentInstallment->id !== (int) $earliestPending->id) {
            return back()->with('error', 'Installments must be paid in sequence. Please pay earlier installment first.');
        }

        if (LateFeeService::getMode() === 'per_installment') {
            // MODE A — DO NOT TOUCH
            // EXECUTE EXISTING CODE AND RETURN
            $lateAmount = LateFeeService::lateFeeAmountForPayment($studentInstallment);
            $payableAmount = (float) $studentInstallment->amount + $lateAmount;
            $studentInstallment->update([
                'status'      => 'paid',
                'paid_at'     => now(),
                'paid_amount' => $payableAmount,
            ]);
            return back()->with('success', 'Installment marked as paid');
        }

        // MODE B only: last_installment. No shared path with Mode A.
        if (! LateFeeService::isLastUnpaidInstallment($studentInstallment)) {
            $studentInstallment->update([
                'status'      => 'paid',
                'paid_at'     => now(),
                'paid_amount' => (float) $studentInstallment->amount,
            ]);
            return back()->with('success', 'Installment marked as paid');
        }
        $alreadyApplied = StudentInstallment::where('student_fee_id', $studentInstallment->student_fee_id)
            ->whereNotNull('paid_amount')
            ->whereColumn('paid_amount', '>', 'amount')
            ->exists();
        if ($alreadyApplied) {
            $studentInstallment->update([
                'status'      => 'paid',
                'paid_at'     => now(),
                'paid_amount' => (float) $studentInstallment->amount,
            ]);
            return back()->with('success', 'Installment marked as paid');
        }
        $allInstallments = StudentInstallment::with('lateFees')
            ->where('student_fee_id', $studentInstallment->student_fee_id)
            ->get();
        $totalLateFee = 0.0;
        foreach ($allInstallments as $inst) {
            $totalLateFee += LateFeeService::computeLateFeeForInstallment($inst);
        }
        $payableAmount = (float) $studentInstallment->amount + $totalLateFee;
        $studentInstallment->update([
            'status'      => 'paid',
            'paid_at'     => now(),
            'paid_amount' => $payableAmount,
        ]);
        return back()->with('success', 'Installment marked as paid');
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

        $allocatedOthers = (float) StudentInstallment::where('student_fee_id', $studentInstallment->student_fee_id)
            ->where('id', '!=', $studentInstallment->id)
            ->sum('amount');
        $totalFee = (float) $studentInstallment->studentFee->total_fee;
        $newTotal = $allocatedOthers + (float) $data['amount'];
        if ($newTotal > $totalFee) {
            return back()->with('error', 'Installment total cannot exceed course total fee.')->withInput();
        }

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