<?php

namespace App\Http\Controllers;

use App\Models\Enrollment;
use App\Models\ComputerRequest;
use App\Models\Payment;
use App\Models\Course;
use App\Models\CourseLesson;
use App\Models\CourseLessonProgress;
use App\Models\CourseNoticeBlock;
use App\Models\AdmissionSession;
use App\Models\AdmissionSubmission;
use App\Models\ExamForm;
use App\Models\ExamSubmission;
use App\Models\Panchayat;
use App\Models\StudentIntroStatus;
use App\Models\StudentFee;
use App\Models\StudentInstallment;
use App\Services\StudentVisibilityService;
use Carbon\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Route;

class StudentDashboardController extends Controller
{
    public function dashboard()
    {
        $userId = auth()->id();

        $user = auth()->user();
        $introVideoUrl = null;
        $needsIntroVideo = false;
        if ($user && method_exists($user, 'isStudent') && $user->isStudent()) {
            $assignedPanchayatId = (int) ($user->panchayat_id ?? 0);
            $introPanchayat = null;

            if ($assignedPanchayatId > 0) {
                $assigned = Panchayat::withoutGlobalScopes()->find($assignedPanchayatId);
                if ($assigned && trim((string) ($assigned->intro_video_url ?? '')) !== '') {
                    $introPanchayat = $assigned;
                }
            }

            $introVideoUrl = (string) ($introPanchayat?->intro_video_url ?? '');
            $introPanchayatId = (int) ($introPanchayat->id ?? 0);

            if ($introPanchayatId > 0 && trim((string) $introVideoUrl) !== '') {
                $alreadyWatched = StudentIntroStatus::query()
                    ->where('student_id', (int) $userId)
                    ->where('panchayat_id', $introPanchayatId)
                    ->whereNotNull('watched_at')
                    ->exists();

                $sessionKey = 'intro_video_done_user_' . (int) $userId . '_panchayat_' . $introPanchayatId . '_' . substr(md5(trim((string) $introVideoUrl)), 0, 12);
                $alreadyDoneInThisSession = (bool) request()->session()->get($sessionKey, false);
                $needsIntroVideo = !($alreadyWatched || $alreadyDoneInThisSession);
            }
        }

        $activeCourses = Course::where('status', 'active')
            ->select(['id', 'title', 'price', 'admission_fee', 'duration_months', 'created_by'])
            ->with('admin:id,name')
            ->orderByDesc('id')
            ->get();

        $courseIdsForEnrollment = $activeCourses->pluck('id')->map(fn ($v) => (int) $v)->toArray();

        $enrollmentsByCourseId = empty($courseIdsForEnrollment)
            ? collect()
            : Enrollment::where('user_id', (int) $userId)
                ->whereIn('course_id', $courseIdsForEnrollment)
                ->with(['studentFee.installments'])
                ->orderByDesc('id')
                ->get()
                ->unique('course_id')
                ->keyBy('course_id');

        $visibility = app(StudentVisibilityService::class);
        $blocked = $visibility->isUserBlocked((int) $userId);
        $eligibleEnrollments = $visibility->eligibleEnrollmentsForUser((int) $userId);

        $admissionFeePaid = false;
        if ($user && method_exists($user, 'isStudent') && $user->isStudent()) {
            $admissionFeePaid = StudentInstallment::query()
                ->whereHas('studentFee', function ($q) use ($userId) {
                    $q->where('student_id', (int) $userId);
                })
                ->where('installment_no', 1)
                ->where('status', 'paid')
                ->exists();
        }

        $noticeBlocks = collect();
        if ($admissionFeePaid && $user && method_exists($user, 'isStudent') && $user->isStudent() && Schema::hasTable('course_notice_blocks')) {
            $adminId = (int) ($user->admin_id ?? 0);
            $primaryCourseId = (int) (($enrollmentsByCourseId->sortByDesc('id')->first()?->course_id) ?? 0);
            if ($primaryCourseId <= 0) {
                $primaryCourseId = (int) (($eligibleEnrollments->first()?->course_id) ?? 0);
            }

            if ($adminId > 0 && $primaryCourseId > 0) {
                $noticeColumns = ['id', 'course_id', 'block_position', 'title', 'short_description', 'bg_color'];
                if (Schema::hasColumn('course_notice_blocks', 'text_color')) {
                    $noticeColumns[] = 'text_color';
                }

                $noticeBlocks = CourseNoticeBlock::query()
                    ->where('admin_id', $adminId)
                    ->where('course_id', $primaryCourseId)
                    ->where('status', 'active')
                    ->where('is_deleted', 0)
                    ->orderBy('block_position')
                    ->limit(4)
                    ->get($noticeColumns);
            }
        }

        $eligibleEnrollments->each(function ($enrollment) {
            if ($enrollment && method_exists($enrollment, 'loadMissing')) {
                $enrollment->loadMissing('course:id,title,duration_months');
            }
        });

        $today = Carbon::today();
        $eligibleEnrollments = $eligibleEnrollments
            ->map(function ($enrollment) use ($today) {
                $enrolledAt = $enrollment->created_at ? Carbon::parse($enrollment->created_at) : Carbon::now();

                $expiresAt = $enrollment->access_expires_at
                    ? Carbon::parse($enrollment->access_expires_at)
                    : $enrolledAt->copy()->addDays(max(1, (int) ($enrollment->course?->duration_months ?? 365)));

                $enrollment->enrolled_at = $enrolledAt;
                $enrollment->expires_at = $expiresAt;
                $enrollment->remaining_days = $today->lte($expiresAt)
                    ? (int) $today->diffInDays($expiresAt->copy()->startOfDay(), false)
                    : -1;

                return $enrollment;
            })
            ->filter(function ($enrollment) use ($today) {
                if (!$enrollment->expires_at) {
                    return true;
                }

                return Carbon::parse($enrollment->expires_at)->endOfDay()->gte($today);
            })
            ->values();

        // ===== Summary cards (always compute from real enrollments, not visibility-filtered list) =====
        $summaryEnrollmentIds = Enrollment::where('user_id', (int) $userId)
            ->where('status', 'enrolled')
            ->pluck('id')
            ->map(fn ($v) => (int) $v)
            ->toArray();

        $enrolledCoursesCount = count($summaryEnrollmentIds);

        $summaryStudentFees = empty($summaryEnrollmentIds)
            ? collect()
            : StudentFee::whereIn('enrollment_id', $summaryEnrollmentIds)
                ->with('additionalFees')
                ->get();

        $totalFee = (float) $summaryStudentFees->sum(function (StudentFee $fee) {
            return $fee->payableTotal($fee->additionalFees);
        });

        // Paid = sum of captured paid amounts.
        $paidAmount = empty($summaryEnrollmentIds)
            ? 0.0
            : (float) StudentInstallment::whereHas('studentFee', fn ($q) => $q->whereIn('enrollment_id', $summaryEnrollmentIds))
                ->where('status', 'paid')
                ->get()
                ->sum(function ($installment) {
                    return (float) ($installment->paid_amount ?? $installment->amount ?? 0);
                });

        $dueAmount = max(0, $totalFee - $paidAmount);

        $computerModuleCard = null;
        $latestComputerModuleRequest = ComputerRequest::query()
            ->where('student_id', (int) $userId)
            ->with(['product.course:id,title', 'installments'])
            ->orderByDesc('id')
            ->first();

        $completedComputerModuleRequests = collect();

        $visibleComputerCardStatuses = [
            'approved',
            'issued',
            'delivered',
            'return_requested',
            'return_approved',
            'returned',
        ];

        $completedComputerCardStatuses = ['refund_completed'];

        $hiddenComputerCardStatuses = ['forfeited'];

        $requestForCard = null;
        $latestStatus = (string) ($latestComputerModuleRequest->status ?? '');
        if ($latestComputerModuleRequest && in_array($latestStatus, $visibleComputerCardStatuses, true)) {
            $requestForCard = $latestComputerModuleRequest;
        } elseif ($latestComputerModuleRequest && in_array($latestStatus, $completedComputerCardStatuses, true)) {
            $requestForCard = null;
        } elseif ($latestComputerModuleRequest && in_array($latestStatus, $hiddenComputerCardStatuses, true)) {
            $requestForCard = ComputerRequest::query()
                ->where('student_id', (int) $userId)
                ->whereIn('status', $visibleComputerCardStatuses)
                ->with(['product.course:id,title', 'installments'])
                ->orderByDesc('id')
                ->first();
        } else {
            $requestForCard = ComputerRequest::query()
                ->where('student_id', (int) $userId)
                ->whereIn('status', $visibleComputerCardStatuses)
                ->with(['product.course:id,title', 'installments'])
                ->orderByDesc('id')
                ->first();
        }

        $completedRequests = ComputerRequest::query()
            ->where('student_id', (int) $userId)
            ->whereIn('status', $completedComputerCardStatuses)
            ->with([
                'product.course:id,title',
                'statusLogs' => function ($q) {
                    $q->where('to_status', 'refund_completed');
                },
            ])
            ->orderByDesc('id')
            ->get();

        $completedComputerModuleRequests = $completedRequests
            ->map(function (ComputerRequest $request) {
                $refundStatusLog = $request->statusLogs->first();

                return (object) [
                    'request_id' => (int) $request->id,
                    'course_title' => (string) ($request->product?->course?->title ?? 'N/A'),
                    'delivery_mode' => strtolower(trim((string) ($request->delivery_mode ?? 'courier'))),
                    'deposit_amount' => round((float) ($request->product?->deposit_amount ?? 0), 2),
                    'refund_amount' => round((float) ($request->refund_amount ?? 0), 2),
                    'refund_transaction_ref' => trim((string) ($request->refund_transaction_ref ?? '')),
                    'return_date' => $request->return_completed_at,
                    'refund_date' => $refundStatusLog?->created_at,
                ];
            })
            ->values();

        if ($requestForCard) {
            $moduleInstallments = collect($requestForCard->installments ?? []);
            $moduleTotalInstallments = (int) $moduleInstallments->count();
            $modulePaidInstallments = (int) $moduleInstallments->where('status', 'paid')->count();
            $modulePendingInstallments = (int) $moduleInstallments->where('status', 'pending')->count();
            $moduleInstallmentRows = $moduleInstallments
                ->sortBy(function ($row) {
                    return str_pad((string) ((int) ($row->installment_number ?? 0)), 6, '0', STR_PAD_LEFT)
                        . '_'
                        . str_pad((string) ((int) ($row->id ?? 0)), 10, '0', STR_PAD_LEFT);
                })
                ->values()
                ->map(function ($row) {
                    $status = (string) ($row->status ?? 'pending');
                    $dueState = method_exists($row, 'dueState') ? (string) $row->dueState() : 'unknown';
                    $statusLabel = $status === 'paid'
                        ? 'Paid'
                        : ($dueState === 'overdue' ? 'Overdue' : ($dueState === 'due_today' ? 'Due today' : 'Pending'));

                    return (object) [
                        'id' => (int) ($row->id ?? 0),
                        'installment_number' => (int) ($row->installment_number ?? 0),
                        'amount' => round((float) ($row->amount ?? 0), 2),
                        'status' => $status,
                        'status_label' => $statusLabel,
                        'due_date' => $row->due_date,
                        'paid_at' => $row->paid_at,
                    ];
                });

            $moduleNextPendingInstallment = $moduleInstallmentRows
                ->first(fn ($row) => (string) ($row->status ?? '') === 'pending');
            $modulePendingAmount = round((float) $moduleInstallmentRows
                ->filter(fn ($row) => (string) ($row->status ?? '') === 'pending')
                ->sum('amount'), 2);

            $returnCountdownDays = null;
            if ((string) ($requestForCard->status ?? '') === 'return_approved' && $requestForCard->return_deadline) {
                $returnCountdownDays = (int) now()->diffInDays($requestForCard->return_deadline, false);
            }

            $expectedDeliveryMessage = null;
            $expectedDeliveryDate = $requestForCard->expected_delivery_date;
            $issueDate = $requestForCard->issue_date;
            $requestStatus = (string) ($requestForCard->status ?? 'pending');
            $deliveryMode = strtolower(trim((string) ($requestForCard->delivery_mode ?? 'courier')));
            $isPickupModel = in_array($deliveryMode, ['pickup', 'self_pickup', 'self-pickup', 'collect'], true);

            if ($isPickupModel) {
                if ($requestStatus === 'approved' && $expectedDeliveryDate) {
                    $expectedDeliveryMessage = 'Please collect on ' . $expectedDeliveryDate->format('d M Y');
                } elseif ($requestStatus === 'issued' && $issueDate) {
                    $expectedDeliveryMessage = 'Collected on ' . $issueDate->format('d M Y');
                }
            } elseif ($expectedDeliveryDate && in_array($requestStatus, ['approved', 'issued', 'delivered', 'return_requested', 'return_approved', 'returned'], true)) {
                $expectedDeliveryMessage = 'Expected delivery date: ' . $expectedDeliveryDate->format('d M Y');
            }

            $computerModuleCard = (object) [
                'request_id' => (int) $requestForCard->id,
                'course_title' => (string) ($requestForCard->product?->course?->title ?? 'N/A'),
                'status' => (string) ($requestForCard->status ?? 'pending'),
                'deposit_paid' => (bool) ($requestForCard->deposit_paid ?? false),
                'paid_installments' => $modulePaidInstallments,
                'total_installments' => $moduleTotalInstallments,
                'pending_installments' => $modulePendingInstallments,
                'pending_amount' => $modulePendingAmount,
                'next_pending_installment' => $moduleNextPendingInstallment,
                'installments' => $moduleInstallmentRows,
                'return_countdown_days' => $returnCountdownDays,
                'expected_delivery_message' => $expectedDeliveryMessage,
                'delivery_mode' => $deliveryMode,
                'delivery_address' => (string) ($requestForCard->delivery_address ?? ''),
                'courier_tracking_id' => (string) ($requestForCard->courier_tracking_id ?? ''),
            ];
        }

        $courses = $eligibleEnrollments;

        $now = Carbon::now();
        $courseCards = $activeCourses->map(function ($course) use ($enrollmentsByCourseId, $now) {
            $enrollment = $enrollmentsByCourseId[(int) $course->id] ?? null;
            $state = 'not_enrolled';

            if ($enrollment) {
                $status = (string) ($enrollment->status ?? '');
                if ($status === 'pending') {
                    $state = 'pending';
                } elseif ($status === 'expired') {
                    $state = 'expired';
                } elseif ($status === 'enrolled') {
                    $expiresAt = $enrollment->access_expires_at;
                    if ($expiresAt !== null && Carbon::parse($expiresAt)->lt($now)) {
                        $state = 'expired';
                    } else {
                        $state = 'enrolled_active';
                    }
                }
            }

            return (object) [
                'course' => $course,
                'enrollment' => $enrollment,
                'state' => $state,
            ];
        });

        $progressByCourseId = [];
        $courseIds = $eligibleEnrollments->pluck('course_id')->map(fn ($v) => (int) $v)->unique()->values()->toArray();
        if (!empty($courseIds)) {
            $totals = CourseLesson::visibleForStudent()
                ->whereIn('course_id', $courseIds)
                ->selectRaw('course_id, COUNT(*) as total')
                ->groupBy('course_id')
                ->get();

            $totalByCourseId = [];
            foreach ($totals as $t) {
                $totalByCourseId[(int) $t->course_id] = (int) $t->total;
            }

            $completed = CourseLessonProgress::where('user_id', $userId)
                ->whereIn('course_id', $courseIds)
                ->whereNotNull('completed_at')
                ->selectRaw('course_id, COUNT(*) as completed')
                ->groupBy('course_id')
                ->get();

            $completedByCourseId = [];
            foreach ($completed as $c) {
                $completedByCourseId[(int) $c->course_id] = (int) $c->completed;
            }

            foreach ($courseIds as $cid) {
                $total = $totalByCourseId[(int) $cid] ?? 0;
                $done = $completedByCourseId[(int) $cid] ?? 0;
                $percent = $total > 0 ? (int) round(($done / $total) * 100) : 0;
                $progressByCourseId[(int) $cid] = (object) [
                    'completed' => $done,
                    'total' => $total,
                    'percent' => $percent,
                ];
            }
        }

        // Per-course fee summary: fetch all student_fee ids then load (all rows preserved)
        $eligibleEnrollmentIds = $summaryEnrollmentIds;
        $studentFeeIds = empty($eligibleEnrollmentIds)
            ? []
            : StudentFee::whereIn('enrollment_id', $eligibleEnrollmentIds)->orderBy('id')->pluck('id')->toArray();
        $studentFees = StudentFee::whereIn('id', $studentFeeIds)
            ->with(['enrollment.course:id,title', 'installments', 'additionalFees'])
            ->orderBy('id')
            ->get();

        // Build list with [] only — no key by course_id; never overwrite; one entry per row
        $courseFeeSummaries = [];
        foreach ($studentFees as $sf) {
            $paid = (float) $sf->installments->where('status', 'paid')->sum(function ($installment) {
                return (float) ($installment->paid_amount ?? $installment->amount ?? 0);
            });
            $total = $sf->payableTotal($sf->additionalFees);
            $courseFeeSummaries[] = (object) [
                'courseName'   => $sf->enrollment?->course?->title ?? '—',
                'courseId'     => $sf->enrollment?->course_id,
                'studentFeeId' => $sf->id,
                'totalFee'     => $total,
                'paidAmount'   => $paid,
                'pendingAmount'=> max(0, $total - $paid),
            ];
        }
        // Pass plain array with sequential keys so view iterates all items (no single-object iteration)
        $courseFeeSummaries = array_values($courseFeeSummaries);

        // Fee alert at runtime: pending installments only, one strongest message (no DB writes)
        $feeAlert = $this->computeFeeAlert($studentFees);

        $recentPayments = Payment::where('user_id', $userId)
            ->orderByDesc('paid_at')
            ->limit(5)
            ->get();

        $mainExamFillUrl = null;
        $mainExamStartUrl = null;
        $mainExamCreds = null;
        $showMainExamFill = false;
        $showMainExamStart = false;
        $admissionFormStatus = null;
        $mainExamFormStatus = null;
        $admissionSessions = collect();
        $defaultAdmissionSessionId = null;
        $admissionSessionName = null;

        if ($user && method_exists($user, 'isStudent') && $user->isStudent()) {
            $adminId = (int) ($user->admin_id ?? 0);
            if ($adminId > 0) {
                $admissionSessions = AdmissionSession::query()
                    ->where('admin_id', $adminId)
                    ->where('is_active', true)
                    ->orderByDesc('start_date')
                    ->orderByDesc('id')
                    ->get(['id', 'session_name', 'start_date', 'end_date', 'late_admission_fee']);

                if ($admissionSessions->isNotEmpty()) {
                    $currentSessionId = (int) ($user->admission_session_id ?? 0);
                    $defaultAdmissionSessionId = $currentSessionId > 0 && $admissionSessions->contains('id', $currentSessionId)
                        ? $currentSessionId
                        : (int) ($admissionSessions->first()->id ?? 0);
                }
            }

            $latestAdmissionSubmission = AdmissionSubmission::query()
                ->where('student_id', (int) $userId)
                ->orderByDesc('id')
                ->first();
            $admissionFormStatus = $latestAdmissionSubmission
                ? trim((string) ($latestAdmissionSubmission->status ?? ''))
                : null;
            if ($admissionFormStatus === '') {
                $admissionFormStatus = null;
            }

            $latestExamSubmission = ExamSubmission::query()
                ->where('student_id', (int) $userId)
                ->orderByDesc('id')
                ->first();
            $mainExamFormStatus = $latestExamSubmission
                ? trim((string) ($latestExamSubmission->status ?? ''))
                : null;
            if ($mainExamFormStatus === '') {
                $mainExamFormStatus = null;
            }

            if ((int) ($user->admission_session_id ?? 0) > 0) {
                $admissionSessionName = AdmissionSession::query()
                    ->where('id', (int) $user->admission_session_id)
                    ->where('admin_id', (int) ($user->admin_id ?? 0))
                    ->value('session_name');
            }

            $profileDone = Schema::hasColumn('users', 'profile_completed') ? (bool) ($user->profile_completed ?? false) : false;
            $docsDone = Schema::hasColumn('users', 'documents_completed') ? (bool) ($user->documents_completed ?? false) : false;

            $primaryEnrollment = Enrollment::query()
                ->where('user_id', (int) $userId)
                ->where('status', 'enrolled')
                ->orderByDesc('id')
                ->first();

            $courseId = (int) ($primaryEnrollment->course_id ?? 0);

            if ($courseId > 0 && $profileDone && $docsDone) {
                $form = ExamForm::query()
                    ->where('course_id', $courseId)
                    ->where('is_enabled', true)
                    ->whereDate('start_date', '<=', now()->toDateString())
                    ->whereDate('end_date', '>=', now()->toDateString())
                    ->orderByDesc('id')
                    ->first();

                if ($form) {
                    $feeCompleted = StudentFee::query()
                        ->where('student_id', (int) $userId)
                        ->where('course_id', $courseId)
                        ->where('status', 'completed')
                        ->exists();

                    $activeSubmissionExists = ExamSubmission::query()
                        ->where('student_id', (int) $userId)
                        ->where('exam_form_id', (int) $form->id)
                        ->whereIn('status', ['under_review', 'approved'])
                        ->exists();

                    if ($feeCompleted && !$activeSubmissionExists && Route::has('student.main-exam.form')) {
                        $showMainExamFill = true;
                        $mainExamFillUrl = route('student.main-exam.form', $form);
                    }
                }

                $approvedReleased = ExamSubmission::query()
                    ->where('student_id', (int) $userId)
                    ->where('course_id', $courseId)
                    ->where('status', 'approved')
                    ->where('credentials_released', true)
                    ->orderByDesc('id')
                    ->first();

                if ($approvedReleased && trim((string) ($approvedReleased->exam_link ?? '')) !== '') {
                    $pwd = null;
                    try {
                        $enc = (string) ($approvedReleased->exam_login_password ?? '');
                        if ($enc !== '') {
                            $pwd = Crypt::decryptString($enc);
                        }
                    } catch (\Throwable $e) {
                        $pwd = null;
                    }

                    $showMainExamStart = true;
                    $mainExamStartUrl = (string) ($approvedReleased->exam_link ?? '');
                    $mainExamCreds = (object) [
                        'exam_link' => (string) ($approvedReleased->exam_link ?? ''),
                        'exam_login_id' => (string) ($approvedReleased->exam_login_id ?? ''),
                        'exam_login_password' => $pwd,
                    ];
                }
            }
        }

        $showAdmissionPopup = false;
        $admissionUrl = null;
        $admissionPopupDismissible = true;
        $admissionPrefillProgrammeName = '';
        $admissionPrefillCandidateName = '';
        if ($user && method_exists($user, 'isStudent') && $user->isStudent()) {
            $hasEnrollment = Enrollment::query()->where('user_id', (int) $userId)->exists();

            $admissionPrefillCandidateName = (string) ($user->name ?? '');
            if ($hasEnrollment) {
                $latestEnrollment = Enrollment::query()
                    ->where('user_id', (int) $userId)
                    ->with('course:id,title')
                    ->orderByDesc('id')
                    ->first();

                $admissionPrefillProgrammeName = (string) ($latestEnrollment?->course?->title ?? '');
            }

            $profileDone = Schema::hasColumn('users', 'profile_completed') ? (bool) ($user->profile_completed ?? false) : true;
            $docsDone = Schema::hasColumn('users', 'documents_completed') ? (bool) ($user->documents_completed ?? false) : true;

            $admissionIncomplete = (!$profileDone || !$docsDone)
                || ((string) ($user->student_status ?? 'REGISTERED') !== 'ACTIVE');

            $postFeeLoginCount = (int) ($user->admission_post_fee_login_count ?? 0);
            $admissionPopupDismissible = $postFeeLoginCount <= 3;

            $seenKey = 'admission_popup_seen_post_fee_' . $postFeeLoginCount;
            $alreadySeenThisLogin = (bool) request()->session()->get($seenKey, false);

            if ($hasEnrollment && $admissionFeePaid && $admissionIncomplete && !$alreadySeenThisLogin) {
                $showAdmissionPopup = true;
                if (Route::has('student.admission.form')) {
                    $admissionUrl = route('student.admission.form');
                }

                request()->session()->put($seenKey, true);
            }
        }

        return view('student.dashboard', [
            'blocked' => $blocked,
            'enrolledCoursesCount' => $enrolledCoursesCount,
            'totalFee' => $totalFee,
            'paidAmount' => $paidAmount,
            'dueAmount' => $dueAmount,
            'feeAlert' => $feeAlert,
            'courses' => $courses,
            'courseCards' => $courseCards,
            'progressByCourseId' => $progressByCourseId,
            'studentFees' => $studentFees,
            'recentPayments' => $recentPayments,
            'introVideoUrl' => $introVideoUrl,
            'needsIntroVideo' => $needsIntroVideo,
            'noticeBlocks' => $noticeBlocks,
            'showAdmissionPopup' => $showAdmissionPopup,
            'admissionUrl' => $admissionUrl,
            'admissionPopupDismissible' => $admissionPopupDismissible,
            'admissionPrefillProgrammeName' => $admissionPrefillProgrammeName,
            'admissionPrefillCandidateName' => $admissionPrefillCandidateName,
            'showMainExamFill' => $showMainExamFill,
            'mainExamFillUrl' => $mainExamFillUrl,
            'showMainExamStart' => $showMainExamStart,
            'mainExamStartUrl' => $mainExamStartUrl,
            'mainExamCreds' => $mainExamCreds,
            'admissionFormStatus' => $admissionFormStatus,
            'mainExamFormStatus' => $mainExamFormStatus,
            'admissionSessions' => $admissionSessions,
            'defaultAdmissionSessionId' => $defaultAdmissionSessionId,
            'admissionSessionName' => $admissionSessionName,
            'computerModuleCard' => $computerModuleCard,
            'completedComputerModuleRequests' => $completedComputerModuleRequests,
        ]);
    }

