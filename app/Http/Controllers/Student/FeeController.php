<?php

namespace App\Http\Controllers\Student;

use App\Http\Controllers\Controller;
use App\Models\ComputerRequest;
use App\Models\Enrollment;
use App\Models\Payment;
use Illuminate\Http\RedirectResponse;
use App\Services\LateFeeCalculatorService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class FeeController extends Controller
{
    public function index(Request $request, LateFeeCalculatorService $lateFeeCalculator)
    {
        if (!Auth::user()->isStudent()) {
            abort(403, 'Only students can access this page.');
        }

        if ((string) $request->query('payment') === 'success') {
            return redirect()->route('student.dashboard')
                ->with('success', 'Payment successful.');
        }

        $enrollments = Enrollment::where('user_id', Auth::id())
            ->with(['course:id,title,admission_fee', 'studentFee.installments', 'studentFee.additionalFees'])
            ->orderBy('id')
            ->get();

        foreach ($enrollments as $enrollment) {
            $fee = $enrollment->studentFee;
            if (!$fee || !$fee->installments) {
                continue;
            }
            $installments = $fee->installments;
            $courseId = (int) $enrollment->course_id;
            $plan = $lateFeeCalculator->getActivePlan($courseId);
            foreach ($installments as $inst) {
                $display = $lateFeeCalculator->getDisplayData($inst, $installments, $plan, $courseId);
                $inst->days_late = $display['days_late'];
                $inst->total_days_late = $display['total_days_late'];
                $inst->slab_label = $display['slab_label'];
                $inst->late_fee_display = $display;
            }
        }

        $recentPayments = Payment::where('user_id', Auth::id())
            ->orderByDesc('paid_at')
            ->limit(5)
            ->get();

        $computerFeeCard = null;
        $computerRequest = ComputerRequest::query()
            ->where('student_id', (int) Auth::id())
            ->whereIn('status', ['pending', 'approved', 'issued', 'delivered', 'return_requested', 'return_approved', 'returned'])
            ->with(['product.course:id,title', 'installments'])
            ->orderByDesc('id')
            ->first();

        if ($computerRequest) {
            $installments = collect($computerRequest->installments ?? [])
                ->sortBy(function ($row) {
                    return str_pad((string) ((int) ($row->installment_number ?? 0)), 6, '0', STR_PAD_LEFT)
                        . '_'
                        . str_pad((string) ((int) ($row->id ?? 0)), 10, '0', STR_PAD_LEFT);
                })
                ->values()
                ->map(function ($row) {
                    $status = (string) ($row->status ?? 'pending');
                    $dueState = method_exists($row, 'dueState') ? (string) $row->dueState() : 'unknown';
                    $statusLabel = $status === 'paid'
                        ? 'Paid'
                        : ($dueState === 'overdue' ? 'Overdue' : ($dueState === 'due_today' ? 'Due Today' : 'Pending'));

                    return (object) [
                        'id' => (int) ($row->id ?? 0),
                        'installment_number' => (int) ($row->installment_number ?? 0),
                        'amount' => round((float) ($row->amount ?? 0), 2),
                        'status' => $status,
                        'status_label' => $statusLabel,
                        'due_date' => $row->due_date,
                        'paid_at' => $row->paid_at,
                    ];
                });

            $computerFeeCard = (object) [
                'request_id' => (int) ($computerRequest->id ?? 0),
                'course_title' => (string) ($computerRequest->product?->course?->title ?? 'N/A'),
                'status' => (string) ($computerRequest->status ?? 'pending'),
                'pending_amount' => round((float) $installments
                    ->filter(fn ($row) => (string) ($row->status ?? '') === 'pending')
                    ->sum('amount'), 2),
                'pending_installments' => (int) $installments
                    ->filter(fn ($row) => (string) ($row->status ?? '') === 'pending')
                    ->count(),
                'next_pending_installment' => $installments
                    ->first(fn ($row) => (string) ($row->status ?? '') === 'pending'),
                'installments' => $installments,
            ];
        }

        return view('student.fees.index', [
            'enrollments'    => $enrollments,
            'recentPayments' => $recentPayments,
            'computerFeeCard' => $computerFeeCard,
        ]);
    }

    public function removeUnenrolled(Enrollment $enrollment): RedirectResponse
    {
        if ((int) $enrollment->user_id !== (int) Auth::id()) {
            abort(403);
        }

        if ((string) ($enrollment->status ?? '') !== 'pending') {
            return redirect()->route('student.fees.index')
                ->with('error', 'Only pending (not enrolled) fee cards can be removed.');
        }

        $studentFee = $enrollment->studentFee;
        if (!$studentFee) {
            $enrollment->delete();

            return redirect()->route('student.fees.index')
                ->with('success', 'Fee card removed successfully.');
        }

        $installmentIds = $studentFee->installments()->pluck('id');
        $hasPaidInstallment = $studentFee->installments()->where('status', 'paid')->exists();
        $hasAnyPayment = $installmentIds->isNotEmpty()
            ? Payment::whereIn('installment_id', $installmentIds)->exists()
            : false;

        if ($hasPaidInstallment || $hasAnyPayment) {
            return redirect()->route('student.fees.index')
                ->with('error', 'This fee card cannot be removed after payment activity.');
        }

        DB::transaction(function () use ($enrollment) {
            $enrollment->delete();
        });

        return redirect()->route('student.fees.index')
            ->with('success', 'Fee card removed successfully.');
    }
}
