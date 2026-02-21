<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AdditionalFee;
use App\Models\AuditLog;
use App\Models\Course;
use App\Models\Payment;
use App\Models\StudentFee;
use App\Models\StudentInstallment;
use App\Services\CourseAssignmentService;
use App\Services\CourseLateFeeRuleProvider;
use App\Services\LateFeeCalculatorService;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

class StudentInstallmentController extends Controller
{
    private function recomputeStudentFeeStatus(StudentFee $studentFee): void
    {
        $studentFee->loadMissing('installments', 'additionalFees');

        $paidTotal = (float) $studentFee->installments
            ->where('status', 'paid')
            ->sum(function ($i) {
                return (float) ($i->paid_amount ?? $i->amount ?? 0);
            });

        $totalFee = $studentFee->payableTotal($studentFee->additionalFees);
        $installmentCount = (int) ($studentFee->installments?->count() ?? 0);

        if ($installmentCount <= 0 && $paidTotal <= 0.00001) {
            $newStatus = 'pending';
        } elseif ($totalFee <= 0.00001 && $paidTotal <= 0.00001) {
            $newStatus = 'pending';
        } elseif ($totalFee > 0.00001 && $paidTotal >= $totalFee - 0.01) {
            $newStatus = 'completed';
        } elseif ($paidTotal > 0.00001) {
            $newStatus = 'active';
        } else {
            $newStatus = 'pending';
        }

        if (($studentFee->status ?? null) !== $newStatus) {
            $studentFee->update(['status' => $newStatus]);
        }
    }

    public function index(Request $request, LateFeeCalculatorService $lateFeeCalculator, CourseAssignmentService $assignmentService)
    {
        $studentFee = StudentFee::with('enrollment.user', 'additionalFees')->findOrFail($request->route('studentFee'));
        $assignmentService->syncAdmissionLateFeeLedger($studentFee);
        $studentFee->load('additionalFees');
        $courseId = (int) ($studentFee->enrollment?->course_id ?? 0) ?: null;

        $installments = StudentInstallment::where('student_fee_id', $studentFee->id)
            ->orderBy('installment_no')
            ->get();

            $plan = $lateFeeCalculator->getActivePlan($courseId);

        foreach ($installments as $inst) {
            $inst->pending_amount = max(0, (float) $inst->amount - (float) ($inst->paid_amount ?? 0));
            $inst->late_fee_plan = $plan;

            $display = $lateFeeCalculator->getDisplayData($inst, $installments, $plan, $courseId);
            $inst->days_late = $display['days_late'];
            $inst->total_days_late = $display['total_days_late'];
            $inst->late_fee_rule_label = $display['slab_label'];
            $inst->applied_installment_id = $display['applied_installment_id'];
            // Late fee amount NOT shown in list; applies only on Mark Paid. Store expected_payable for form pre-fill.
            $inst->expected_payable = $inst->status === 'pending'
                ? $lateFeeCalculator->getPayable($inst, $installments, null, $courseId)
                : (float) $inst->amount;
        }

        $allocatedFee = (float) $installments->sum('amount');

        $firstInstallment = $installments->firstWhere('installment_no', 1);
        $baseFirstInstallment = $firstInstallment
            ? (float) ($firstInstallment->base_amount ?? $firstInstallment->amount ?? 0)
            : 0.0;
        $lateAdmissionFeeApplied = (float) ($studentFee->additionalFees
            ->whereIn('fee_type', ['admission_late_fee', 'late_admission'])
            ->sum('amount') ?? 0);
        $finalFirstInstallment = $baseFirstInstallment + $lateAdmissionFeeApplied;

        $lateFeeBreakdown = ($plan === 'B' && $courseId !== null)
            ? $this->getPlanBLateFeeBreakdownForView($installments, $courseId)
            : null;

        return view('admin.students.fees.installments', [
            'studentFee'       => $studentFee,
            'installments'     => $installments,
            'allocatedFee'     => $allocatedFee,
            'baseFirstInstallment' => $baseFirstInstallment,
            'lateAdmissionFeeApplied' => $lateAdmissionFeeApplied,
            'finalFirstInstallment' => $finalFirstInstallment,
            'lateFeePlan'      => $plan,
            'lateFeeBreakdown' => $lateFeeBreakdown,
        ]);
    }

