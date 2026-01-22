<?php

namespace App\Http\Controllers\Student;

use App\Http\Controllers\Controller;
use App\Models\Enrollment;
use App\Models\Installment;
use App\Models\LateFee;
use App\Models\Payment;
use App\Models\RazorpaySetting;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Crypt;
use Razorpay\Api\Api;

class PaymentController extends Controller
{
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
            ->whereIn('installment_id', $installment->fee->installments->pluck('id'))
            ->pluck('installment_id')
            ->toArray();

        $pendingInstallments = $installment->fee->installments
            ->where('status', 'pending')
            ->whereNotIn('id', $paidInstallments)
            ->sortBy('installment_no');

        $nextPending = $pendingInstallments->values()->first();

        if (!$nextPending || $nextPending->id !== $installment->id) {
            return back()->with('error', 'You can only pay the next pending installment.');
        }

        $settings = RazorpaySetting::getSettings();
        if (!$settings) {
            return back()->with('error', 'Payment gateway not configured.');
        }

        $isLastInstallment = $installment->installment_no === $installment->fee->installments->max('installment_no');
        $lateFee = null;
        $lateFeeAmount = 0;

        if ($isLastInstallment) {
            $previousInstallments = $installment->fee->installments
                ->where('installment_no', '<', $installment->installment_no)
                ->pluck('id')
                ->toArray();

            $allPreviousPaid = empty(array_diff($previousInstallments, $paidInstallments));

            if ($allPreviousPaid && $installment->isOverdue()) {
                $lateFee = LateFee::where('installment_id', $installment->id)->first();
                if ($lateFee) {
                    $lateFeeAmount = $lateFee->late_amount;
                }
            }
        }

        $totalAmount = ($installment->amount + $lateFeeAmount) * 100;

        try {
            $keySecret = Crypt::decryptString($settings->key_secret);
            $api = new Api($settings->key_id, $keySecret);

            $orderData = [
                'receipt' => 'INST_' . $installment->id . '_' . Auth::id() . '_' . time(),
                'amount' => $totalAmount,
                'currency' => 'INR',
                'notes' => [
                    'installment_id' => $installment->id,
                    'user_id' => Auth::id(),
                    'course_id' => $installment->fee->course_id,
                ],
            ];

            $razorpayOrder = $api->order->create($orderData);

            return view('student.payment.razorpay', [
                'installment' => $installment,
                'lateFee' => $lateFee,
                'lateFeeAmount' => $lateFeeAmount,
                'totalAmount' => $totalAmount / 100,
                'razorpayOrderId' => $razorpayOrder['id'],
                'keyId' => $settings->key_id,
                'user' => Auth::user(),
            ]);
        } catch (\Exception $e) {
            return back()->with('error', 'Payment gateway error: ' . $e->getMessage());
        }
    }
}
