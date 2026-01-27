<?php

namespace App\Http\Controllers\Student;

use App\Http\Controllers\Controller;
use App\Models\Enrollment;
use App\Models\StudentInstallment;
use App\Models\LateFee;
use App\Models\Payment;
use App\Models\RazorpaySetting;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Crypt;
use Razorpay\Api\Api;

class PaymentController extends Controller
{
    public function pay(StudentInstallment $installment)
    {
        if (!Auth::user()->isStudent()) {
            abort(403, 'Only students can make payments.');
        }

        $installment->load('studentFee.enrollment.user', 'studentFee.enrollment.course', 'studentFee.installments');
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

        $nextPending = $pendingInstallments->values()->first();

        if (!$nextPending || $nextPending->id !== $installment->id) {
            abort(403, 'You can only pay the next pending installment in sequence.');
        }

        $settings = RazorpaySetting::getSettings();
        if (!$settings) {
            return back()->with('error', 'Payment gateway not configured.');
        }

        $isLastInstallment = $installment->installment_no === $studentFee->installments->max('installment_no');
        $lateFee = null;
        $lateFeeAmount = 0;

        if ($isLastInstallment) {
            $previousInstallments = $studentFee->installments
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
                    'course_id' => $studentFee->enrollment->course_id,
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