    /**
     * View-only helper: builds Plan B late fee breakdown for display.
     * Does NOT modify any business logic. Uses CourseLateFeeRuleProvider for rules only.
     * Shows breakdown even when all installments are paid (for historical visibility).
     */
    private function getPlanBLateFeeBreakdownForView(Collection $installments, int $courseId): ?array
    {
        if ($installments->isEmpty()) {
            return null;
        }

        $pending = $installments->filter(fn ($i) => ($i->status ?? null) === 'pending');
        $lastInstallmentNo = $pending->isNotEmpty()
            ? (int) ($pending->sortByDesc('installment_no')->first()->installment_no ?? 0)
            : (int) ($installments->max('installment_no') ?? 0);
        $inSequence = $installments->filter(fn ($i) => (int) ($i->installment_no ?? 0) <= $lastInstallmentNo)
            ->sortBy('installment_no')
            ->values();

        $ruleProvider = app(CourseLateFeeRuleProvider::class);
        $rules = $ruleProvider->getRulesForCourseAndPlan($courseId, 'B');
        if (empty($rules)) {
            return null;
        }

        $today = now()->startOfDay();
        $rows = [];
        $totalLateFee = 0.0;
        $hasAnyDaysLate = false;

        foreach ($inSequence as $inst) {
            $daysLate = 0;
            if ($inst->due_date) {
                $due = Carbon::parse($inst->due_date)->startOfDay();
                $daysLate = $due->lt($today) ? (int) $due->diffInDays($today) : 0;
            }
            if ($daysLate > 0) {
                $hasAnyDaysLate = true;
            }

            $rule = $this->findApplicableRuleForView($daysLate, $rules);
            $lateFee = $rule ? (float) ($rule['amount'] ?? 0) : 0.0;
            $slabLabel = $rule ? $this->formatSlabLabelForView($rule) : '—';

            $totalLateFee += $lateFee;
            $rows[] = [
                'installment_no' => $inst->installment_no,
                'due_date'       => $inst->due_date,
                'days_late'      => $daysLate,
                'slab_label'     => $slabLabel,
                'late_fee'       => $lateFee,
            ];
        }

        if (!$hasAnyDaysLate) {
            return null;
        }

        return [
            'rows'                => $rows,
            'total_late_fee'      => round($totalLateFee, 2),
            'last_installment_no' => $lastInstallmentNo,
        ];
    }