    /**
     * Compute a single fee alert from pending installments (runtime only, no DB writes).
     * Priority: overdue > due today > due in 1–3 days.
     */
    private function computeFeeAlert($studentFees): ?string
    {
        $pendingInstallments = collect();
        foreach ($studentFees as $sf) {
            foreach ($sf->installments ?? [] as $inst) {
                if (($inst->status ?? '') === 'pending' && $inst->due_date) {
                    $pendingInstallments->push($inst);
                }
            }
        }

        if ($pendingInstallments->isEmpty()) {
            return null;
        }

        if ($pendingInstallments->contains(fn ($i) => method_exists($i, 'dueState') && $i->dueState() === 'overdue')) {
            return '❗ Fee overdue';
        }

        if ($pendingInstallments->contains(fn ($i) => method_exists($i, 'dueState') && $i->dueState() === 'due_today')) {
            return '⏰ Fee due today';
        }

        $today = Carbon::today();
        $nearestUpcoming = $pendingInstallments
            ->filter(fn ($i) => method_exists($i, 'dueState') ? $i->dueState() === 'upcoming' : false)
            ->sortBy(fn ($i) => $i->due_date ? $i->due_date->copy()->startOfDay()->format('Y-m-d') : '9999-12-31')
            ->first();

        if ($nearestUpcoming && $nearestUpcoming->due_date) {
            $nearest = $nearestUpcoming->due_date->copy()->startOfDay();
            $days = (int) $today->diffInDays($nearest, false);
            if ($days >= 1 && $days <= 3) {
                return '⚠️ Next fee due in ' . $days . ' day' . ($days > 1 ? 's' : '');
            }
        }

        return null;
    }
}
