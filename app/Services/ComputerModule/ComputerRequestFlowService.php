<?php

namespace App\Services\ComputerModule;

use App\Models\ComputerInstallment;
use App\Models\ComputerRequest;
use App\Models\ComputerRequestStatusLog;

class ComputerRequestFlowService
{
    private const CORRECTION_WINDOW_MINUTES = 10;

    /**
     * @param  array<string, mixed>  $extra
     */
    public function transition(ComputerRequest $request, string $toStatus, ?string $notes = null, array $extra = []): ComputerRequest
    {
        $fromStatus = (string) ($request->status ?? '');
        $deliveryMode = (string) ($extra['delivery_mode'] ?? $request->delivery_mode ?? 'courier');

        $rule = $this->evaluateTransitionRule($request, $fromStatus, $toStatus, $deliveryMode);
        if (!($rule['allowed'] ?? false)) {
            throw new \InvalidArgumentException((string) ($rule['message'] ?? 'Invalid status transition for selected delivery mode.'));
        }

        return $this->persistTransition($request, $toStatus, $notes, $extra, $fromStatus);
    }

    /**
     * @param  array<string, mixed>  $extra
     */
    public function forceCorrectionTransition(ComputerRequest $request, string $toStatus, ?string $notes = null, array $extra = []): ComputerRequest
    {
        $fromStatus = (string) ($request->status ?? '');
        $deliveryMode = (string) ($extra['delivery_mode'] ?? $request->delivery_mode ?? 'courier');

        if (in_array($fromStatus, ['refund_completed', 'forfeited'], true)) {
            throw new \InvalidArgumentException('Current status is locked and cannot be corrected.');
        }

        if (!$this->isBackwardTransitionAllowed($fromStatus, $toStatus, $deliveryMode)) {
            throw new \InvalidArgumentException('Force correction allows one-step backward correction only.');
        }

        return $this->persistTransition($request, $toStatus, $notes, $extra, $fromStatus);
    }

    /**
     * @param  array<string, mixed>  $extra
     */
    private function persistTransition(ComputerRequest $request, string $toStatus, ?string $notes, array $extra, string $fromStatus): ComputerRequest
    {
        $payload = array_merge([
            'status' => $toStatus,
        ], $extra);

        $request->update($payload);

        ComputerRequestStatusLog::query()->create([
            'institute_id' => (int) ($request->institute_id ?? 0) ?: null,
            'admin_id' => (int) (auth()->id() ?? 0) ?: null,
            'computer_request_id' => (int) $request->id,
            'from_status' => $fromStatus !== '' ? $fromStatus : null,
            'to_status' => $toStatus,
            'notes' => $notes,
            'created_at' => now(),
        ]);

        return $request->fresh();
    }

    /**
     * @return array{allowed:bool,message:?string,is_correction:bool}
     */
    public function evaluateTransitionRule(ComputerRequest $request, string $fromStatus, string $toStatus, string $deliveryMode): array
    {
        if ($fromStatus === $toStatus) {
            return ['allowed' => true, 'message' => null, 'is_correction' => false];
        }

        if ($this->isForwardTransitionAllowed($fromStatus, $toStatus, $deliveryMode)) {
            return ['allowed' => true, 'message' => null, 'is_correction' => false];
        }

        if (in_array($fromStatus, ['refund_completed', 'forfeited'], true)) {
            return [
                'allowed' => false,
                'message' => 'Current status is locked and cannot be corrected.',
                'is_correction' => true,
            ];
        }

        $latestLog = ComputerRequestStatusLog::query()
            ->where('computer_request_id', (int) $request->id)
            ->whereNotNull('from_status')
            ->whereColumn('from_status', '!=', 'to_status')
            ->orderByDesc('id')
            ->first();

        $currentStatusLog = ComputerRequestStatusLog::query()
            ->where('computer_request_id', (int) $request->id)
            ->where('to_status', $fromStatus)
            ->whereNotNull('from_status')
            ->whereColumn('from_status', '!=', 'to_status')
            ->orderByDesc('id')
            ->first();

        $isOneStepBackwardByGraph = $this->isBackwardTransitionAllowed($fromStatus, $toStatus, $deliveryMode);
        if (!$isOneStepBackwardByGraph) {
            return [
                'allowed' => false,
                'message' => 'Direct jump is not allowed. Only sequential status updates are permitted.',
                'is_correction' => false,
            ];
        }

        $lastChangedAt = $currentStatusLog?->created_at;
        if (!$lastChangedAt && $fromStatus === 'returned') {
            $lastChangedAt = $request->return_completed_at;
        }

        if (!$lastChangedAt && $latestLog) {
            $lastChangedAt = $latestLog->created_at;
        }

        if (!$lastChangedAt || $lastChangedAt->lt(now()->subMinutes(self::CORRECTION_WINDOW_MINUTES))) {
            return [
                'allowed' => false,
                'message' => 'Correction window expired. Previous status is permanently locked.',
                'is_correction' => true,
            ];
        }

        return [
            'allowed' => true,
            'message' => null,
            'is_correction' => true,
        ];
    }

