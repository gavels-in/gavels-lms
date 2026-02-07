<?php

namespace App\Services;

use App\Models\Course;
use App\Models\Enrollment;
use App\Models\StudentFee;
use App\Models\User;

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
        return Enrollment::firstOrCreate(
            [
                'user_id'   => $student->id,
                'course_id' => $course->id,
            ],
            [
                'status' => 'enrolled',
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

        return StudentFee::create([
            'enrollment_id' => $enrollment->id,
            'total_fee'     => max(0, (float) $totalFee),
            'status'        => $status,
        ]);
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