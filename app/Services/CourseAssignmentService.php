<?php

namespace App\Services;

use App\Models\Course;
use App\Models\Enrollment;
use App\Models\StudentFee;
use App\Models\User;

class CourseAssignmentService
{
    public const STATUS_PENDING = 'pending';

    public function canAssignCourse(User $student, Course $course): array
    {
        $enrollment = Enrollment::where('user_id', $student->id)
            ->where('course_id', $course->id)
            ->first();

        if (! $enrollment) {
            return [
                'allowed' => true,
                'message' => null,
                'existingStudentFee' => null,
            ];
        }

        $studentFee = StudentFee::where('enrollment_id', $enrollment->id)
            ->latest('id')
            ->first();

        if (! $studentFee) {
            return [
                'allowed' => true,
                'message' => null,
                'existingStudentFee' => null,
            ];
        }

        if ($studentFee->status === 'completed') {
            return [
                'allowed' => true,
                'message' => null,
                'existingStudentFee' => $studentFee,
            ];
        }

        return [
            'allowed' => false,
            'message' => 'Course already active.',
            'existingStudentFee' => $studentFee,
        ];
    }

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

    public function createStudentFee(
        Enrollment $enrollment,
        float $totalFee,
        string $status = self::STATUS_PENDING
    ): StudentFee {
        if (! $enrollment->id) {
            throw new \InvalidArgumentException('Enrollment must exist');
        }

        return StudentFee::create([
            'student_id'    => $enrollment->user_id,
            'course_id'     => $enrollment->course_id,
            'enrollment_id' => $enrollment->id,
            'total_fee'     => max(0, (float) $totalFee),
            'status'        => $status,
        ]);
    }
}