    private function findApplicableRuleForView(int $daysLate, array $rules): ?array
    {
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

    private function formatSlabLabelForView(array $rule): string
    {
        $from = (int) ($rule['from_days'] ?? 0);
        $to = $rule['to_days'] ?? null;
        if ($to === null || (int) $to >= 999) {
            return $from . '+ days';
        }
        return $from . '–' . $to . ' days';
    }

    public function store(Request $request, StudentFee $studentFee)
    {
        $studentFee->loadMissing('enrollment.user', 'additionalFees');

        $data = $request->validate([
            'amount'   => 'required|numeric|min:1',
            'due_date' => 'required|date',
        ]);

        $nextInstallmentNo = ((int) StudentInstallment::where('student_fee_id', $studentFee->id)->max('installment_no')) + 1;
        $baseAmount = max(0, (float) ($data['amount'] ?? 0));
        $finalAmount = $baseAmount;

        $allocated = (float) StudentInstallment::where('student_fee_id', $studentFee->id)->sum('amount');
        $totalFee = (float) $studentFee->payableTotal($studentFee->additionalFees);
        $newTotal = $allocated + $finalAmount;
        if ($newTotal > $totalFee) {
            return back()->with('error', 'Installment total cannot exceed final payable fee.');
        }

        $adminId = (int) ($studentFee->admin_id ?? 0);
        if ($adminId <= 0 && auth()->check() && auth()->user()->isAdmin()) {
            $adminId = (int) auth()->id();
        }

        StudentInstallment::create([
            'institute_id'   => (int) ($studentFee->institute_id ?? (auth()->user()->institute_id ?? 0)) ?: null,
            'admin_id'       => $adminId > 0 ? $adminId : null,
            'student_fee_id' => $studentFee->id,
            'installment_no' => $nextInstallmentNo,
            'amount'         => $finalAmount,
            'base_amount'    => $baseAmount,
            'due_date'       => $data['due_date'],
            'status'         => 'pending',
        ]);

        return back()->with('success', 'Installment added');
    }

    public function markPaid(Request $request, StudentInstallment $studentInstallment, LateFeeCalculatorService $lateFeeCalculator)
    {
        $oldValue = $studentInstallment->only(['id', 'status', 'paid_amount', 'paid_at']);

        if ($studentInstallment->status === 'paid') {
            return back()->with('error', 'Already paid');
        }

        $studentInstallment->loadMissing('studentFee.enrollment');

        $validated = $request->validate([
            'paid_amount' => ['required', 'numeric', 'min:1'],
        ]);

        $earliestPending = StudentInstallment::where('student_fee_id', $studentInstallment->student_fee_id)
            ->where('status', 'pending')
            ->orderBy('installment_no', 'asc')
            ->first();
        if ($earliestPending !== null && (int) $studentInstallment->id !== (int) $earliestPending->id) {
            return back()->with('error', 'Installments must be paid in sequence. Please pay earlier installment first.');
        }

        // Recalculate expected payable at payment time (base + late fee). Must match submitted amount.
        $installments = StudentInstallment::where('student_fee_id', $studentInstallment->student_fee_id)->orderBy('installment_no')->get();
        $studentFee = $studentInstallment->studentFee;
        $courseId = (int) ($studentFee->enrollment?->course_id ?? 0) ?: null;
        $additionalPending = (float) AdditionalFee::query()
            ->where('student_fee_id', (int) $studentFee->id)
            ->where('status', 'pending')
            ->sum('amount');
        $expectedPayable = $lateFeeCalculator->getPayable($studentInstallment, $installments, null, $courseId) + $additionalPending;
        $submitted = round((float) $validated['paid_amount'], 2);
        $expected = round($expectedPayable, 2);
        if (abs($submitted - $expected) > 0.01) {
            return back()->with('error', sprintf(
                'Paid amount (₹%s) must match expected payable (₹%s including late fee if applicable).',
                number_format($submitted, 2),
                number_format($expected, 2)
            ));
        }

        $studentInstallment->update([
            'status'      => 'paid',
            'paid_at'     => now(),
            'paid_amount' => $submitted,
        ]);

        if ($additionalPending > 0) {
            AdditionalFee::query()
                ->where('student_fee_id', (int) $studentFee->id)
                ->where('status', 'pending')
                ->update([
                    'status' => 'paid',
                    'updated_at' => now(),
                ]);
        }

        if ($studentInstallment->studentFee) {
            $this->recomputeStudentFeeStatus($studentInstallment->studentFee);
        }

        $studentInstallment->refresh();
        $newValue = $studentInstallment->only(['id', 'status', 'paid_amount', 'paid_at']);
        AuditLog::logAction('manual_payment_mark', 'StudentInstallment', (int) $studentInstallment->id, $oldValue, $newValue);

        return back()->with('success', 'Installment marked as paid');
    }

    public function markUnpaid(StudentInstallment $studentInstallment)
    {
        $oldValue = $studentInstallment->only(['id', 'status', 'paid_amount', 'paid_at']);

        if ($studentInstallment->status !== 'paid') {
            return back()->with('error', 'Only paid installments can be marked unpaid');
        }

        DB::transaction(function () use ($studentInstallment) {
            // Remove ledger records so nothing can re-sync the installment to paid on refresh
            Payment::where('installment_id', (int) $studentInstallment->id)->delete();

            // Admin unpaid → student re-payment allowed
            $studentInstallment->update([
                'status'  => 'pending',
                'paid_at' => null,
                'paid_amount' => null,
            ]);

            AdditionalFee::query()
                ->where('student_fee_id', (int) $studentInstallment->student_fee_id)
                ->where('status', 'paid')
                ->whereIn('fee_type', ['admission_late_fee', 'late_admission'])
                ->update([
                    'status' => 'pending',
                    'updated_at' => now(),
                ]);
        });

        $studentInstallment->loadMissing('studentFee');
        if ($studentInstallment->studentFee) {
            $this->recomputeStudentFeeStatus($studentInstallment->studentFee);
        }

        $studentInstallment->refresh();
        $newValue = $studentInstallment->only(['id', 'status', 'paid_amount', 'paid_at']);
        AuditLog::logAction('manual_payment_unmark', 'StudentInstallment', (int) $studentInstallment->id, $oldValue, $newValue);

        return back()->with('success', 'Installment marked as unpaid');
    }

    public function edit(StudentInstallment $studentInstallment)
    {
        if ($studentInstallment->status === 'paid') {
            return back()->with('error', 'Paid installments cannot be edited.');
        }

        $studentInstallment->pending_amount = max(0, (float) $studentInstallment->amount - (float) ($studentInstallment->paid_amount ?? 0));

        return view('admin.students.fees.installment-edit', [
            'installment' => $studentInstallment,
            'studentFee'  => $studentInstallment->studentFee,
        ]);
    }

    public function update(Request $request, StudentInstallment $studentInstallment)
    {
        if ($studentInstallment->status === 'paid') {
            return back()->with('error', 'Paid installments cannot be edited.');
        }

        $studentInstallment->loadMissing('studentFee.additionalFees');

        $data = $request->validate([
            'amount'   => 'required|numeric|min:1',
            'due_date' => 'required|date',
        ]);

        $allocatedOthers = (float) StudentInstallment::where('student_fee_id', $studentInstallment->student_fee_id)
            ->where('id', '!=', $studentInstallment->id)
            ->sum('amount');
        $totalFee = (float) $studentInstallment->studentFee->payableTotal($studentInstallment->studentFee->additionalFees);
        $newTotal = $allocatedOthers + (float) $data['amount'];
        if ($newTotal > $totalFee) {
            return back()->with('error', 'Installment total cannot exceed final payable fee.')->withInput();
        }

        $studentInstallment->update([
            'amount'   => $data['amount'],
            'due_date' => $data['due_date'],
        ]);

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
