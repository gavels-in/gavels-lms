<?php

namespace App\Http\Controllers\Student;

use App\Http\Controllers\Controller;
use App\Models\ComputerRequest;
use App\Models\PaymentItem;
use App\Models\Payment;
use App\Models\StudentInstallment;
use App\Services\LateFeeCalculatorService;
use App\Services\RazorpayService;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;

class PaymentController extends Controller
{
    public function pay(StudentInstallment $installment, LateFeeCalculatorService $lateFeeCalculator, RazorpayService $razorpay)
    {
        $user = Auth::user();
        if (!$user || !$user->isStudent()) {
            abort(403, 'Only students can make payments.');
        }

        $installment->load('studentFee.enrollment.user', 'studentFee.enrollment.course', 'studentFee.installments');
        $studentFee = $installment->studentFee;

        if (!$studentFee) {
            abort(404, 'Installment not found.');
        }

        if ((int) ($studentFee->enrollment->user_id ?? 0) !== (int) Auth::id()) {
            abort(403, 'You do not have access to this installment.');
        }

        $courseInstallment = StudentInstallment::where('student_fee_id', (int) $studentFee->id)
            ->where('status', 'pending')
            ->orderBy('installment_no', 'asc')
            ->orderBy('id', 'asc')
            ->first();

        if (!$courseInstallment) {
            return back()->with('error', 'No pending installment available for payment.');
        }

        if ((int) ($installment->id ?? 0) !== (int) ($courseInstallment->id ?? 0)) {
            return back()->with('error', 'Installments must be paid in sequence. Please pay earlier installment first.');
        }

        if ((string) ($courseInstallment->status ?? '') !== 'pending') {
            return back()->with('error', 'Selected course installment is already paid.');
        }

        $allInstallments = $studentFee->installments ?? collect();
        $courseId = (int) ($studentFee->enrollment->course_id ?? 0) ?: null;
        $courseBaseAmount = round((float) ($courseInstallment->base_amount ?? $courseInstallment->amount ?? 0), 2);
        $coursePayable = (float) $lateFeeCalculator->getPayable($courseInstallment, $allInstallments, null, $courseId);
        $courseLateFee = round(max(0, $coursePayable - $courseBaseAmount), 2);
        $computerInstallment = null;
        $computerPayable = 0.0;

        $eligibleComputerRequest = ComputerRequest::query()
            ->where('student_id', (int) Auth::id())
            ->whereIn('status', ['issued', 'delivered', 'return_requested', 'return_approved'])
            ->whereHas('installments', function ($q) {
                $q->where('status', 'pending');
            })
            ->with('installments')
            ->orderByDesc('id')
            ->first();

        if ($eligibleComputerRequest) {
            $computerInstallment = collect($eligibleComputerRequest->installments ?? [])
                ->where('status', 'pending')
                ->sortBy(function ($row) {
                    return str_pad((string) ((int) ($row->installment_number ?? 0)), 6, '0', STR_PAD_LEFT)
                        . '_'
                        . str_pad((string) ((int) ($row->id ?? 0)), 10, '0', STR_PAD_LEFT);
                })
                ->first();

            $computerPayable = round((float) ($computerInstallment->amount ?? 0), 2);
        }

        $finalPayable = round($coursePayable + $computerPayable, 2);

        if ($finalPayable <= 0) {
            return back()->with('error', 'Installment amount is invalid.');
        }

        $course = $studentFee->enrollment->course;
        $adminId = (int) ($studentFee->enrollment->admin_id ?? 0);
        if ($adminId <= 0) {
            $adminId = (int) ($course?->created_by ?? 0);
        }
        if ($adminId <= 0) {
            $adminId = (int) ($user->admin_id ?? 0);
        }
        if ($adminId <= 0) {
            return back()->with('error', 'Payment gateway not configured.');
        }

        $instituteId = (int) ($user->institute_id ?? 0);
        if ($instituteId <= 0) {
            abort(403);
        }

        try {
            $creds = $razorpay->getCredentialsForAdminOrFail($adminId);
        } catch (\Throwable $e) {
            Log::error('Student course payment initiation failed', [
                'student_id' => (int) Auth::id(),
                'installment_id' => (int) ($courseInstallment->id ?? 0),
                'admin_id' => (int) $adminId,
                'error' => $e->getMessage(),
            ]);
            return back()->with('error', 'Payment gateway not configured.');
        }

        $totalAmount = (int) round($finalPayable * 100);

        try {
            $keyId = (string) $creds['key_id'];
            $api = $razorpay->apiForAdminOrFail($adminId);

            $orderData = [
                'receipt'  => 'INST_' . ((int) ($courseInstallment?->id ?? 0)) . '_' . Auth::id() . '_' . time(),
                'amount'   => $totalAmount,
                'currency' => 'INR',
                'notes'    => [
                    'user_id'         => Auth::id(),
                    'enrollment_id'   => (int) ($studentFee->enrollment->id ?? 0),
                    'course_id'       => (int) ($studentFee->enrollment->course_id ?? 0),
                    'installment_id'  => (int) ($courseInstallment?->id ?? 0),
                    'computer_installment_id' => (int) ($computerInstallment?->id ?? 0),
                    'admin_id'        => $adminId,
                    'purpose'         => 'course_installment',
                ],
            ];

            $razorpayOrder = $api->order->create($orderData);
            $orderId = (string) ($razorpayOrder['id'] ?? '');

            if ($courseInstallment) {
                $coursePayment = Payment::create([
                    'institute_id' => $instituteId,
                    'admin_id' => (int) $adminId,
                    'user_id' => (int) Auth::id(),
                    'installment_id' => (int) $courseInstallment->id,
                    'amount' => (float) $finalPayable,
                    'razorpay_order_id' => $orderId,
                    'status' => 'created',
                ]);

                PaymentItem::create([
                    'institute_id' => $instituteId,
                    'admin_id' => (int) $adminId,
                    'payment_id' => (int) $coursePayment->id,
                    'type' => 'course',
                    'reference_id' => (int) $courseInstallment->id,
                    'amount' => (float) $coursePayable,
                    'created_at' => now(),
                ]);

                if ($computerInstallment && $computerPayable > 0) {
                    PaymentItem::create([
                        'institute_id' => $instituteId,
                        'admin_id' => (int) $adminId,
                        'payment_id' => (int) $coursePayment->id,
                        'type' => 'computer',
                        'reference_id' => (int) $computerInstallment->id,
                        'amount' => (float) $computerPayable,
                        'created_at' => now(),
                    ]);
                }
            }

            return view('student.payment.razorpay', [
                'installment'     => $courseInstallment,
                'courseInstallment' => $courseInstallment,
                'course_base_amount' => $courseBaseAmount,
                'course_late_fee' => $courseLateFee,
                'course_payable'  => $coursePayable,
                'computerInstallment' => $computerInstallment,
                'computer_payable' => $computerPayable,
                'final_payable'   => $finalPayable,
                'razorpayOrderId' => $orderId,
                'keyId'           => $keyId,
                'user'            => $user,
            ]);
        } catch (\Exception $e) {
            Log::error('Student course payment initiation failed during order/create', [
                'student_id' => (int) Auth::id(),
                'installment_id' => (int) ($courseInstallment->id ?? 0),
                'admin_id' => (int) $adminId,
                'error' => $e->getMessage(),
            ]);
            return back()->with('error', 'Payment gateway not configured.');
        }
    }
}
