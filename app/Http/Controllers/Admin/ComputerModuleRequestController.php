<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\ComputerInstallment;
use App\Models\ComputerRequest;
use App\Models\Payment;
use App\Models\PaymentItem;
use App\Services\ComputerModule\ComputerRequestFlowService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ComputerModuleRequestController extends Controller
{
    public function index(Request $request)
    {
        $status = trim((string) $request->query('status', ''));

        $query = ComputerRequest::query()
            ->with([
                'student:id,name,email',
                'product:id,course_id,price,student_price,deposit_amount,installment_amount,total_installments,is_active',
                'product.course:id,title',
                'installments:id,request_id,installment_number,amount,due_date,paid_at,status',
            ])
            ->orderByDesc('id');

        if ($status !== '') {
            $query->where('status', $status);
        }

        $requests = $query->paginate(30)->withQueryString();

        $installmentIds = $requests->getCollection()
            ->pluck('installments')
            ->flatten(1)
            ->pluck('id')
            ->map(fn ($id) => (int) $id)
            ->filter(fn ($id) => $id > 0)
            ->unique()
            ->values();

        $linkedComputerInstallmentIds = [];
        if ($installmentIds->isNotEmpty()) {
            $linkedComputerInstallmentIds = PaymentItem::query()
                ->where('type', 'computer')
                ->whereIn('reference_id', $installmentIds->all())
                ->pluck('reference_id')
                ->map(fn ($id) => (int) $id)
                ->filter(fn ($id) => $id > 0)
                ->unique()
                ->values()
                ->all();
        }

        $filterStatuses = [
            'pending', 'approved', 'rejected', 'issued', 'delivered',
            'return_requested', 'return_approved',
            'returned', 'refund_completed', 'forfeited',
        ];

        $statusOptions = [
            'pending', 'approved', 'rejected', 'issued', 'delivered',
            'return_requested', 'return_approved',
            'returned', 'refund_completed',
        ];

        return view('admin.computer-module.requests.index', [
            'requests' => $requests,
            'status' => $status,
            'filterStatuses' => $filterStatuses,
            'statusOptions' => $statusOptions,
            'correctionWarningMessage' => 'Correction allowed within 10 minutes only.',
            'linkedComputerInstallmentIds' => $linkedComputerInstallmentIds,
        ]);
    }

    public function updateInstallment(Request $request, ComputerRequest $computerRequest, ComputerInstallment $computerInstallment): RedirectResponse
    {
        if ((int) ($computerRequest->admin_id ?? 0) !== (int) auth()->id()) {
            abort(403);
        }

        if ((int) ($computerInstallment->request_id ?? 0) !== (int) $computerRequest->id) {
            abort(404);
        }

        if (in_array((string) ($computerRequest->status ?? ''), ['forfeited', 'refund_completed'], true)) {
            return back()->with('error', 'Installment changes are locked for this request status.');
        }

        if ((string) ($computerInstallment->status ?? '') !== 'pending') {
            return back()->with('error', 'Only pending installments can be edited.');
        }

        $hasPaymentLink = PaymentItem::query()
            ->where('type', 'computer')
            ->where('reference_id', (int) $computerInstallment->id)
            ->exists();

        if ($hasPaymentLink) {
            return back()->with('error', 'Installment is linked with payment records and cannot be edited.');
        }

        $validated = $request->validate([
            'amount' => ['required', 'numeric', 'min:0.01'],
            'due_date' => ['required', 'date'],
        ]);

        $old = $computerInstallment->only(['id', 'request_id', 'installment_number', 'amount', 'due_date', 'status']);

        $computerInstallment->update([
            'amount' => round((float) $validated['amount'], 2),
            'due_date' => $validated['due_date'],
        ]);

        AuditLog::logAction(
            'computer_installment_updated',
            'ComputerInstallment',
            (int) $computerInstallment->id,
            $old,
            $computerInstallment->only(['id', 'request_id', 'installment_number', 'amount', 'due_date', 'status'])
        );

        return back()->with('success', 'Computer installment updated successfully.');
    }

    public function markInstallmentUnpaid(ComputerRequest $computerRequest, ComputerInstallment $computerInstallment): RedirectResponse
    {
        if ((int) ($computerRequest->admin_id ?? 0) !== (int) auth()->id()) {
            abort(403);
        }

        if ((int) ($computerInstallment->request_id ?? 0) !== (int) $computerRequest->id) {
            abort(404);
        }

        if (in_array((string) ($computerRequest->status ?? ''), ['forfeited', 'refund_completed'], true)) {
            return back()->with('error', 'Installment changes are locked for this request status.');
        }

        if ((string) ($computerInstallment->status ?? '') !== 'paid') {
            return back()->with('error', 'Only paid installments can be marked unpaid.');
        }

        $old = $computerInstallment->only(['id', 'request_id', 'installment_number', 'amount', 'due_date', 'paid_at', 'status']);
        $cleanupStats = $this->removeInstallmentPaymentLinks((int) $computerInstallment->id, (int) ($computerRequest->student_id ?? 0));

        $computerInstallment->update([
            'status' => 'pending',
            'paid_at' => null,
        ]);

        AuditLog::logAction(
            'computer_installment_marked_unpaid',
            'ComputerInstallment',
            (int) $computerInstallment->id,
            $old,
            array_merge(
                $computerInstallment->only(['id', 'request_id', 'installment_number', 'amount', 'due_date', 'paid_at', 'status']),
                $cleanupStats
            )
        );

        return back()->with('success', 'Installment marked unpaid and linked payment entries removed.');
    }

    public function destroyInstallment(ComputerRequest $computerRequest, ComputerInstallment $computerInstallment): RedirectResponse
    {
        if ((int) ($computerRequest->admin_id ?? 0) !== (int) auth()->id()) {
            abort(403);
        }

        if ((int) ($computerInstallment->request_id ?? 0) !== (int) $computerRequest->id) {
            abort(404);
        }

        if (in_array((string) ($computerRequest->status ?? ''), ['forfeited', 'refund_completed'], true)) {
            return back()->with('error', 'Installment changes are locked for this request status.');
        }

        $old = $computerInstallment->only(['id', 'request_id', 'installment_number', 'amount', 'due_date', 'status']);
        $cleanupStats = $this->removeInstallmentPaymentLinks((int) $computerInstallment->id, (int) ($computerRequest->student_id ?? 0));
        $computerInstallment->delete();

        AuditLog::logAction(
            'computer_installment_deleted',
            'ComputerInstallment',
            (int) ($old['id'] ?? 0),
            $old,
            array_merge(['deleted' => true], $cleanupStats)
        );

        return back()->with('success', 'Computer installment deleted successfully.');
    }

    private function removeInstallmentPaymentLinks(int $installmentId, int $studentId = 0): array
    {
        if ($installmentId <= 0) {
            return [
                'deleted_payment_items' => 0,
                'deleted_orphan_payments' => 0,
            ];
        }

        $deletedPaymentItems = 0;
        $deletedOrphanPayments = 0;

        DB::transaction(function () use ($installmentId, $studentId, &$deletedPaymentItems, &$deletedOrphanPayments): void {
            $paymentIds = PaymentItem::query()
                ->where('type', 'computer')
                ->where('reference_id', $installmentId)
                ->pluck('payment_id')
                ->map(fn ($id) => (int) $id)
                ->filter(fn ($id) => $id > 0)
                ->unique()
                ->values();

            $deletedPaymentItems = PaymentItem::query()
                ->where('type', 'computer')
                ->where('reference_id', $installmentId)
                ->delete();

            if ($paymentIds->isNotEmpty()) {
                $orphanPaymentQuery = Payment::query()
                    ->whereIn('id', $paymentIds->all())
                    ->whereDoesntHave('items');

                if ($studentId > 0) {
                    $orphanPaymentQuery->where('user_id', $studentId);
                }

                $deletedOrphanPayments = $orphanPaymentQuery->delete();
            }
        });

        return [
            'deleted_payment_items' => (int) $deletedPaymentItems,
            'deleted_orphan_payments' => (int) $deletedOrphanPayments,
        ];
    }

    public function updateStatus(Request $request, ComputerRequest $computerRequest, ComputerRequestFlowService $flow): RedirectResponse
    {
        if ((int) ($computerRequest->admin_id ?? 0) !== (int) auth()->id()) {
            abort(403);
        }

        if ((string) ($computerRequest->status ?? '') === 'forfeited') {
            return back()->with('error', 'Forfeited requests are locked and cannot be modified manually.');
        }

        $allowedStatuses = [
            'pending', 'approved', 'rejected', 'issued', 'delivered',
            'return_requested', 'return_approved',
            'returned', 'refund_completed',
        ];

        $validated = $request->validate([
            'status' => ['required', 'string', 'in:' . implode(',', $allowedStatuses)],
            'notes' => ['nullable', 'string', 'max:2000'],
            'delivery_mode' => ['required', 'string', 'in:pickup,courier'],
            'delivery_address' => ['nullable', 'string', 'max:5000'],
            'courier_tracking_id' => ['nullable', 'string', 'max:120'],
            'issue_date' => ['nullable', 'date'],
            'expected_delivery_date' => ['nullable', 'date'],
            'refund_amount' => ['nullable', 'numeric', 'min:0'],
            'refund_transaction_ref' => ['nullable', 'string', 'max:120'],
            'force_correction' => ['nullable', 'boolean'],
            'force_reason' => ['nullable', 'string', 'max:1000', 'required_if:force_correction,1'],
        ]);

        $fromStatus = (string) ($computerRequest->status ?? 'pending');
        $toStatus = (string) $validated['status'];
        $deliveryMode = (string) ($validated['delivery_mode'] ?? 'courier');

        if ($fromStatus === 'forfeited' || in_array($toStatus, ['returned', 'refund_completed'], true) && $fromStatus === 'forfeited') {
            return back()->with('error', 'Forfeited requests cannot be transitioned to return/refund states.');
        }

        $transitionRule = $flow->evaluateTransitionRule($computerRequest, $fromStatus, $toStatus, $deliveryMode);
        $forceCorrection = (bool) ($validated['force_correction'] ?? false);
        $forceReason = trim((string) ($validated['force_reason'] ?? ''));
        $canTryForce = $forceCorrection && (($transitionRule['is_correction'] ?? false) === true);

        if (!($transitionRule['allowed'] ?? false)) {
            if ($canTryForce) {
                // Continue to transition phase with force correction path.
            } else {
                if (($transitionRule['is_correction'] ?? false) === true) {
                    AuditLog::logAction(
                        'computer_request_status_correction_blocked',
                        'ComputerRequest',
                        (int) $computerRequest->id,
                        [
                            'status' => $fromStatus,
                        ],
                        [
                            'attempted_status' => $toStatus,
                            'reason' => (string) ($transitionRule['message'] ?? 'Correction rejected'),
                        ]
                    );
                }

                return back()->with('error', (string) ($transitionRule['message'] ?? 'Invalid status transition for selected delivery mode.'));
            }
        }

        $deliveryAddress = trim((string) ($validated['delivery_address'] ?? ''));
        $courierTrackingId = trim((string) ($validated['courier_tracking_id'] ?? ''));
        if ($deliveryMode === 'pickup') {
            $deliveryAddress = '';
            $courierTrackingId = '';
        }

        $extra = [];
        $extra['delivery_mode'] = $deliveryMode;
        $extra['delivery_address'] = $deliveryAddress !== '' ? $deliveryAddress : null;
        $extra['courier_tracking_id'] = $courierTrackingId !== '' ? $courierTrackingId : null;

        if ($toStatus === 'issued' && !empty($validated['issue_date'])) {
            $extra['issue_date'] = $validated['issue_date'];
        }

        if (in_array($toStatus, ['approved', 'issued', 'delivered'], true) && !empty($validated['expected_delivery_date'])) {
            $extra['expected_delivery_date'] = $validated['expected_delivery_date'];
        }

        if ($toStatus === 'returned') {
            $extra['return_completed_at'] = now();
        }

        if ($toStatus === 'refund_completed') {
            $extra['refund_amount'] = round((float) ($validated['refund_amount'] ?? 0), 2);
            $extra['refund_transaction_ref'] = trim((string) ($validated['refund_transaction_ref'] ?? ''));
        }

        $wasCorrection = (bool) ($transitionRule['is_correction'] ?? false);
        $isForcedCorrection = !($transitionRule['allowed'] ?? false) && $canTryForce;
        $oldSnapshot = $computerRequest->only(['id', 'status', 'delivery_mode', 'delivery_address', 'courier_tracking_id', 'issue_date', 'expected_delivery_date', 'refund_amount', 'refund_transaction_ref']);
        $notes = trim((string) ($validated['notes'] ?? ''));
        if ($isForcedCorrection && $forceReason !== '') {
            $notes = $notes !== '' ? ($notes . ' | Force reason: ' . $forceReason) : ('Force reason: ' . $forceReason);
        }

        try {
            if ($isForcedCorrection) {
                $updatedRequest = $flow->forceCorrectionTransition($computerRequest, $toStatus, $notes, $extra);
            } else {
                $updatedRequest = $flow->transition($computerRequest, $toStatus, $notes, $extra);
            }
        } catch (\InvalidArgumentException $e) {
            if ($isForcedCorrection) {
                AuditLog::logAction(
                    'computer_request_status_force_correction_blocked',
                    'ComputerRequest',
                    (int) $computerRequest->id,
                    $oldSnapshot,
                    [
                        'attempted_status' => $toStatus,
                        'force_reason' => $forceReason,
                        'error' => $e->getMessage(),
                    ]
                );
            }

            return back()->with('error', $e->getMessage());
        }

        if ($wasCorrection) {
            AuditLog::logAction(
                'computer_request_status_corrected',
                'ComputerRequest',
                (int) $updatedRequest->id,
                $oldSnapshot,
                $updatedRequest->only(['id', 'status', 'delivery_mode', 'delivery_address', 'courier_tracking_id', 'issue_date', 'expected_delivery_date', 'refund_amount', 'refund_transaction_ref'])
            );
        }

        if ($isForcedCorrection) {
            AuditLog::logAction(
                'computer_request_status_force_corrected',
                'ComputerRequest',
                (int) $updatedRequest->id,
                $oldSnapshot,
                array_merge(
                    $updatedRequest->only(['id', 'status', 'delivery_mode', 'delivery_address', 'courier_tracking_id', 'issue_date', 'expected_delivery_date', 'refund_amount', 'refund_transaction_ref']),
                    ['force_reason' => $forceReason]
                )
            );
        }

        if ($toStatus === 'issued') {
            $flow->seedInstallments($updatedRequest);
        }

        if ($toStatus === 'refund_completed') {
            $this->createRefundLedgerEntryIfMissing($updatedRequest);
        }

        if ($isForcedCorrection) {
            return back()->with('success', 'Request status force-corrected successfully.');
        }

        return back()->with('success', 'Request status updated successfully.');
    }

    public function export(Request $request): StreamedResponse
    {
        $status = trim((string) $request->query('status', ''));

        $query = ComputerRequest::query()
            ->with(['student:id,name,email', 'product:id,course_id', 'product.course:id,title'])
            ->orderByDesc('id');

        if ($status !== '') {
            $query->where('status', $status);
        }

        $rows = $query->get();

        $filename = 'computer_module_requests_' . now()->format('Ymd_His') . '.csv';

        return response()->streamDownload(function () use ($rows): void {
            $out = fopen('php://output', 'w');
            fputcsv($out, ['ID', 'Student', 'Email', 'Course', 'Status', 'Deposit Paid', 'Issue Date', 'Delivery Date', 'Refund Amount']);
            foreach ($rows as $row) {
                fputcsv($out, [
                    (int) $row->id,
                    (string) ($row->student?->name ?? ''),
                    (string) ($row->student?->email ?? ''),
                    (string) ($row->product?->course?->title ?? ''),
                    (string) ($row->status ?? ''),
                    (string) ((bool) ($row->deposit_paid ?? false) ? 'Yes' : 'No'),
                    $row->issue_date ? $row->issue_date->format('Y-m-d') : '',
                    $row->expected_delivery_date ? $row->expected_delivery_date->format('Y-m-d') : '',
                    number_format((float) ($row->refund_amount ?? 0), 2, '.', ''),
                ]);
            }
            fclose($out);
        }, $filename);
    }

    private function createRefundLedgerEntryIfMissing(ComputerRequest $request): void
    {
        $refundAmount = round((float) ($request->refund_amount ?? 0), 2);
        if ($refundAmount <= 0) {
            return;
        }

        $studentId = (int) ($request->student_id ?? 0);
        if ($studentId <= 0) {
            return;
        }

        $alreadyLogged = PaymentItem::query()
            ->where('type', 'refund')
            ->where('direction', 'debit')
            ->where('reference_id', (int) $request->id)
            ->where('amount', $refundAmount)
            ->whereHas('payment', function ($q) use ($studentId) {
                $q->where('user_id', $studentId)
                    ->where('status', 'success');
            })
            ->exists();

        if ($alreadyLogged) {
            return;
        }

        $payment = Payment::query()->create([
            'institute_id' => (int) ($request->institute_id ?? 0) ?: null,
            'admin_id' => (int) ($request->admin_id ?? auth()->id() ?? 0) ?: null,
            'user_id' => $studentId,
            'installment_id' => null,
            'paid_at' => now(),
            'amount' => $refundAmount,
            'status' => 'success',
        ]);

        PaymentItem::query()->create([
            'institute_id' => (int) ($request->institute_id ?? 0) ?: null,
            'admin_id' => (int) ($request->admin_id ?? auth()->id() ?? 0) ?: null,
            'payment_id' => (int) $payment->id,
            'type' => 'refund',
            'direction' => 'debit',
            'reference_id' => (int) $request->id,
            'amount' => $refundAmount,
            'created_at' => now(),
        ]);
    }
}
