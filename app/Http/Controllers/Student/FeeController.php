<?php

namespace App\Http\Controllers\Student;

use App\Http\Controllers\Controller;
use App\Models\Enrollment;
use App\Models\Installment;
use App\Models\LateFee;
use App\Models\Payment;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class FeeController extends Controller
{
    public function index()
    {
        $enrollments = Enrollment::where('user_id', Auth::id())
            ->where('status', 'enrolled')
            ->with(['course.fee.installments.lateFee'])
            ->get();

        $feeData = [];
        foreach ($enrollments as $enrollment) {
            $course = $enrollment->course;
            if ($course->fee) {
                $installments = $course->fee->installments;
                $paidInstallments = Payment::where('user_id', Auth::id())
                    ->whereIn('installment_id', $installments->pluck('id'))
                    ->pluck('installment_id')
                    ->toArray();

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

                $lastInstallmentNo = $installments->max('installment_no');
                $allPreviousPaid = true;
                $lateFee = null;

                if ($nextPending && $nextPending->installment_no === $lastInstallmentNo) {
                    $previousInstallments = $installments
                        ->where('installment_no', '<', $lastInstallmentNo)
                        ->pluck('id')
                        ->toArray();

                    $allPreviousPaid = empty(array_diff($previousInstallments, $paidInstallments));

                    if ($allPreviousPaid && $nextPending->isOverdue()) {
                        $lateFee = LateFee::where('installment_id', $nextPending->id)->first();
                    }
                }

                $feeData[] = [
                    'course' => $course,
                    'fee' => $course->fee,
                    'installments' => $installments,
                    'paidInstallments' => $paidInstallments,
                    'nextPending' => $nextPending,
                    'hasOverdue' => $hasOverdue,
                    'lateFee' => $lateFee,
                ];
            }
        }

        return view('student.fees.index', compact('feeData'));
    }

    public function pay(Installment $installment)
    {
        $enrollment = Enrollment::where('user_id', Auth::id())
            ->where('course_id', $installment->fee->course_id)
            ->where('status', 'enrolled')
            ->first();

        if (!$enrollment) {
            abort(403, 'You are not enrolled in this course.');
        }

        if ($installment->status === 'paid') {
            return back()->with('error', 'Installment already paid.');
        }

        $paidInstallments = Payment::where('user_id', Auth::id())
            ->where('installment_id', $installment->fee->installments->pluck('id'))
            ->pluck('installment_id')
            ->toArray();

        $pendingInstallments = $installment->fee->installments
            ->where('status', 'pending')
            ->whereNotIn('id', $paidInstallments)
            ->sortBy('installment_no');

        $nextPending = $pendingInstallments->first();

        if (!$nextPending || $nextPending->id !== $installment->id) {
            return back()->with('error', 'You can only pay the next pending installment.');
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
