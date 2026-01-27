<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\LateFee;
use App\Models\StudentFee;
use App\Models\StudentInstallment;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class StudentInstallmentController extends Controller
{
    public function index(Request $request)
    {
        $studentFee = StudentFee::find($request->route('studentFee'));
        if (!$studentFee) {
            return redirect()->back()->with('error', 'Student fee not assigned yet.');
        }
        $studentFee->load(['enrollment.user', 'enrollment.course']);

        $installments = StudentInstallment::where('student_fee_id', $studentFee->id)
            ->orderBy('installment_no')
            ->get();

        $allocated = (float) StudentInstallment::where('student_fee_id', $studentFee->id)->sum('amount');
        $remaining = (float) $studentFee->total_fee - $allocated;
        $installmentRemainingAmount = $remaining;
        $pendingAmount = (float) StudentInstallment::where('student_fee_id', $studentFee->id)->where('status', 'pending')->sum('amount');

        return view('admin.students.fees.installments', compact('studentFee', 'installments', 'allocated', 'remaining', 'installmentRemainingAmount', 'pendingAmount'));
    }

    public function store(Request $request, StudentFee $studentFee)
    {
        $validated = $request->validate([
            'amount'   => ['required', 'numeric', 'min:0.01'],
            'due_date' => ['required', 'date'],
        ]);

        $totalFee = (float) $studentFee->total_fee;
        $allocated = (float) StudentInstallment::where('student_fee_id', $studentFee->id)->sum('amount');
        $remaining = $totalFee - $allocated;
        $newAmount = (float) $validated['amount'];

        if ($newAmount > $remaining) {
            return back()->with('error', 'Amount exceeds remaining. Remaining: ₹' . number_format($remaining, 2))->withInput();
        }

        $nextInstallmentNo = (int) StudentInstallment::where('student_fee_id', $studentFee->id)->max('installment_no') + 1;

        DB::transaction(function () use ($studentFee, $validated, $newAmount, $nextInstallmentNo) {
            StudentInstallment::create([
                'student_fee_id' => $studentFee->id,
                'installment_no' => $nextInstallmentNo,
                'amount'         => $newAmount,
                'due_date'       => $validated['due_date'],
                'status'         => 'pending',
            ]);
        });

        return back()->with('success', 'Installment added successfully.');
    }

    public function show(User $student, StudentFee $studentFee)
    {
        $studentFee->load(['installments', 'enrollment.user', 'enrollment.course']);

        if ($studentFee->enrollment->user_id !== $student->id) {
            abort(404);
        }

        return view('admin.students.fees.show', compact('student', 'studentFee'));
    }

    public function storeLateFeeRules(Request $request, StudentFee $studentFee)
    {
        $validated = $request->validate([
            'apply_to'           => ['nullable', 'string', 'in:last_installment,all_pending_installments,specific_installment'],
            'installment_no'     => ['nullable', 'integer', 'min:1'],
            'rules'              => ['nullable', 'array'],
            'rules.*.days_from'  => ['required', 'integer', 'min:0'],
            'rules.*.days_to'    => ['required', 'integer', 'min:0'],
            'rules.*.late_fee'   => ['required', 'numeric', 'min:0'],
        ]);
        $raw = $validated['rules'] ?? [];

        $rules = [];
        foreach ($raw as $r) {
            $from = (int) $r['days_from'];
            $to   = (int) $r['days_to'];
            $fee  = (float) $r['late_fee'];
            if ($from >= $to) {
                return back()->with('error', 'Days From must be less than Days To.')->withInput();
            }
            $rules[] = ['from' => $from, 'to' => $to, 'fee' => $fee];
        }

        foreach ($rules as $i => $a) {
            foreach ($rules as $j => $b) {
                if ($i >= $j) {
                    continue;
                }
                if ($a['to'] >= $b['from'] && $b['to'] >= $a['from']) {
                    return back()->with('error', 'Ranges must not overlap.')->withInput();
                }
            }
        }

        $applyTo = $validated['apply_to'] ?? 'last_installment';
        $installmentNo = ($applyTo === 'specific_installment' && isset($validated['installment_no'])) ? (int) $validated['installment_no'] : null;

        $targetInstallment = null;
        if ($applyTo === 'last_installment') {
            $targetInstallment = StudentInstallment::where('student_fee_id', $studentFee->id)->orderBy('installment_no', 'desc')->first();
        } elseif ($applyTo === 'specific_installment' && $installmentNo !== null) {
            $targetInstallment = StudentInstallment::where('student_fee_id', $studentFee->id)->where('installment_no', $installmentNo)->first();
        } elseif ($applyTo === 'all_pending_installments') {
            $targetInstallment = StudentInstallment::where('student_fee_id', $studentFee->id)->where('status', 'pending')->orderBy('installment_no', 'desc')->first();
        }
        if (!$targetInstallment) {
            return back()->with('error', 'No target installment found for the selected "Apply Late Fee To" option.')->withInput();
        }

        try {
            DB::transaction(function () use ($targetInstallment, $rules) {
                LateFee::where('installment_id', $targetInstallment->id)->delete();
                foreach ($rules as $r) {
                    $from = (int) ($r['from'] ?? 0);
                    $to   = (int) ($r['to'] ?? 0);
                    $daysLate = (int) round(($from + $to) / 2);
                    $lateAmount = (float) ($r['fee'] ?? 0);
                    LateFee::create([
                        'installment_id' => $targetInstallment->id,
                        'days_late'      => $daysLate,
                        'late_amount'    => $lateAmount,
                    ]);
                }
            });
        } catch (\Throwable $e) {
            return back()->with('error', 'Failed to save late fee rule: ' . $e->getMessage())->withInput();
        }

        $payload = [
            'apply_to'       => $applyTo,
            'installment_no' => $installmentNo,
            'rules'          => $rules,
        ];
        $studentFee->update(['late_fee_rules' => $payload]);

        return back()->with('success', 'Late fee rule saved successfully.');
    }

    public function markPaid(Request $request, StudentInstallment $studentInstallment)
    {
        if ($studentInstallment->status === 'paid') {
            return back()->with('error', 'Installment is already marked as paid.');
        }

        $studentInstallment->load('studentFee.installments');
        $studentFee = $studentInstallment->studentFee;
        $installments = $studentFee->installments->sortBy('installment_no')->values();
        $isLast = $studentInstallment->id === $installments->last()->id;
        $paidAt = now();

        $daysLate = (int) Carbon::parse($studentInstallment->due_date)->startOfDay()->diffInDays($paidAt->startOfDay(), false);
        $daysLate = max(0, $daysLate);

        $lateFeeAmount = 0;
        if ($daysLate > 0) {
            $lateFeeRules = $studentFee->late_fee_rules ?? [];
            $rulesForCalc = (is_array($lateFeeRules) && array_key_exists('rules', $lateFeeRules)) ? ($lateFeeRules['rules'] ?? []) : $lateFeeRules;
            $lateFeeAmount = $this->getLateFeeFromRules($daysLate, $rulesForCalc);
        }

        DB::transaction(function () use ($studentInstallment, $studentFee, $installments, $isLast, $paidAt, $daysLate, $lateFeeAmount) {
            $updates = [
                'status'    => 'paid',
                'paid_at'   => $paidAt,
            ];

            if ($daysLate > 0) {
                $updates['late_fee'] = $lateFeeAmount;
            }

            if ($isLast) {
                $totalLateExceptLast = $installments->where('id', '!=', $studentInstallment->id)->sum('late_fee');
                $updates['paid_amount'] = (float) $studentInstallment->amount + (float) $totalLateExceptLast;
            } else {
                $updates['paid_amount'] = $studentInstallment->amount;
            }

            $studentInstallment->update($updates);

            $studentFee->refresh();
            $studentFee->load('installments');
            $totalPaid = (float) $studentFee->installments->sum('paid_amount');
            if ($totalPaid >= (float) $studentFee->total_fee) {
                $studentFee->update(['status' => 'paid']);
            }
        });

        return back()->with('success', 'Installment marked as paid.');
    }

    public function markUnpaid(StudentInstallment $studentInstallment)
    {
        if ($studentInstallment->status === 'pending') {
            return back()->with('error', 'Installment is already marked as pending.');
        }

        $studentInstallment->update([
            'status'      => 'pending',
            'paid_amount' => null,
            'paid_at'     => null,
            'late_fee'    => null,
        ]);

        return back()->with('success', 'Installment marked as unpaid.');
    }

    public function destroy(StudentInstallment $studentInstallment)
    {
        $studentFee = $studentInstallment->studentFee;
        $studentInstallment->delete();
        return redirect()->route('admin.student-fees.installments.index', $studentFee->id)->with('success', 'Installment deleted.');
    }

    /**
     * Match days_late to stored rules; rules are [{ from, to, fee }, ...].
     */
    private function getLateFeeFromRules(int $daysLate, array $rules): float
    {
        foreach ($rules as $r) {
            $from = (int) ($r['from'] ?? 0);
            $to   = (int) ($r['to'] ?? 0);
            $fee  = (float) ($r['fee'] ?? 0);
            if ($daysLate >= $from && $daysLate <= $to) {
                return $fee;
            }
        }
        return 0;
    }
}
