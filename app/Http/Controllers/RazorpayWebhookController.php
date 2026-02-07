<?php

namespace App\Http\Controllers;

use App\Models\Payment;
use App\Models\RazorpaySetting;
use App\Models\Enrollment;
use App\Models\StudentFee;
use App\Models\StudentInstallment;
use App\Services\LateFeeCalculatorService;
use App\Services\RazorpayService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Razorpay\Api\Api;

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

        $settings = $this->settingsForAdminOne();
        if (!$settings) {
            Log::warning('Razorpay webhook: admin_id=1 settings/webhook_secret missing');
            return response()->json(['ok' => true], 200);
        }

        if (!$this->verifySignature($payload, $signature, $settings)) {
            Log::warning('Razorpay webhook signature verification failed for admin_id=1', [
                'admin_id' => $settings->admin_id,
            ]);
            return response()->json(['ok' => true], 200);
        }

        try {
            $data = json_decode($payload, true);
            if (!is_array($data)) {
                Log::warning('Razorpay webhook payload not valid JSON');
                return response()->json(['ok' => true], 200);
            }

            $event = $data['event'] ?? null;
            if ($event !== 'payment.captured') {
                Log::info('Razorpay webhook ignored (event mismatch)', [
                    'event' => $event,
                    'admin_id' => $settings->admin_id,
                ]);
                return response()->json(['ok' => true], 200);
            }

            $response = $this->handlePaymentCaptured($data, $settings);
            return $response;
        } catch (\Throwable $e) {
            Log::error('Razorpay webhook unexpected failure', [
                'error' => $e->getMessage(),
                'admin_id' => $settings->admin_id,
            ]);
            return response()->json(['ok' => true], 200);
        }
    }

    private function settingsForAdminOne(): ?RazorpaySetting
    {
        return RazorpaySetting::where('admin_id', 1)->first();
    }

    private function verifySignature(string $payload, string $signature, RazorpaySetting $settings): bool
    {
        try {
            $secret = Crypt::decryptString((string) $settings->webhook_secret);
        } catch (\Throwable $e) {
            return false;
        }

        $expected = hash_hmac('sha256', $payload, $secret);
        return hash_equals($expected, $signature);
    }

    private function handlePaymentCaptured(array $data, RazorpaySetting $settings)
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
            'admin_id' => $settings->admin_id,
            'razorpay_payment_id' => $razorpayPaymentId,
            'razorpay_order_id' => $razorpayOrderId,
            'status' => $status,
            'currency' => $currency,
            'amount_paise' => $amountPaise,
        ]);

        if ($status !== 'captured') {
            return response()->json(['ok' => true], 200);
        }

        if ($currency !== 'INR') {
            return response()->json(['ok' => true], 200);
        }

        if ($amountPaise <= 0) {
            return response()->json(['ok' => true], 200);
        }

        $amount = round($amountPaise / 100, 2);

        $existingPayment = Payment::where('razorpay_payment_id', $razorpayPaymentId)->first();
        if ($existingPayment) {
            Log::info('Duplicate webhook ignored (razorpay_payment_id exists)', [
                'razorpay_payment_id' => $razorpayPaymentId,
                'razorpay_order_id' => $razorpayOrderId,
                'existing_payment_id' => $existingPayment->id,
            ]);
            return response()->json(['ok' => true], 200);
        }

        $order = $this->getRazorpayOrder($razorpayOrderId, $settings);
        if (!$order) {
            return response()->json(['ok' => true], 200);
        }

        $notes = $order['notes'] ?? [];
        $userId = $notes['user_id'] ?? null;
        $enrollmentIdFromNotes = $notes['enrollment_id'] ?? null;
        $courseIdFromNotes = $notes['course_id'] ?? null;
        $orderAdminId = $notes['admin_id'] ?? null;
        $installmentNoFromNotes = $notes['installment_no'] ?? null;

        if (!$userId || !$enrollmentIdFromNotes || !$courseIdFromNotes || !$installmentNoFromNotes) {
            Log::warning('Razorpay webhook invalid order notes (missing required identifiers)', [
                'razorpay_order_id' => $razorpayOrderId,
                'user_id' => $userId,
                'enrollment_id' => $enrollmentIdFromNotes,
                'course_id' => $courseIdFromNotes,
                'installment_no' => $installmentNoFromNotes,
            ]);
            return response()->json(['ok' => true], 200);
        }

        Log::info('Razorpay order notes resolved', [
            'admin_id' => $settings->admin_id,
            'user_id' => $userId,
            'course_id' => $courseIdFromNotes,
        ]);

        if ($orderAdminId !== null && (int) $orderAdminId !== (int) ($settings->admin_id ?? 0)) {
            Log::warning('Admin mismatch between signature-resolved settings and order notes', [
                'order_admin_id' => $orderAdminId,
                'settings_admin_id' => $settings->admin_id,
            ]);
            return response()->json(['ok' => true], 200);
        }

        try {
            DB::transaction(function () use ($settings, $userId, $enrollmentIdFromNotes, $courseIdFromNotes, $installmentNoFromNotes, $amount, $razorpayPaymentId, $razorpayOrderId) {
                $paidAt = now();

                $enrollment = Enrollment::where('id', (int) $enrollmentIdFromNotes)
                    ->where('user_id', (int) $userId)
                    ->where('course_id', (int) $courseIdFromNotes)
                    ->first();

                if (!$enrollment) {
                    Log::warning('Razorpay webhook: enrollment not found', [
                        'user_id' => (int) $userId,
                        'course_id' => (int) $courseIdFromNotes,
                        'razorpay_payment_id' => $razorpayPaymentId,
                    ]);
                    return;
                }

                $studentFee = StudentFee::where('enrollment_id', (int) $enrollment->id)->first();
                if (!$studentFee) {
                    Log::warning('Razorpay webhook: student fee not found', [
                        'enrollment_id' => (int) $enrollment->id,
                        'razorpay_payment_id' => $razorpayPaymentId,
                    ]);
                    return;
                }

                $installment = StudentInstallment::where('fee_id', (int) $studentFee->id)
                    ->where('installment_no', (int) $installmentNoFromNotes)
                    ->lockForUpdate()
                    ->first();

                if (!$installment) {
                    Log::warning('Razorpay webhook: installment not found for fee', [
                        'installment_no' => (int) $installmentNoFromNotes,
                        'fee_id' => (int) $studentFee->id,
                        'razorpay_payment_id' => $razorpayPaymentId,
                    ]);
                    return;
                }

                if (($installment->status ?? null) === 'paid') {
                    Log::info('Duplicate webhook ignored (installment already paid)', [
                        'installment_id' => (int) $installment->id,
                        'razorpay_payment_id' => $razorpayPaymentId,
                    ]);
                    return;
                }

                $paymentForInstallment = Payment::where('installment_id', (int) $installment->id)
                    ->lockForUpdate()
                    ->first();

                $existingByRzpPaymentId = Payment::where('razorpay_payment_id', $razorpayPaymentId)
                    ->lockForUpdate()
                    ->first();

                if ($existingByRzpPaymentId) {
                    Log::info('Duplicate webhook ignored inside transaction (razorpay_payment_id exists)', [
                        'razorpay_payment_id' => $razorpayPaymentId,
                        'existing_payment_id' => $existingByRzpPaymentId->id,
                    ]);
                    return;
                }

                $orderIdToStore = $razorpayOrderId;
                $orderAlreadyUsed = Payment::where('razorpay_order_id', $razorpayOrderId)->lockForUpdate()->exists();
                if ($orderAlreadyUsed) {
                    Log::warning('Razorpay webhook order_id already exists in payments; storing NULL to avoid unique conflict', [
                        'razorpay_order_id' => $razorpayOrderId,
                        'razorpay_payment_id' => $razorpayPaymentId,
                    ]);
                    $orderIdToStore = null;
                }

                if ($paymentForInstallment) {
                    if ((string) ($paymentForInstallment->razorpay_payment_id ?? '') === $razorpayPaymentId) {
                        Log::info('Duplicate webhook ignored (same razorpay_payment_id already stored for installment)', [
                            'installment_id' => (int) $installment->id,
                            'razorpay_payment_id' => $razorpayPaymentId,
                            'payment_id' => (int) $paymentForInstallment->id,
                        ]);
                        return;
                    }

                    $paymentForInstallment->update([
                        'admin_id' => $settings->admin_id,
                        'user_id' => (int) $userId,
                        'amount' => $amount,
                        'paid_at' => $paidAt,
                        'razorpay_payment_id' => $razorpayPaymentId,
                        'razorpay_order_id' => $orderIdToStore,
                        'status' => 'success',
                    ]);
                } else {
                    Payment::create([
                        'admin_id' => $settings->admin_id,
                        'user_id' => (int) $userId,
                        'installment_id' => (int) $installment->id,
                        'amount' => $amount,
                        'paid_at' => $paidAt,
                        'razorpay_payment_id' => $razorpayPaymentId,
                        'razorpay_order_id' => $orderIdToStore,
                        'status' => 'success',
                    ]);
                }

                $installment->update([
                    'paid_amount' => $amount,
                    'status' => 'paid',
                    'paid_at' => $paidAt,
                ]);

                $hasPending = StudentInstallment::where('fee_id', (int) $studentFee->id)
                    ->where('status', '!=', 'paid')
                    ->lockForUpdate()
                    ->exists();

                if (!$hasPending && ($studentFee->status ?? null) !== 'completed') {
                    $studentFee->update(['status' => 'completed']);
                }

                Log::info('Razorpay payment captured processed', [
                    'fee_id' => (int) $studentFee->id,
                    'installment_id' => (int) $installment->id,
                    'razorpay_payment_id' => $razorpayPaymentId,
                ]);
            }, 3);
        } catch (\Throwable $e) {
            Log::error('Razorpay webhook processing failed', [
                'error' => $e->getMessage(),
                'admin_id' => $settings->admin_id ?? null,
                'trace' => $e->getTraceAsString(),
            ]);
        }

        return response()->json(['ok' => true], 200);
    }

    private function getRazorpayOrder(string $orderId, RazorpaySetting $settings)
    {
        try {
            $razorpay = app(RazorpayService::class);
            $api = $razorpay->apiForAdminOrFail((int) ($settings->admin_id ?? 0));
            return $api->order->fetch($orderId)->toArray();
        } catch (\Exception $e) {
            Log::error('Failed to fetch Razorpay order', ['error' => $e->getMessage()]);
            return null;
        }
    }

    private function resolveSettingsBySignature(string $payload, string $signature): ?RazorpaySetting
    {
        return null;
    }
}
