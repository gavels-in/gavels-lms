<?php

namespace App\Http\Controllers\Student;

use App\Http\Controllers\Controller;
use App\Models\Enrollment;
use App\Models\StudentFee;
use App\Models\StudentInstallment;
use App\Models\Payment;
use App\Services\InstallmentPaymentService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class FeeController extends Controller
{
    public function index(InstallmentPaymentService $paymentService)
    {
        if (!Auth::user()->isStudent()) {
            abort(403, 'Only students can access this page.');
        }

        $enrollments = Enrollment::where('user_id', Auth::id())
            ->where('status', 'enrolled')
            ->with(['course.fee', 'studentFee.installments'])
            ->get();

        $enrollmentIds = $enrollments->pluck('id')->unique();
        $studentFees = StudentFee::whereIn('enrollment_id', $enrollmentIds)
            ->with('installments')
            ->get()
            ->keyBy('enrollment_id');

        $allInstallmentIds = $studentFees->pluck('installments')->flatten()->pluck('id')->unique();
        $allPayments = Payment::where('user_id', Auth::id())
            ->whereIn('installment_id', $allInstallmentIds)
            ->get()
            ->groupBy('installment_id');

        $feeData = [];
        foreach ($enrollments as $enrollment) {
            $studentFee = $studentFees->get($enrollment->id);

            if ($studentFee && $studentFee->installments->isNotEmpty()) {
                $installments = $studentFee->installments;
                
                $paidInstallments = $installments->filter(function ($installment) use ($allPayments) {
                    return $allPayments->has($installment->id);
                })->pluck('id')->toArray();

                $nextPending = $installments
                    ->where('status', 'pending')
                    ->whereNotIn('id', $paidInstallments)
                    ->sortBy('installment_no')
                    ->values()
                    ->first();

                $hasOverdue = $installments
                    ->where('status', 'pending')
                    ->whereNotIn('id', $paidInstallments)
                    ->filter(function ($installment) {
                        return $installment->isOverdue();
                    })
                    ->isNotEmpty();

                $pending = $installments->where('status', 'pending')->values();
                $remainingInstallments = $pending->count();

                $feeData[] = [
                    'course' => $enrollment->course,
                    'fee' => $enrollment->course->fee,
                    'studentFee' => $studentFee,
                    'installments' => $installments,
                    'paidInstallments' => $paidInstallments,
                    'nextPending' => $nextPending,
                    'hasOverdue' => $hasOverdue,
                    'remainingInstallments' => $remainingInstallments,
                ];
            }
        }

        return view('student.fees.index', compact('feeData'));
    }


    public function pay(StudentInstallment $installment)
    {
        if (!Auth::user()->isStudent()) {
            abort(403, 'Only students can make payments.');
        }

        $installment->load('studentFee.enrollment.user', 'studentFee.installments');
        $studentFee = $installment->studentFee;
        
        if (!$studentFee) {
            abort(404, 'Installment not found.');
        }

        if ($studentFee->enrollment->user_id !== Auth::id()) {
            abort(403, 'You do not have access to this installment.');
        }

        $existingPayment = Payment::where('user_id', Auth::id())
            ->where('installment_id', $installment->id)
            ->first();

        if ($existingPayment || $installment->status === 'paid') {
            abort(403, 'This installment has already been paid.');
        }

        $paidInstallments = Payment::where('user_id', Auth::id())
            ->whereIn('installment_id', $studentFee->installments->pluck('id'))
            ->pluck('installment_id')
            ->toArray();

        $pendingInstallments = $studentFee->installments
            ->where('status', 'pending')
            ->whereNotIn('id', $paidInstallments)
            ->sortBy('installment_no');

        $nextPending = $pendingInstallments->first();

        if (!$nextPending || $nextPending->id !== $installment->id) {
            abort(403, 'You can only pay the next pending installment in sequence.');
        }

        Payment::create([
            'user_id' => Auth::id(),
            'installment_id' => $installment->id,
            'amount' => $installment->amount,
        ]);

        $installment->update(['status' => 'paid']);

        return back()->with('success', 'Payment recorded successfully.');
    }
}
