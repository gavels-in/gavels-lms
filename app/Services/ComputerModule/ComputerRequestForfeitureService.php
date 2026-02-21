<?php

namespace App\Services\ComputerModule;

use App\Models\ComputerRequest;
use App\Models\ExamSubmission;

class ComputerRequestForfeitureService
{
    public function __construct(private readonly ComputerRequestFlowService $flow)
    {
    }

    /**
     * @return array{case1:int,case2:int,total:int}
     */
    public function run(): array
    {
        $case1Count = 0;
        $case2Count = 0;

        $issuedOrDelivered = ComputerRequest::query()
            ->whereIn('status', ['issued', 'delivered'])
            ->whereNull('return_requested_at')
            ->where(function ($query) {
                $query->whereNull('deposit_forfeited')->orWhere('deposit_forfeited', false);
            })
            ->with('product:id,course_id')
            ->orderBy('id')
            ->get();

        foreach ($issuedOrDelivered as $request) {
            $courseId = (int) ($request->product?->course_id ?? 0);
            $studentId = (int) ($request->student_id ?? 0);
            if ($courseId <= 0 || $studentId <= 0) {
                continue;
            }

            $examSubmission = ExamSubmission::query()
                ->where('student_id', $studentId)
                ->where('course_id', $courseId)
                ->latest('id')
                ->first();

            if (!$examSubmission || !$examSubmission->created_at) {
                continue;
            }

            $applyDeadline = $examSubmission->created_at->copy()->addDays(30)->endOfDay();
            if (now()->lte($applyDeadline)) {
                continue;
            }

            if ($this->forfeit($request, 'Auto forfeiture: return was not requested within 30 days from exam submission.')) {
                $case1Count++;
            }
        }

        $returnApproved = ComputerRequest::query()
            ->where('status', 'return_approved')
            ->whereNotNull('return_deadline')
            ->where(function ($query) {
                $query->whereNull('deposit_forfeited')->orWhere('deposit_forfeited', false);
            })
            ->orderBy('id')
            ->get();

        foreach ($returnApproved as $request) {
            if (!$request->return_deadline || now()->lte($request->return_deadline)) {
                continue;
            }

            if ($this->forfeit($request, 'Auto forfeiture: device not submitted within 7 days after return approval.')) {
                $case2Count++;
            }
        }

        return [
            'case1' => $case1Count,
            'case2' => $case2Count,
            'total' => $case1Count + $case2Count,
        ];
    }

    private function forfeit(ComputerRequest $request, string $notes): bool
    {
        if ((string) ($request->status ?? '') === 'forfeited' || (bool) ($request->deposit_forfeited ?? false)) {
            return false;
        }

        $this->flow->transition($request, 'forfeited', $notes, [
            'deposit_forfeited' => true,
            'forfeited_at' => now(),
        ]);

        return true;
    }
}
