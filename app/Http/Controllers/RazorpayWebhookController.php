<?php

namespace App\Http\Controllers;

use App\Models\AdditionalFee;
use App\Models\Payment;
use App\Models\ExamFormPayment;
use App\Models\ExamSubmission;
use App\Models\Enrollment;
use App\Models\StudentFee;
use App\Models\StudentInstallment;
use App\Models\Course;
use App\Models\ComputerInstallment;
use App\Models\ComputerRequest;
use App\Models\PaymentItem;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use App\Models\User;

class RazorpayWebhookController extends Controller
{
    public function handle(Request $request)
    {
        $payload = (string) $request->getContent();

        try {
            $rawLogPath = storage_path('logs/razorpay_raw.log');
            $line = '[' . now()->toDateTimeString() . '] ' . $payload . PHP_EOL;
            @file_put_contents($rawLogPath, $line, FILE_APPEND | LOCK_EX);
        } catch (\Throwable $e) {
            // Ignore raw logging failures.
        }

        Log::info('Razorpay webhook received', [
            'path' => $request->path(),
            'content_length' => (int) ($request->server('CONTENT_LENGTH') ?? 0),
            'has_signature_header' => $request->hasHeader('X-Razorpay-Signature'),
        ]);

        $signature = (string) $request->header('X-Razorpay-Signature', '');
        if ($signature === '') {
            Log::warning('Razorpay webhook signature header missing');
            return response()->json(['ok' => true], 200);
        }

        try {
            $data = json_decode($payload, true);
            if (!is_array($data)) {
                Log::warning('Razorpay webhook payload not valid JSON');
                return response()->json(['ok' => true], 200);
            }

            $paymentEntity = $data['payload']['payment']['entity'] ?? null;
            $razorpayOrderId = is_array($paymentEntity) ? (string) ($paymentEntity['order_id'] ?? '') : '';
            if ($razorpayOrderId === '') {
                Log::warning('Razorpay webhook missing order_id');
                return response()->json(['ok' => true], 200);
            }

            $paymentRow = Payment::query()
                ->where('razorpay_order_id', $razorpayOrderId)
                ->select(['id', 'admin_id'])
                ->first();

            $examPaymentRow = null;
            if (!$paymentRow) {
                $examPaymentRow = ExamFormPayment::query()
                    ->where('razorpay_order_id', $razorpayOrderId)
                    ->select(['id', 'admin_id'])
                    ->first();
            }

            $adminId = (int) (($paymentRow?->admin_id ?? 0) ?: ($examPaymentRow?->admin_id ?? 0));
            if ($adminId <= 0) {
                Log::warning('Razorpay webhook order_id not mapped to an admin', [
                    'razorpay_order_id' => $razorpayOrderId,
                ]);
                return response()->json(['ok' => true], 200);
            }

            $admin = User::query()->select(['id', 'role', 'razorpay_webhook_secret'])->find($adminId);
            if (!$admin || ($admin->role ?? null) !== 'admin' || !$admin->razorpay_webhook_secret) {
                Log::warning('Razorpay webhook admin missing webhook secret', [
                    'admin_id' => $adminId,
                    'razorpay_order_id' => $razorpayOrderId,
                ]);
                return response()->json(['ok' => true], 200);
            }

            try {
                $secret = Crypt::decryptString((string) $admin->razorpay_webhook_secret);
            } catch (\Throwable $e) {
                Log::warning('Razorpay webhook secret decrypt failed', [
                    'admin_id' => $adminId,
                ]);
                return response()->json(['ok' => true], 200);
            }

            $expected = hash_hmac('sha256', $payload, $secret);
            if (!hash_equals($expected, $signature)) {
                Log::warning('Razorpay webhook signature verification failed (admin scoped)', [
                    'admin_id' => $adminId,
                    'razorpay_order_id' => $razorpayOrderId,
                ]);
                return response()->json(['ok' => true], 200);
            }

            $event = $data['event'] ?? null;
            if (!in_array($event, ['payment.captured', 'payment.authorized'], true)) {
                Log::info('Razorpay webhook ignored (event mismatch)', [
                    'event' => $event,
                    'admin_id' => $adminId,
                ]);
                return response()->json(['ok' => true], 200);
            }

            $response = $this->handlePaymentCaptured($data, $adminId);
            return $response;
        } catch (\Throwable $e) {
            Log::error('Razorpay webhook unexpected failure', [
                'error' => $e->getMessage(),
                'admin_id' => $adminId ?? null,
            ]);
            return response()->json(['ok' => true], 200);
        }
    }