    private function isBackwardTransitionAllowed(string $fromStatus, string $toStatus, string $deliveryMode): bool
    {
        $mode = strtolower(trim($deliveryMode));
        if (!in_array($mode, ['pickup', 'courier'], true)) {
            $mode = 'courier';
        }

        $nextStatusByMode = $this->nextStatusByMode();
        $allowedFromPrevious = [];

        foreach (($nextStatusByMode[$mode] ?? []) as $previousStatus => $nextStatuses) {
            if (in_array($fromStatus, $nextStatuses, true)) {
                $allowedFromPrevious[] = (string) $previousStatus;
            }
        }

        return in_array($toStatus, $allowedFromPrevious, true);
    }

    private function isForwardTransitionAllowed(string $fromStatus, string $toStatus, string $deliveryMode): bool
    {
        if ($fromStatus === $toStatus) {
            return true;
        }

        $mode = strtolower(trim($deliveryMode));
        if (!in_array($mode, ['pickup', 'courier'], true)) {
            $mode = 'courier';
        }

        $nextStatusByMode = $this->nextStatusByMode();

        $allowedNext = $nextStatusByMode[$mode][$fromStatus] ?? [];

        return in_array($toStatus, $allowedNext, true);
    }

    /**
     * @return array<string, array<string, array<int, string>>>
     */
    private function nextStatusByMode(): array
    {
        return [
            'pickup' => [
                'pending' => ['approved', 'rejected'],
                'approved' => ['issued'],
                'issued' => ['returned', 'return_requested', 'forfeited'],
                'return_requested' => ['return_approved', 'returned'],
                'return_approved' => ['returned', 'forfeited'],
                'returned' => ['refund_completed'],
            ],
            'courier' => [
                'pending' => ['approved', 'rejected'],
                'approved' => ['issued'],
                'issued' => ['delivered', 'return_requested', 'forfeited'],
                'delivered' => ['returned', 'return_requested', 'forfeited'],
                'return_requested' => ['return_approved', 'returned'],
                'return_approved' => ['returned', 'forfeited'],
                'returned' => ['refund_completed'],
            ],
        ];
    }

    public function seedInstallments(ComputerRequest $request): void
    {
        $product = $request->product;
        if (!$product) {
            return;
        }

        $count = max(0, (int) ($product->total_installments ?? 0));
        if ($count <= 0) {
            return;
        }

        $already = ComputerInstallment::query()
            ->where('request_id', (int) $request->id)
            ->count();

        if ($already > 0) {
            return;
        }

        $issueDate = $request->issue_date ? $request->issue_date->copy()->startOfDay() : now()->startOfDay();
        $amount = round((float) ($product->installment_amount ?? 0), 2);

        for ($i = 1; $i <= $count; $i++) {
            ComputerInstallment::query()->create([
                'institute_id' => (int) ($request->institute_id ?? 0) ?: null,
                'admin_id' => (int) ($request->admin_id ?? 0) ?: null,
                'request_id' => (int) $request->id,
                'installment_number' => $i,
                'amount' => $amount,
                'due_date' => $issueDate->copy()->addMonthsNoOverflow($i - 1)->toDateString(),
                'status' => 'pending',
                'created_at' => now(),
            ]);
        }
    }
}
