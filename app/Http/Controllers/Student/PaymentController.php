<?php

namespace App\Http\Controllers\Student;

use App\Http\Controllers\Controller;
use App\Models\RazorpaySetting;
use App\Models\StudentInstallment;
use App\Services\InstallmentPaymentService;
use App\Services\LateFeeService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Crypt;
use Razorpay\Api\Api;

class PaymentController extends Controller
{
    public function pay(StudentInstallment $installment, InstallmentPaymentService $paymentService)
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

        if ($installment->status === 'paid') {
            abort(403, 'This installment has already been paid.');
        }

        if (!$paymentService->canPayInstallment($installment)) {
            abort(403, $paymentService->getSequentialBlockMessage());
        }

        $settings = RazorpaySetting::getSettings();
        if (!$settings) {
            return back()->with('error', 'Payment gateway not configured.');
        }

        // Late fee ADDED HERE ONLY (Pay Now). Mode B: total late fee only when this is last unpaid installment; 0 for earlier. No breakdown shown to student.
        $payableAmount = LateFeeService::payableAmountForInstallment($installment);
        $totalAmount = (float) $payableAmount * 100;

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
                'totalAmount' => $payableAmount,
                'razorpayOrderId' => $razorpayOrder['id'],
                'keyId' => $settings->key_id,
                'user' => Auth::user(),
            ]);
        } catch (\Exception $e) {
            return back()->with('error', 'Payment gateway error: ' . $e->getMessage());
        }
    }

}