    private function handlePaymentCaptured(array $data, int $adminId)
    {
        $payment = $data['payload']['payment']['entity'] ?? null;
        if (!$payment) {
            return response()->json(['ok' => true], 200);
        }

        $razorpayPaymentId = (string) ($payment['id'] ?? '');
        $razorpayOrderId = (string) ($payment['order_id'] ?? '');
        $amountPaise = (int) ($payment['amount'] ?? 0);
        $currency = (string) ($payment['currency'] ?? '');
        $status = (string) ($payment['status'] ?? '');

        if ($razorpayPaymentId === '' || $razorpayOrderId === '') {
            return response()->json(['ok' => true], 200);
        }

        Log::info('Razorpay payment.captured received', [
            'admin_id' => $adminId,
            'razorpay_payment_id' => $razorpayPaymentId,
            'razorpay_order_id' => $razorpayOrderId,
            'status' => $status,
            'currency' => $currency,
            'amount_paise' => $amountPaise,
        ]);

        if (!in_array($status, ['captured', 'authorized'], true)) {
            return response()->json(['ok' => true], 200);
        }

        if ($currency !== 'INR') {
            return response()->json(['ok' => true], 200);
        }

        if ($amountPaise <= 0) {
            return response()->json(['ok' => true], 200);
        }

        $amount = round($amountPaise / 100, 2);

        $existingPayment = Payment::where('razorpay_payment_id', $razorpayPaymentId)
            ->where('razorpay_order_id', $razorpayOrderId)
            ->first();
        $existingExamPayment = ExamFormPayment::where('razorpay_payment_id', $razorpayPaymentId)
            ->where('razorpay_order_id', $razorpayOrderId)
            ->first();
        if ($existingPayment || $existingExamPayment) {
            Log::info('Duplicate webhook ignored (razorpay_payment_id exists)', [
                'razorpay_payment_id' => $razorpayPaymentId,
                'razorpay_order_id' => $razorpayOrderId,
                'existing_payment_id' => $existingPayment?->id,
                'existing_exam_payment_id' => $existingExamPayment?->id,
            ]);
            return response()->json(['ok' => true], 200);
        }

        try {
            DB::transaction(function () use ($adminId, $razorpayPaymentId, $razorpayOrderId, $amount, $payment) {
                $paidAt = now();

                $paymentsForOrder = Payment::where('razorpay_order_id', $razorpayOrderId)
                    ->where('admin_id', (int) $adminId)
                    ->lockForUpdate()
                    ->get();

                if ($paymentsForOrder->isEmpty()) {
                    $examPaymentForOrder = ExamFormPayment::where('razorpay_order_id', $razorpayOrderId)
                        ->where('admin_id', (int) $adminId)
                        ->lockForUpdate()
                        ->first();

                    if (!$examPaymentForOrder) {
                        Log::warning('Razorpay webhook order_id not found in payments table', [
                            'admin_id' => $adminId,
                            'razorpay_order_id' => $razorpayOrderId,
                        ]);
                        return;
                    }

                    if ((string) ($examPaymentForOrder->razorpay_payment_id ?? '') === $razorpayPaymentId) {
                        Log::info('Duplicate webhook ignored (same razorpay_payment_id already stored for exam order)', [
                            'admin_id' => $adminId,
                            'razorpay_order_id' => $razorpayOrderId,
                            'exam_payment_id' => (int) $examPaymentForOrder->id,
                        ]);
                        return;
                    }

                    $submission = ExamSubmission::where('id', (int) $examPaymentForOrder->exam_submission_id)
                        ->lockForUpdate()
                        ->first();

                    if (!$submission) {
                        Log::warning('Razorpay webhook exam submission not found', [
                            'admin_id' => $adminId,
                            'exam_submission_id' => (int) $examPaymentForOrder->exam_submission_id,
                            'razorpay_order_id' => $razorpayOrderId,
                        ]);
                        return;
                    }

                    $examPaymentForOrder->update([
                        'amount' => (int) round($amount),
                        'paid_at' => $paidAt,
                        'razorpay_payment_id' => $razorpayPaymentId,
                        'status' => 'success',
                    ]);

                    if ((string) ($submission->status ?? '') === 'payment_pending') {
                        $submission->update([
                            'status' => 'under_review',
                            'credentials_released' => false,
                        ]);
                    }

                    Log::info('Razorpay exam form payment captured processed', [
                        'admin_id' => $adminId,
                        'exam_submission_id' => (int) $submission->id,
                        'razorpay_payment_id' => $razorpayPaymentId,
                    ]);

                    return;
                }

                $alreadyCapturedForOrder = $paymentsForOrder->contains(function ($row) use ($razorpayPaymentId) {
                    return (string) ($row->razorpay_payment_id ?? '') === $razorpayPaymentId
                        && (string) ($row->status ?? '') === 'success';
                });

                if ($alreadyCapturedForOrder) {
                    Log::info('Duplicate webhook ignored (same razorpay_payment_id already stored for order)', [
                        'admin_id' => $adminId,
                        'razorpay_order_id' => $razorpayOrderId,
                        'payment_id' => (int) ($paymentsForOrder->first()->id ?? 0),
                    ]);
                    return;
                }

                $paymentIds = $paymentsForOrder
                    ->pluck('id')
                    ->map(fn ($id) => (int) $id)
                    ->filter(fn ($id) => $id > 0)
                    ->values();

                $paymentItems = collect();
                if ($paymentIds->isNotEmpty()) {
                    $paymentItems = PaymentItem::query()
                        ->whereIn('payment_id', $paymentIds->all())
                        ->lockForUpdate()
                        ->get();
                }

                if ($paymentItems->isNotEmpty()) {
                    $notes = is_array($payment['notes'] ?? null) ? $payment['notes'] : [];
                    $purpose = (string) ($notes['purpose'] ?? '');

                    foreach ($paymentItems as $item) {
                        $type = (string) ($item->type ?? '');
                        $referenceId = (int) ($item->reference_id ?? 0);

                        if ($type === 'course' && $referenceId > 0) {
                            $installment = StudentInstallment::query()
                                ->where('id', $referenceId)
                                ->lockForUpdate()
                                ->first();

                            if ($installment && (string) ($installment->status ?? '') === 'pending') {
                                $installment->update([
                                    'paid_amount' => round((float) ($item->amount ?? 0), 2),
                                    'status' => 'paid',
                                    'paid_at' => $paidAt,
                                ]);
                            }

                            if ($installment) {
                                $studentFee = StudentFee::query()
                                    ->where('id', (int) ($installment->student_fee_id ?? 0))
                                    ->lockForUpdate()
                                    ->first();

                                if ($studentFee) {
                                    $enrollment = Enrollment::query()
                                        ->where('id', (int) ($studentFee->enrollment_id ?? 0))
                                        ->lockForUpdate()
                                        ->first();

                                    if ($enrollment && ($enrollment->status ?? null) !== 'enrolled') {
                                        $days = 365;
                                        $course = Course::select(['id', 'duration_months'])->find((int) ($enrollment->course_id ?? 0));
                                        if ($course) {
                                            $days = max(1, (int) ($course->duration_months ?? 365));
                                        }

                                        $enrollment->forceFill([
                                            'status' => 'enrolled',
                                            'access_expires_at' => $paidAt->copy()->addDays($days),
                                        ])->save();
                                    }

                                    if (($studentFee->status ?? null) === 'pending') {
                                        $studentFee->update(['status' => 'active']);
                                    }

                                    $paidTotal = StudentInstallment::where('student_fee_id', (int) $studentFee->id)
                                        ->where('status', 'paid')
                                        ->lockForUpdate()
                                        ->get()
                                        ->sum(function ($i) {
                                            return (float) ($i->paid_amount ?? $i->amount ?? 0);
                                        });

                                    $totalFee = (float) ($studentFee->total_fee ?? 0)
                                        + (float) AdditionalFee::where('student_fee_id', (int) $studentFee->id)
                                            ->lockForUpdate()
                                            ->sum('amount');

                                    if ($totalFee > 0.00001 && $paidTotal >= $totalFee - 0.01 && ($studentFee->status ?? null) !== 'completed') {
                                        $studentFee->update(['status' => 'completed']);
                                    }
                                }
                            }

                            continue;
                        }

                        if ($type !== 'computer' || $referenceId <= 0) {
                            continue;
                        }

                        if ($purpose === 'computer_deposit') {
                            $requestRow = ComputerRequest::query()
                                ->where('id', $referenceId)
                                ->lockForUpdate()
                                ->first();

                            if ($requestRow && !(bool) ($requestRow->deposit_paid ?? false)) {
                                $requestRow->update([
                                    'deposit_paid' => true,
                                ]);
                            }

                            continue;
                        }

                        $computerInstallment = ComputerInstallment::query()
                            ->where('id', $referenceId)
                            ->lockForUpdate()
                            ->first();

                        if ($computerInstallment && (string) ($computerInstallment->status ?? '') === 'pending') {
                            $computerInstallment->update([
                                'status' => 'paid',
                                'paid_at' => $paidAt,
                            ]);
                        }
                    }

                    foreach ($paymentsForOrder as $paymentRow) {
                        $paymentRow->update([
                            'paid_at' => $paidAt,
                            'razorpay_payment_id' => $razorpayPaymentId,
                            'status' => 'success',
                        ]);
                    }

                    Log::info('Razorpay payment_items order captured processed', [
                        'admin_id' => $adminId,
                        'razorpay_order_id' => $razorpayOrderId,
                        'razorpay_payment_id' => $razorpayPaymentId,
                        'payment_ids' => $paymentIds->all(),
                        'payment_item_ids' => $paymentItems->pluck('id')->map(fn ($id) => (int) $id)->values()->all(),
                    ]);

                    return;
                }

                $coursePayment = $paymentsForOrder->first(function ($row) {
                    return (int) ($row->installment_id ?? 0) > 0;
                });

                if ($coursePayment) {
                    $installment = StudentInstallment::where('id', (int) $coursePayment->installment_id)
                        ->lockForUpdate()
                        ->first();

                    if (!$installment) {
                        Log::warning('Razorpay webhook installment not found', [
                            'admin_id' => $adminId,
                            'installment_id' => (int) $coursePayment->installment_id,
                            'razorpay_order_id' => $razorpayOrderId,
                        ]);
                        return;
                    }

                    if ((string) ($installment->status ?? '') !== 'pending') {
                        Log::info('Razorpay webhook installment already settled; skipping', [
                            'admin_id' => $adminId,
                            'installment_id' => (int) $installment->id,
                            'status' => (string) ($installment->status ?? ''),
                        ]);
                    } else {
                        if ($installment->admin_id !== null && (int) $installment->admin_id !== (int) $adminId) {
                            Log::warning('Razorpay webhook installment admin_id mismatch', [
                                'expected_admin_id' => $adminId,
                                'actual_admin_id' => (int) $installment->admin_id,
                                'installment_id' => (int) $installment->id,
                                'razorpay_order_id' => $razorpayOrderId,
                            ]);
                            return;
                        }

                        if ($installment->admin_id === null) {
                            $installment->admin_id = (int) $adminId;
                            $installment->save();
                        }

                        $studentFee = StudentFee::where('id', (int) $installment->student_fee_id)
                            ->lockForUpdate()
                            ->first();

                        if (!$studentFee) {
                            Log::warning('Razorpay webhook studentFee not found', [
                                'admin_id' => $adminId,
                                'student_fee_id' => (int) $installment->student_fee_id,
                                'razorpay_order_id' => $razorpayOrderId,
                            ]);
                            return;
                        }

                        $enrollment = Enrollment::where('id', (int) $studentFee->enrollment_id)
                            ->lockForUpdate()
                            ->first();

                        if ($enrollment && ($enrollment->status ?? null) !== 'enrolled') {
                            $days = 365;
                            $course = Course::select(['id', 'duration_months'])->find((int) ($enrollment->course_id ?? 0));
                            if ($course) {
                                $days = max(1, (int) ($course->duration_months ?? 365));
                            }

                            $enrollment->forceFill([
                                'status' => 'enrolled',
                                'access_expires_at' => $paidAt->copy()->addDays($days),
                            ])->save();
                        }

                        $coursePaymentAmount = round((float) ($coursePayment->amount ?? 0), 2);
                        $installment->update([
                            'paid_amount' => $coursePaymentAmount > 0 ? $coursePaymentAmount : $amount,
                            'status' => 'paid',
                            'paid_at' => $paidAt,
                        ]);

                        if (($studentFee->status ?? null) === 'pending') {
                            $studentFee->update(['status' => 'active']);
                        }

                        $paidTotal = StudentInstallment::where('student_fee_id', (int) $studentFee->id)
                            ->where('status', 'paid')
                            ->lockForUpdate()
                            ->get()
                            ->sum(function ($i) {
                                return (float) ($i->paid_amount ?? $i->amount ?? 0);
                            });

                        $totalFee = (float) ($studentFee->total_fee ?? 0)
                            + (float) AdditionalFee::where('student_fee_id', (int) $studentFee->id)
                                ->lockForUpdate()
                                ->sum('amount');

                        if ($totalFee > 0.00001 && $paidTotal >= $totalFee - 0.01 && ($studentFee->status ?? null) !== 'completed') {
                            $studentFee->update(['status' => 'completed']);
                        }
                    }

                    $coursePayment->update([
                        'paid_at' => $paidAt,
                        'razorpay_payment_id' => $razorpayPaymentId,
                        'status' => 'success',
                    ]);
                }

                foreach ($paymentsForOrder as $paymentRow) {
                    if ((string) ($paymentRow->status ?? '') === 'success') {
                        continue;
                    }

                    $paymentRow->update([
                        'paid_at' => $paidAt,
                        'razorpay_payment_id' => $razorpayPaymentId,
                        'status' => 'success',
                    ]);
                }

                Log::info('Razorpay legacy order settlement processed (course-only fallback)', [
                    'admin_id' => $adminId,
                    'razorpay_order_id' => $razorpayOrderId,
                    'course_payment_id' => (int) ($coursePayment->id ?? 0),
                    'payment_ids' => $paymentsForOrder->pluck('id')->map(fn ($v) => (int) $v)->values()->all(),
                    'razorpay_payment_id' => $razorpayPaymentId,
                ]);

                return;
            }, 3);
        } catch (\Throwable $e) {
            Log::error('Razorpay webhook processing failed', [
                'error' => $e->getMessage(),
                'admin_id' => $adminId,
                'trace' => $e->getTraceAsString(),
            ]);
        }

        return response()->json(['ok' => true], 200);
    }
}
