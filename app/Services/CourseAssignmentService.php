<?php

namespace App\Services;

use App\Models\AdditionalFee;
use App\Models\AdmissionSession;
use App\Models\AdmissionSubmission;
use App\Models\Course;
use App\Models\Enrollment;
use App\Models\StudentFee;
use App\Models\User;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Auth;

class CourseAssignmentService
{
    public const STATUS_PENDING = 'pending';

    /**
     * Check whether a course can be assigned to a student
     */
    public function canAssignCourse(User $student, Course $course): array
    {
        $enrollment = Enrollment::where('user_id', $student->id)
            ->where('course_id', $course->id)
            ->first();

        // No enrollment → safe
        if (! $enrollment) {
            return [
                'allowed' => true,
                'message' => null,
                'existingStudentFee' => null,
            ];
        }

        // Enrollment exists → check latest fee
        $studentFee = StudentFee::where('enrollment_id', $enrollment->id)
            ->latest('id')
            ->first();

        // Enrollment but no fee → safe
        if (! $studentFee) {
            return [
                'allowed' => true,
                'message' => null,
                'existingStudentFee' => null,
            ];
        }

        // Completed fee → re-assign allowed
        if ($studentFee->status === 'completed') {
            return [
                'allowed' => true,
                'message' => null,
                'existingStudentFee' => $studentFee,
            ];
        }

        // Active / pending fee → block
        return [
            'allowed' => false,
            'message' => 'Course already active for this student.',
            'existingStudentFee' => $studentFee,
        ];
    }

    /**
     * Ensure enrollment exists (student + course)
     */
    public function ensureEnrollment(User $student, Course $course): Enrollment
    {
        $instituteId = (int) ($student->institute_id ?? 0);
        if ($instituteId <= 0) {
            abort(403);
        }

        $enrollment = Enrollment::firstOrCreate(
            [
                'user_id'   => $student->id,
                'course_id' => $course->id,
            ],
            [
                'institute_id' => $instituteId,
                'status' => 'enrolled',
                'admin_id' => (int) (Auth::id() ?? 0) ?: null,
            ]
        );

        if (is_null($enrollment->admin_id) && Auth::check() && Auth::user()->isAdmin()) {
            $enrollment->admin_id = (int) Auth::id();
            $enrollment->save();
        }

        if (is_null($enrollment->access_expires_at)) {
            $days = (int) ($course->duration_months ?? 365);
            if ($days <= 0) {
                $days = 365;
            }
            $created = $enrollment->created_at ? Carbon::parse($enrollment->created_at) : now();
            $enrollment->access_expires_at = $created->copy()->addDays($days);
            $enrollment->save();
        }

        return $enrollment;
    }

    public function syncAdmissionLateFeeLedger(StudentFee $studentFee): void
    {
        $studentId = (int) ($studentFee->student_id ?? 0);
        $courseId = (int) ($studentFee->course_id ?? 0);
        if ($studentId <= 0 || $courseId <= 0) {
            return;
        }

        $submission = AdmissionSubmission::query()
            ->where('student_id', $studentId)
            ->where('course_id', $courseId)
            ->orderByDesc('id')
            ->first(['created_at']);
        if (!$submission || !$submission->created_at) {
            return;
        }

        $student = User::query()
            ->select(['id', 'admin_id', 'admission_session_id'])
            ->find($studentId);
        $sessionId = (int) ($student?->admission_session_id ?? 0);
        if ($sessionId <= 0) {
            return;
        }

        $adminId = (int) ($studentFee->admin_id ?? $student?->admin_id ?? 0);
        $session = AdmissionSession::query()
            ->where('id', $sessionId)
            ->where('admin_id', $adminId)
            ->first(['end_date', 'late_admission_fee']);
        if (!$session || !$session->end_date) {
            return;
        }

        $submittedDate = Carbon::parse($submission->created_at)->startOfDay();
        $admissionLastDate = Carbon::parse($session->end_date)->startOfDay();
        $configuredLateFee = max(0, (float) ($session->late_admission_fee ?? 0));
        $isLate = $submittedDate->gt($admissionLastDate);

        if (!$isLate || $configuredLateFee <= 0) {
            AdditionalFee::query()
                ->where('student_fee_id', (int) $studentFee->id)
                ->whereIn('fee_type', ['admission_late_fee', 'late_admission'])
                ->where('status', 'pending')
                ->delete();
            return;
        }

        AdditionalFee::query()->updateOrCreate(
            [
                'student_fee_id' => (int) $studentFee->id,
                'fee_type' => 'admission_late_fee',
            ],
            [
                'institute_id' => (int) ($studentFee->institute_id ?? 0) ?: null,
                'admin_id' => $adminId > 0 ? $adminId : null,
                'student_id' => $studentId,
                'amount' => $configuredLateFee,
                'status' => 'pending',
            ]
        );
    }

    /**
     * Create student fee record (NO installments here)
     */
    public function createStudentFee(
        Enrollment $enrollment,
        float $totalFee,
        string $status = self::STATUS_PENDING
    ): StudentFee {
        if (! $enrollment->id) {
            throw new \InvalidArgumentException('Enrollment must exist');
        }

        $adminId = (int) ($enrollment->admin_id ?? 0);
        if ($adminId <= 0 && Auth::check() && Auth::user()->isAdmin()) {
            $adminId = (int) Auth::id();
        }

        $instituteId = (int) ($enrollment->institute_id ?? 0);
        if ($instituteId <= 0) {
            abort(403);
        }

        $studentFee = StudentFee::create([
            'institute_id' => $instituteId,
            'admin_id'       => $adminId > 0 ? $adminId : null,
            'enrollment_id' => $enrollment->id,
            'student_id' => (int) ($enrollment->user_id ?? 0) ?: null,
            'course_id' => (int) ($enrollment->course_id ?? 0) ?: null,
            'total_fee'     => max(0, (float) $totalFee),
            'status'        => $status,
        ]);

        $this->syncAdmissionLateFeeLedger($studentFee);

        return $studentFee;
    }

    /**
     * Full course assignment flow (controller should call this)
     */
    public function assignCourse(User $student, Course $course): StudentFee
    {
        $check = $this->canAssignCourse($student, $course);

        if (! $check['allowed']) {
            abort(400, $check['message']);
        }

        $enrollment = $this->ensureEnrollment($student, $course);

        return $this->createStudentFee(
            $enrollment,
            (float) $course->price,
            self::STATUS_PENDING
        );
    }
}