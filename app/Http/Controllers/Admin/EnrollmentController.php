<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AdmissionSubmission;
use App\Models\Enrollment;
use App\Models\Payment;
use App\Models\StudentFee;
use App\Models\StudentInstallment;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class EnrollmentController extends Controller
{
    public function index()
    {
        $enrollments = Enrollment::with(['user', 'course'])
            ->latest('created_at')
            ->get();

        $pairs = $enrollments
            ->map(fn ($e) => ['student_id' => (int) ($e->user_id ?? 0), 'course_id' => (int) ($e->course_id ?? 0)])
            ->filter(fn ($p) => $p['student_id'] > 0 && $p['course_id'] > 0)
            ->values();

        $submissionIdByPair = [];
        if ($pairs->isNotEmpty()) {
            $studentIds = $pairs->pluck('student_id')->unique()->values();
            $courseIds = $pairs->pluck('course_id')->unique()->values();

            $submissions = AdmissionSubmission::query()
                ->whereIn('student_id', $studentIds)
                ->whereIn('course_id', $courseIds)
                ->orderByDesc('id')
                ->get(['id', 'student_id', 'course_id']);

            foreach ($submissions as $s) {
                $key = (int) $s->student_id . '-' . (int) $s->course_id;
                if (!array_key_exists($key, $submissionIdByPair)) {
                    $submissionIdByPair[$key] = (int) $s->id;
                }
            }
        }

        return view('admin.enrollments.index', compact('enrollments', 'submissionIdByPair'));
    }

    public function toggleStatus(Enrollment $enrollment)
    {
        $enrollment->status = $enrollment->status === 'enrolled' ? 'blocked' : 'enrolled';
        $enrollment->save();

        return back()->with('success', 'Enrollment status updated successfully.');
    }

    public function destroy(Enrollment $enrollment)
    {
        $studentFeeIds = StudentFee::where('enrollment_id', (int) $enrollment->id)->pluck('id');
        $installmentIds = $studentFeeIds->isNotEmpty()
            ? StudentInstallment::whereIn('student_fee_id', $studentFeeIds)->pluck('id')
            : collect();

        $hasPaidAmount = $studentFeeIds->isNotEmpty()
            ? StudentInstallment::whereIn('student_fee_id', $studentFeeIds)
                ->where('paid_amount', '>', 0)
                ->exists()
            : false;

        $hasSuccessfulPayment = $installmentIds->isNotEmpty()
            ? Payment::whereIn('installment_id', $installmentIds)
                ->where('status', 'success')
                ->where('amount', '>', 0)
                ->exists()
            : false;

        if ($hasPaidAmount || $hasSuccessfulPayment) {
            return back()->with('error', 'Cannot delete this enrollment because payment record(s) exist.');
        }

        DB::transaction(function () use ($enrollment, $studentFeeIds) {
            if ($studentFeeIds->isNotEmpty()) {
                $installmentIds = StudentInstallment::whereIn('student_fee_id', $studentFeeIds)->pluck('id');
                if ($installmentIds->isNotEmpty()) {
                    Payment::whereIn('installment_id', $installmentIds)->delete();
                }
                StudentInstallment::whereIn('student_fee_id', $studentFeeIds)->delete();
                StudentFee::whereIn('id', $studentFeeIds)->delete();
            }

            $enrollment->delete();
        });

        return back()->with('success', 'Enrollment deleted successfully.');
    }
}
