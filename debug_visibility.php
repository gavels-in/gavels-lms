<?php

require __DIR__ . '/vendor/autoload.php';
$app = require __DIR__ . '/bootstrap/app.php';
$kernel = $app->make(Illuminate\Contracts\Console\Kernel::class);
$kernel->bootstrap();

$email = 'Tiya@123.com';
$courseTitle = 'PGDCA-B PLAN';

$user = App\Models\User::where('email', $email)->first();
$course = App\Models\Course::where('title', $courseTitle)->first();

if (!$user || !$course) {
    echo json_encode([
        'user_found' => (bool) $user,
        'course_found' => (bool) $course,
    ], JSON_PRETTY_PRINT);
    exit(0);
}

$enrollment = App\Models\Enrollment::where('user_id', $user->id)
    ->where('course_id', $course->id)
    ->orderByDesc('id')
    ->first();

$fee = $enrollment
    ? App\Models\StudentFee::where('enrollment_id', $enrollment->id)->latest('id')->first()
    : null;

$installments = $fee
    ? App\Models\StudentInstallment::where('student_fee_id', $fee->id)
        ->orderBy('installment_no')
        ->get()
        ->map(function ($i) {
            return [
                'id' => $i->id,
                'installment_no' => $i->installment_no,
                'status' => $i->status,
                'due_date' => $i->due_date ? $i->due_date->format('Y-m-d') : null,
                'due_state' => method_exists($i, 'dueState') ? $i->dueState() : null,
                'is_overdue' => method_exists($i, 'isOverdue') ? $i->isOverdue() : null,
            ];
        })
        ->values()
        ->all()
    : [];

$sections = App\Models\CourseSection::where('course_id', $course->id)
    ->orderBy('sort_order')
    ->get(['id', 'title', 'status', 'sort_order']);

$lessons = App\Models\CourseLesson::where('course_id', $course->id)
    ->orderBy('course_section_id')
    ->orderBy('sort_order')
    ->get(['id', 'course_section_id', 'title', 'status', 'type', 'publish_at', 'is_free']);

$visibility = app(App\Services\StudentVisibilityService::class);
$isEligible = $visibility->isCourseEligibleForUser((int) $user->id, (int) $course->id);

echo json_encode([
    'user' => [
        'id' => $user->id,
        'email' => $user->email,
        'admin_id' => $user->admin_id,
        'institute_id' => $user->institute_id,
    ],
    'course' => [
        'id' => $course->id,
        'title' => $course->title,
        'status' => $course->status,
    ],
    'enrollment' => $enrollment ? [
        'id' => $enrollment->id,
        'status' => $enrollment->status,
        'admin_id' => $enrollment->admin_id,
        'institute_id' => $enrollment->institute_id,
        'access_expires_at' => $enrollment->access_expires_at ? $enrollment->access_expires_at->format('Y-m-d H:i:s') : null,
    ] : null,
    'student_fee' => $fee ? [
        'id' => $fee->id,
        'status' => $fee->status,
        'total_fee' => $fee->total_fee,
        'student_id' => $fee->student_id,
    ] : null,
    'installments' => $installments,
    'section_count' => $sections->count(),
    'lesson_count' => $lessons->count(),
    'sections' => $sections,
    'lessons' => $lessons,
    'eligible_for_course' => $isEligible,
], JSON_PRETTY_PRINT);
