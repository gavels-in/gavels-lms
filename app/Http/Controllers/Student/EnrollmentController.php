<?php

namespace App\Http\Controllers\Student;

use App\Http\Controllers\Controller;
use App\Models\Course;
use App\Models\Enrollment;
use App\Models\Fee;
use App\Models\Installment;
use App\Models\StudentFee;
use App\Models\StudentInstallment;
use App\Services\CourseAssignmentService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

class EnrollmentController extends Controller
{
    public function enroll(Course $course, CourseAssignmentService $assignmentService)
    {
        if ($course->status !== 'active') {
            return back()->with('error', 'Course is not available for enrollment.');
        }

        $adminId = (int) ($course->created_by ?? 0) ?: null;

        $existingEnrollment = Enrollment::where('user_id', Auth::id())
            ->where('course_id', $course->id)
            ->first();

        if ($existingEnrollment) {
            $studentFee = StudentFee::where('enrollment_id', (int) $existingEnrollment->id)
                ->latest('id')
                ->first();

            if ($studentFee) {
                $pendingInstallment = StudentInstallment::where('student_fee_id', (int) $studentFee->id)
                    ->where('status', 'pending')
                    ->orderBy('installment_no', 'asc')
                    ->first();

                if ($pendingInstallment) {
                    return redirect()->route('student.pay', ['installment' => (int) $pendingInstallment->id])
                        ->with('success', 'Please complete payment to continue.');
                }
            }

            return back()->with('error', 'You are already enrolled in this course.');
        }

        $firstInstallmentId = DB::transaction(function () use ($course, $adminId, $assignmentService) {
            $createdAt = Carbon::now();

            $user = Auth::user();
            $instituteId = (int) ($user?->institute_id ?? 0);
            if ($instituteId <= 0) {
                abort(403);
            }

            $enrollment = Enrollment::create([
                'institute_id' => $instituteId,
                'admin_id' => $adminId,
                'user_id' => Auth::id(),
                'course_id' => $course->id,
                'status' => 'pending',
                'access_expires_at' => null,
                'created_at' => $createdAt,
            ]);

            $fee = Fee::where('course_id', $course->id)->first();
            $totalFee = $fee
                ? (float) ($fee->total_fee ?? 0)
                : (float) ($course->price ?? 0);

            $studentFee = $assignmentService->createStudentFee(
                $enrollment,
                max(0, (float) $totalFee),
                CourseAssignmentService::STATUS_PENDING
            );

            $templateInstallments = $fee
                ? Installment::where('fee_id', (int) $fee->id)->orderBy('installment_no')->get()
                : collect();

            $amount = max(0, $totalFee);
            $dueDate = $createdAt->copy()->toDateString();

            $admissionFee = (float) ($course->admission_fee ?? 0);
            if ($admissionFee > 0) {
                $amount = $admissionFee;
            }

            if ($admissionFee <= 0 && $templateInstallments->isNotEmpty()) {
                $firstTpl = $templateInstallments->sortBy('installment_no')->first();
                if ($firstTpl) {
                    $amount = (float) ($firstTpl->amount ?? $amount);

                    $minDue = $templateInstallments->min('due_date');
                    $minDueCarbon = $minDue ? Carbon::parse($minDue)->startOfDay() : null;
                    if ($minDueCarbon && $firstTpl->due_date) {
                        $offsetDays = (int) $minDueCarbon->diffInDays(Carbon::parse($firstTpl->due_date)->startOfDay(), false);
                        $offsetDays = max(0, $offsetDays);
                        $dueDate = $createdAt->copy()->startOfDay()->addDays($offsetDays)->toDateString();
                    }
                }
            }

            $baseAmount = max(0, (float) $amount);
            $amount = $baseAmount;

            // IMPORTANT: create ONLY the first installment on self-enroll.
            // Remaining installments will be created later by admin.
            StudentInstallment::create([
                'institute_id' => $instituteId,
                'admin_id' => $adminId,
                'student_fee_id' => (int) $studentFee->id,
                'installment_no' => 1,
                'amount' => (float) $amount,
                'base_amount' => $baseAmount,
                'due_date' => $dueDate,
                'status' => 'pending',
                'paid_amount' => null,
                'paid_at' => null,
            ]);

            $first = StudentInstallment::where('student_fee_id', (int) $studentFee->id)
                ->where('status', 'pending')
                ->orderBy('installment_no', 'asc')
                ->first();

            return $first ? (int) $first->id : null;
        });

        if ($firstInstallmentId) {
            return redirect()->route('student.pay', ['installment' => (int) $firstInstallmentId])
                ->with('success', 'Enrollment created. Please complete payment to continue.');
        }

        return redirect()->route('student.courses.index')
            ->with('error', 'Enrollment created but payment setup failed. Please try again.');
    }
}
