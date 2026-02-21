<?php

namespace App\Http\Controllers\Student;

use App\Http\Controllers\Controller;
use App\Models\ComputerInstallment;
use App\Models\ComputerProduct;
use App\Models\ComputerRequest;
use App\Models\Enrollment;
use App\Models\ExamSubmission;
use App\Models\Payment;
use App\Models\PaymentItem;
use App\Models\StudentFee;
use App\Models\StudentInstallment;
use App\Services\ComputerModule\ComputerRequestFlowService;
use App\Services\RazorpayService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class ComputerModuleController extends Controller
{
    public function index()
    {
        $student = auth()->user();
        $studentId = (int) auth()->id();

        $activeRequest = ComputerRequest::query()
            ->where('student_id', $studentId)
            ->whereIn('status', ComputerRequest::ACTIVE_STATUSES)
            ->with([
                'product.course:id,title',
                'installments',
                'statusLogs' => function ($q) {
                    $q->where('to_status', 'refund_completed');
                },
            ])
            ->latest('id')
            ->first();

        $eligibleCourseIds = StudentInstallment::query()
            ->whereHas('studentFee', function ($q) use ($studentId) {
                $q->where('student_id', $studentId);
            })
            ->where('installment_no', 2)
            ->where('status', 'paid')
            ->with('studentFee:id,course_id')
            ->get()
            ->pluck('studentFee.course_id')
            ->filter()
            ->map(fn ($id) => (int) $id)
            ->unique()
            ->values();

        $products = ComputerProduct::query()
            ->where('is_active', true)
            ->when($eligibleCourseIds->isNotEmpty(), function ($q) use ($eligibleCourseIds) {
                $q->whereIn('course_id', $eligibleCourseIds->all());
            }, function ($q) {
                $q->whereRaw('1 = 0');
            })
            ->with('course:id,title')
            ->orderByDesc('id')
            ->get();

        $canApply = !$activeRequest && $products->isNotEmpty();

        $canRequestReturn = false;
        $returnEligibilityReason = null;
        $returnApplyCountdownDays = null;
        $returnSubmissionCountdownDays = null;
        $activeStatus = (string) ($activeRequest->status ?? '');

        $returnEligibleStatuses = ['issued', 'delivered'];

        if ($activeRequest && $activeStatus === 'return_approved' && $activeRequest->return_deadline) {
            $returnSubmissionCountdownDays = max(0, now()->diffInDays($activeRequest->return_deadline, false));
        }

        if ($activeRequest && in_array($activeStatus, ['return_requested', 'return_approved', 'returned', 'refund_completed', 'forfeited'], true)) {
            if ($activeStatus === 'return_approved') {
                $deadlineText = $activeRequest->return_deadline
                    ? $activeRequest->return_deadline->format('d M Y')
                    : 'the deadline';
                $returnEligibilityReason = 'Your return request has been approved. Please submit the device before ' . $deadlineText . '.';
            } elseif ($activeStatus === 'return_requested') {
                $returnEligibilityReason = 'Your return request is submitted and awaiting admin approval.';
            } elseif ($activeStatus === 'returned') {
                $returnEligibilityReason = 'Device has been returned successfully.';
            } elseif ($activeStatus === 'forfeited') {
                $returnEligibilityReason = 'Return window expired. Security deposit has been permanently forfeited.';
            } else {
                $returnEligibilityReason = 'Refund process has been completed.';
            }
        } elseif ($activeRequest && in_array($activeStatus, $returnEligibleStatuses, true)) {
            $courseId = (int) ($activeRequest->product?->course_id ?? 0);
            $courseFeeCompleted = StudentFee::query()
                ->where('student_id', $studentId)
                ->where('course_id', $courseId)
                ->where('status', 'completed')
                ->exists();

            $computerInstallmentsPending = $activeRequest->installments->where('status', 'pending')->count();

            $latestExamSubmission = ExamSubmission::query()
                ->where('student_id', $studentId)
                ->where('course_id', $courseId)
                ->latest('id')
                ->first();

            $examSubmittedAt = $latestExamSubmission?->created_at;
            $applyDeadline = $examSubmittedAt ? $examSubmittedAt->copy()->addDays(30)->endOfDay() : null;
            $applyWindowDaysRemaining = $applyDeadline ? (int) now()->diffInDays($applyDeadline, false) : null;

            if (!$courseFeeCompleted) {
                $returnEligibilityReason = 'Course fee is not fully paid.';
            } elseif ($computerInstallmentsPending > 0) {
                $returnEligibilityReason = 'Computer installments are pending.';
            } elseif (!$latestExamSubmission) {
                $returnEligibilityReason = 'Exam form not submitted.';
            } elseif (($applyWindowDaysRemaining ?? -1) < 0) {
                $returnEligibilityReason = 'Return window expired permanently.';
            } else {
                $canRequestReturn = true;
                $returnApplyCountdownDays = max(0, (int) ($applyWindowDaysRemaining ?? 0));
            }
        }

        return view('student.computer-module.index', [
            'student' => $student,
            'products' => $products,
            'activeRequest' => $activeRequest,
            'canApply' => $canApply,
            'canRequestReturn' => $canRequestReturn,
            'returnEligibilityReason' => $returnEligibilityReason,
            'returnApplyCountdownDays' => $returnApplyCountdownDays,
            'returnSubmissionCountdownDays' => $returnSubmissionCountdownDays,
        ]);
    }

    public function apply(Request $request, RazorpayService $razorpay): RedirectResponse|\Illuminate\View\View
    {
        $student = auth()->user();
        $studentId = (int) auth()->id();

        $validated = $request->validate([
            'computer_product_id' => ['required', 'integer'],
            'accept_terms' => ['required', 'accepted'],
        ]);

        $product = ComputerProduct::query()
            ->where('id', (int) $validated['computer_product_id'])
            ->where('is_active', true)
            ->with('course:id,title,created_by')
            ->firstOrFail();

        $hasSecondInstallmentPaid = StudentInstallment::query()
            ->whereHas('studentFee', function ($q) use ($studentId, $product) {
                $q->where('student_id', $studentId)
                    ->where('course_id', (int) $product->course_id);
            })
            ->where('installment_no', 2)
            ->where('status', 'paid')
            ->exists();

        if (!$hasSecondInstallmentPaid) {
            return back()->with('error', 'You are not eligible for computer apply yet.');
        }

        $activeExists = ComputerRequest::query()
            ->where('student_id', $studentId)
            ->whereIn('status', ComputerRequest::ACTIVE_STATUSES)
            ->exists();

        if ($activeExists) {
            return back()->with('error', 'You already have an active computer request.');
        }

        $adminId = (int) ($product->admin_id ?? 0);
        if ($adminId <= 0) {
            $adminId = (int) ($product->course?->created_by ?? 0);
        }

        if ($adminId <= 0) {
            return back()->with('error', 'Payment gateway not configured.');
        }

        $requestRow = ComputerRequest::query()->create([
            'institute_id' => (int) ($student->institute_id ?? 0) ?: null,
            'admin_id' => $adminId,
            'student_id' => $studentId,
            'computer_product_id' => (int) $product->id,
            'status' => 'pending',
            'deposit_paid' => false,
            'created_at' => now(),
        ]);

        try {
            $creds = $razorpay->getCredentialsForAdminOrFail($adminId);
            $api = $razorpay->apiForAdminOrFail($adminId);
        } catch (\Throwable $e) {
            $requestRow->delete();
            return back()->with('error', 'Payment gateway not configured.');
        }

        $depositAmount = round((float) ($product->deposit_amount ?? 0), 2);
        if ($depositAmount <= 0) {
            return back()->with('error', 'Deposit amount is invalid.');
        }

        $order = $api->order->create([
            'receipt' => 'COMP_DEP_' . (int) $requestRow->id . '_' . $studentId . '_' . time(),
            'amount' => (int) round($depositAmount * 100),
            'currency' => 'INR',
            'notes' => [
                'purpose' => 'computer_deposit',
                'computer_request_id' => (int) $requestRow->id,
                'user_id' => $studentId,
                'admin_id' => $adminId,
            ],
        ]);

        $payment = Payment::query()->create([
            'institute_id' => (int) ($student->institute_id ?? 0) ?: null,
            'admin_id' => $adminId,
            'user_id' => $studentId,
            'installment_id' => null,
            'amount' => $depositAmount,
            'razorpay_order_id' => (string) ($order['id'] ?? ''),
            'status' => 'created',
        ]);

        PaymentItem::query()->create([
            'institute_id' => (int) ($student->institute_id ?? 0) ?: null,
            'admin_id' => $adminId,
            'payment_id' => (int) $payment->id,
            'type' => 'computer',
            'reference_id' => (int) $requestRow->id,
            'amount' => $depositAmount,
            'created_at' => now(),
        ]);

        return view('student.payment.computer-module-deposit-razorpay', [
            'requestRow' => $requestRow,
            'depositAmount' => $depositAmount,
            'razorpayOrderId' => (string) ($order['id'] ?? ''),
            'keyId' => (string) ($creds['key_id'] ?? ''),
            'user' => $student,
        ]);
    }

    public function payInstallment(ComputerInstallment $computerInstallment, RazorpayService $razorpay): RedirectResponse|\Illuminate\View\View
    {
        $student = auth()->user();
        $studentId = (int) auth()->id();

        $computerInstallment->load('request.product.course');
        $requestRow = $computerInstallment->request;

        if (!$requestRow || (int) ($requestRow->student_id ?? 0) !== $studentId) {
            abort(403);
        }

        if ((string) ($computerInstallment->status ?? '') !== 'pending') {
            return back()->with('error', 'This computer installment is already paid.');
        }

        if (!in_array((string) ($requestRow->status ?? ''), ['issued', 'delivered', 'return_requested', 'return_approved'], true)) {
            return back()->with('error', 'Installment payment is not allowed for current request status.');
        }

        $earliestPending = ComputerInstallment::query()
            ->where('request_id', (int) $requestRow->id)
            ->where('status', 'pending')
            ->orderBy('installment_number')
            ->orderBy('id')
            ->first();

        if ($earliestPending && (int) $earliestPending->id !== (int) $computerInstallment->id) {
            return back()->with('error', 'Please pay earlier pending computer installment first.');
        }

        $adminId = (int) ($requestRow->admin_id ?? 0);
        if ($adminId <= 0) {
            return back()->with('error', 'Payment gateway not configured.');
        }

        try {
            $creds = $razorpay->getCredentialsForAdminOrFail($adminId);
            $api = $razorpay->apiForAdminOrFail($adminId);
        } catch (\Throwable $e) {
            return back()->with('error', 'Payment gateway not configured.');
        }

        $amount = round((float) ($computerInstallment->amount ?? 0), 2);
        if ($amount <= 0) {
            return back()->with('error', 'Installment amount is invalid.');
        }

        $order = $api->order->create([
            'receipt' => 'COMP_MOD_INST_' . (int) $computerInstallment->id . '_' . $studentId . '_' . time(),
            'amount' => (int) round($amount * 100),
            'currency' => 'INR',
            'notes' => [
                'purpose' => 'computer_module_installment',
                'computer_installment_id' => (int) $computerInstallment->id,
                'computer_request_id' => (int) $requestRow->id,
                'user_id' => $studentId,
                'admin_id' => $adminId,
            ],
        ]);

        $payment = Payment::query()->create([
            'institute_id' => (int) ($student->institute_id ?? 0) ?: null,
            'admin_id' => $adminId,
            'user_id' => $studentId,
            'installment_id' => null,
            'amount' => $amount,
            'razorpay_order_id' => (string) ($order['id'] ?? ''),
            'status' => 'created',
        ]);

        PaymentItem::query()->create([
            'institute_id' => (int) ($student->institute_id ?? 0) ?: null,
            'admin_id' => $adminId,
            'payment_id' => (int) $payment->id,
            'type' => 'computer',
            'reference_id' => (int) $computerInstallment->id,
            'amount' => $amount,
            'created_at' => now(),
        ]);

        return view('student.payment.computer-module-installment-razorpay', [
            'requestRow' => $requestRow,
            'computerInstallment' => $computerInstallment,
            'amount' => $amount,
            'razorpayOrderId' => (string) ($order['id'] ?? ''),
            'keyId' => (string) ($creds['key_id'] ?? ''),
            'user' => $student,
        ]);
    }

    public function requestReturn(ComputerRequest $computerRequest, ComputerRequestFlowService $flow): RedirectResponse
    {
        if ((int) ($computerRequest->student_id ?? 0) !== (int) auth()->id()) {
            abort(403);
        }

        if ((string) ($computerRequest->status ?? '') === 'forfeited') {
            return back()->with('error', 'Return window expired permanently.');
        }

        if (in_array((string) ($computerRequest->status ?? ''), ['return_requested', 'return_approved', 'returned', 'refund_completed'], true)) {
            return back()->with('error', 'Return request is already submitted for this device.');
        }

        $deliveryMode = strtolower(trim((string) ($computerRequest->delivery_mode ?? 'courier')));
        $allowedReturnRequestStatuses = $deliveryMode === 'pickup'
            ? ['issued']
            : ['delivered'];

        if (!in_array((string) $computerRequest->status, $allowedReturnRequestStatuses, true)) {
            return back()->with('error', 'Return request is not allowed in current status.');
        }

        $studentId = (int) auth()->id();
        $courseId = (int) ($computerRequest->product?->course_id ?? 0);

        $courseFeeCompleted = StudentFee::query()
            ->where('student_id', $studentId)
            ->where('course_id', $courseId)
            ->where('status', 'completed')
            ->exists();

        if (!$courseFeeCompleted) {
            return back()->with('error', 'Course completion criteria not met for return request.');
        }

        $pendingComputerInstallments = $computerRequest->installments()
            ->where('status', 'pending')
            ->count();

        if ($pendingComputerInstallments > 0) {
            return back()->with('error', 'Please clear all computer installments before requesting return.');
        }

        $latestExamSubmission = ExamSubmission::query()
            ->where('student_id', $studentId)
            ->where('course_id', $courseId)
            ->latest('id')
            ->first();

        if (!$latestExamSubmission || !$latestExamSubmission->created_at) {
            return back()->with('error', 'Exam form submission is required before return request.');
        }

        $applyDeadline = $latestExamSubmission->created_at->copy()->addDays(30)->endOfDay();
        if (now()->gt($applyDeadline)) {
            return back()->with('error', 'Return window expired permanently.');
        }

        try {
            $flow->transition($computerRequest, 'return_requested', 'Student requested return.', [
                'return_requested_at' => now(),
                'return_deadline' => now()->addDays(7),
            ]);
        } catch (\InvalidArgumentException $e) {
            return back()->with('error', $e->getMessage());
        }

        return back()->with('success', 'Return request submitted successfully.');
    }
}
