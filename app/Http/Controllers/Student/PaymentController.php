<?php

namespace App\Http\Controllers\Student;

use App\Http\Controllers\Controller;
use App\Models\Payment;
use App\Models\RazorpaySetting;
use App\Models\StudentInstallment;
use App\Services\LateFeeCalculatorService;
use App\Services\RazorpayService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Razorpay\Api\Api;

class PaymentController extends Controller
{
    public function pay(StudentInstallment $installment, LateFeeCalculatorService $lateFeeCalculator, RazorpayService $razorpay)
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

        if ($installment->status !== 'pending') {
            abort(403, 'This installment is not pending.');
        }

        // Admin unpaid → student re-payment allowed

        $earliestPending = StudentInstallment::where('fee_id', $installment->fee_id)
            ->where('status', 'pending')
            ->orderBy('installment_no', 'asc')
            ->first();
        if ($earliestPending !== null && (int) $installment->id !== (int) $earliestPending->id) {
            abort(403, 'Installments must be paid in sequence. Please pay earlier installment first.');
        }

        $allInstallments = $installment->studentFee->installments ?? collect();
        $courseId = (int) ($studentFee->enrollment->course_id ?? 0) ?: null;
        $finalPayable = $lateFeeCalculator->getPayable($installment, $allInstallments, null, $courseId);

        $course = $studentFee->enrollment->course;
        $adminId = (int) ($course?->created_by ?? 0);
        if ($adminId <= 0) {
            return back()->with('error', 'Payment gateway not configured.');
        }

        try {
            $settings = $razorpay->getSettingsForAdminOrFail($adminId);
        } catch (\Throwable $e) {
            return back()->with('error', 'Payment gateway not configured.');
        }

        $totalAmount = (int) round($finalPayable * 100);

        try {
            $keyId = (string) $settings->key_id;
            $api = $razorpay->apiForAdminOrFail($adminId);

            $orderData = [
                'receipt'  => 'INST_' . $installment->id . '_' . Auth::id() . '_' . time(),
                'amount'   => $totalAmount,
                'currency' => 'INR',
                'notes'    => [
                    'user_id'         => Auth::id(),
                    'enrollment_id'   => $studentFee->enrollment->id,
                    'course_id'       => $studentFee->enrollment->course_id,
                    'installment_no'  => $installment->installment_no,
                    'admin_id'        => $adminId,
                ],
            ];

            $razorpayOrder = $api->order->create($orderData);

            return view('student.payment.razorpay', [
                'installment'     => $installment,
                'base_amount'     => (float) $installment->amount,
                'final_payable'   => $finalPayable,
                'razorpayOrderId' => $razorpayOrder['id'],
                'keyId'           => $keyId,
                'user'            => Auth::user(),
            ]);
        } catch (\Exception $e) {
            return back()->with('error', 'Payment gateway not configured.');
        }
    }
}
