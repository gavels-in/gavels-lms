<?php

namespace App\Http\Controllers;

use App\Models\Installment;
use App\Models\Payment;
use App\Models\RazorpaySetting;
use App\Models\StudentInstallment;
use App\Services\LateFeeService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\Log;
use Razorpay\Api\Api;

class RazorpayWebhookController extends Controller
{
    public function handle(Request $request)
    {
        $settings = RazorpaySetting::getSettings();
        if (!$settings || !$settings->webhook_secret) {
            Log::warning('Razorpay webhook secret not configured');
            return response()->json(['error' => 'Webhook secret not configured'], 400);
        }

        $webhookSecret = Crypt::decryptString($settings->webhook_secret);
        $razorpaySignature = $request->header('X-Razorpay-Signature');

        $payload = $request->getContent();
        $expectedSignature = hash_hmac('sha256', $payload, $webhookSecret);

        if (!hash_equals($expectedSignature, $razorpaySignature)) {
            Log::warning('Razorpay webhook signature verification failed');
            return response()->json(['error' => 'Invalid signature'], 400);
        }

        $data = json_decode($payload, true);
        $event = $data['event'] ?? null;

        if ($event === 'payment.captured') {
            return $this->handlePaymentCaptured($data);
        }

        return response()->json(['status' => 'ignored'], 200);
    }

    private function handlePaymentCaptured(array $data)
    {
        $payment = $data['payload']['payment']['entity'] ?? null;
        if (!$payment) {
            return response()->json(['error' => 'Invalid payment data'], 400);
        }

        $razorpayPaymentId = $payment['id'];
        $razorpayOrderId = $payment['order_id'];
        $amount = $payment['amount'] / 100;

        $existingPayment = Payment::where('razorpay_payment_id', $razorpayPaymentId)->first();
        if ($existingPayment) {
            return response()->json(['status' => 'already_processed'], 200);
        }

        $order = $this->getRazorpayOrder($razorpayOrderId);
        if (!$order) {
            return response()->json(['error' => 'Order not found'], 400);
        }

        $notes = $order['notes'] ?? [];
        $installmentId = $notes['installment_id'] ?? null;
        $userId = $notes['user_id'] ?? null;

        if (!$installmentId || !$userId) {
            return response()->json(['error' => 'Invalid order notes'], 400);
        }

        $installment = Installment::find($installmentId);
        if (!$installment) {
            return response()->json(['status' => 'installment_not_found'], 200);
        }

        // Check if installment is already paid
        if ($installment->status === 'paid') {
            Log::info('Installment already paid', ['installment_id' => $installmentId]);
            return response()->json(['status' => 'already_processed'], 200);
        }

        // Verify user_id from order notes exists in our system
        $userExists = \App\Models\User::where('id', $userId)->exists();
        if (!$userExists) {
            Log::warning('User ID from order notes does not exist', ['user_id' => $userId]);
            return response()->json(['error' => 'User ID invalid'], 400);
        }

        // Verify user is enrolled in the course
        // NOTE: Installments now belong to StudentFee, not Fee
        $studentFee = $installment->studentFee;
        if (!$studentFee) {
            Log::warning('Installment not linked to student fee', ['installment_id' => $installmentId]);
            return response()->json(['error' => 'Installment not linked to student fee'], 400);
        }
        
        $studentFee->load('enrollment');
        
        $enrollment = \App\Models\Enrollment::where('user_id', $userId)
            ->where('course_id', $studentFee->enrollment->course_id)
            ->where('status', 'enrolled')
            ->first();

        if (!$enrollment) {
            Log::warning('User not enrolled in course', [
                'user_id' => $userId,
                'course_id' => $studentFee->enrollment->course_id,
            ]);
            return response()->json(['error' => 'User not enrolled'], 400);
        }

        // Late fee applied only in this payment action. payableAmountForInstallment: Mode B = total only on last unpaid; 0 for earlier.
        $studentInstallment = StudentInstallment::with('lateFees')->find($installmentId);
        $expectedAmount = $studentInstallment ? LateFeeService::payableAmountForInstallment($studentInstallment) : (float) $installment->amount;

        // Allow small tolerance for rounding (0.01)
        if (abs($amount - $expectedAmount) > 0.01) {
            Log::warning('Payment amount mismatch', [
                'expected' => $expectedAmount,
                'received' => $amount,
                'installment_id' => $installmentId,
            ]);
            return response()->json(['error' => 'Payment amount mismatch'], 400);
        }

        Payment::create([
            'user_id' => $userId,
            'installment_id' => $installmentId,
            'amount' => $amount,
            'razorpay_payment_id' => $razorpayPaymentId,
            'razorpay_order_id' => $razorpayOrderId,
        ]);

        $installment->update([
            'status' => 'paid',
            'paid_at' => now(),
            'paid_amount' => $amount,
        ]);

        Log::info('Payment processed', [
            'payment_id' => $razorpayPaymentId,
            'installment_id' => $installmentId,
            'user_id' => $userId,
        ]);

        return response()->json(['status' => 'success'], 200);
    }

    private function getRazorpayOrder(string $orderId)
    {
        try {
            $settings = RazorpaySetting::getSettings();
            if (!$settings) {
                return null;
            }

            $keySecret = Crypt::decryptString($settings->key_secret);

            $api = new Api($settings->key_id, $keySecret);
            return $api->order->fetch($orderId)->toArray();
        } catch (\Exception $e) {
            Log::error('Failed to fetch Razorpay order', ['error' => $e->getMessage()]);
            return null;
        }
    }
}
