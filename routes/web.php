<?php

use App\Http\Controllers\Admin\AdminDashboardController as AdminAdminDashboardController;
use App\Http\Controllers\Admin\CourseController as AdminCourseController;
use App\Http\Controllers\Admin\EnrollmentController as AdminEnrollmentController;
use App\Http\Controllers\Admin\FeeController as AdminFeeController;
use App\Http\Controllers\Admin\AdminFeeController as AdminFeeControllerNew;
use App\Http\Controllers\Admin\InstallmentController;
use App\Http\Controllers\Admin\AdminStudentFeeController;
use App\Http\Controllers\Admin\StudentFeeController as AdminStudentFeeControllerNew;
use App\Http\Controllers\Admin\StudentInstallmentController;
use App\Http\Controllers\Admin\CourseLateFeeRuleController;
use App\Http\Controllers\Admin\LateFeeRuleController;
use App\Http\Controllers\Admin\LessonController as AdminLessonController;
use App\Http\Controllers\Admin\PanchayatController as AdminPanchayatController;
use App\Http\Controllers\Admin\RazorpayController as AdminRazorpayController;
use App\Http\Controllers\Admin\AdminCourseSectionController;
use App\Http\Controllers\Admin\AdminCourseLessonController;
use App\Http\Controllers\Admin\CourseLessonPdfController as AdminCourseLessonPdfController;
use App\Http\Controllers\Admin\LessonPdfController as AdminLessonPdfController;
use App\Http\Controllers\Admin\StudentController as AdminStudentController;
use App\Http\Controllers\Admin\StudentManagementController;
use App\Http\Controllers\Admin\UserController as AdminUserController;
use App\Http\Controllers\Admin\AdminProfileController;
use App\Http\Controllers\AdminDashboardController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\SlugLoginController;
use App\Http\Controllers\Admin\CourseNoticeBlockController;
use App\Http\Controllers\Panchayat\StudentController as PanchayatStudentController;
use App\Http\Controllers\PanchayatDashboardController;
use App\Http\Controllers\RazorpayWebhookController;
use App\Http\Controllers\Student\CourseController as StudentCourseController;
use App\Http\Controllers\Student\EnrollmentController as StudentEnrollmentController;
use App\Http\Controllers\Student\FeeController as StudentFeeController;
use App\Http\Controllers\Student\LessonController as StudentLessonController;
use App\Http\Controllers\Student\CourseLessonProgressController;
use App\Http\Controllers\Student\PaymentController as StudentPaymentController;
use App\Http\Controllers\Student\CourseContentController as StudentCourseContentController;
use App\Http\Controllers\Student\CourseLessonPdfController as StudentCourseLessonPdfController;
use App\Http\Controllers\Student\LessonPdfController as StudentLessonPdfController;
use App\Http\Controllers\StudentDashboardController;
use App\Http\Controllers\SuperAdminDashboardController;
use App\Http\Controllers\SuperAdmin\AdminManagementController;
use App\Http\Controllers\SuperAdmin\FeeController as SuperAdminFeeController;
use App\Http\Controllers\Panchayat\PanchayatDashboardController as PanchayatPanchayatDashboardController;
use App\Http\Controllers\Admin\CourseProgressController;
use App\Http\Controllers\Admin\ExamController as AdminExamController;
use App\Http\Controllers\Admin\ExamAttemptController as AdminExamAttemptController;
use App\Http\Controllers\Admin\MainExamFormController as AdminMainExamFormController;
use App\Http\Controllers\Admin\MainExamSubmissionController as AdminMainExamSubmissionController;
use App\Http\Controllers\Admin\AdminPreviewController;
use App\Http\Controllers\Admin\AdmissionSubmissionController as AdminAdmissionSubmissionController;
use App\Http\Controllers\Admin\AdmissionSessionController as AdminAdmissionSessionController;
use App\Http\Controllers\Admin\ComputerModuleProductController as AdminComputerModuleProductController;
use App\Http\Controllers\Admin\ComputerModuleRequestController as AdminComputerModuleRequestController;
use App\Http\Controllers\Admin\StudentReportController as AdminStudentReportController;
use App\Http\Controllers\Admin\FeeCollectionReportController as AdminFeeCollectionReportController;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Student\ExamAttemptController as StudentExamAttemptController;
use App\Http\Controllers\Student\AdmissionController as StudentAdmissionController;
use App\Http\Controllers\Student\ComputerModuleController as StudentComputerModuleController;
use App\Http\Controllers\Student\MainExamFormController as StudentMainExamFormController;
use App\Http\Controllers\Admin\DashboardChatController as AdminDashboardChatController;
use App\Http\Controllers\Student\DashboardChatController as StudentDashboardChatController;
use App\Http\Controllers\StudentAIChatController;

Route::get('/', function () {
    if (auth()->check()) {
        $user = auth()->user();
        if ($user->isSuperAdmin()) {
            return redirect('/super-admin/dashboard');
        }
        if ($user->isAdmin()) {
            return redirect('/admin/dashboard');
        }
        if ($user->isPanchayat()) {
            return redirect('/panchayat/dashboard');
        }
        return redirect('/student/dashboard');
    }
    return view('auth.login');
});

Route::get('/test-youtube', function () {

    $input = request()->query('url') ?? request()->query('id') ?? 'rSh0Y0fgJ8Y';

    $extractVideoId = function (string $value): ?string {
            $value = trim($value);
            if ($value === '') {
                return null;
            }

            if (preg_match('/^[A-Za-z0-9_-]{11}$/', $value)) {
                return $value;
            }

            $parts = @parse_url($value);
            $host = strtolower($parts['host'] ?? '');
            $path = $parts['path'] ?? '';
            $id = null;

            if ($host && str_contains($host, 'youtu.be')) {
                $id = trim($path, '/');
            }
            elseif ($host && str_contains($host, 'youtube.com')) {
                if (str_starts_with($path, '/watch')) {
                    $query = [];
                    parse_str($parts['query'] ?? '', $query);
                    $id = $query['v'] ?? null;
                }
                elseif (str_starts_with($path, '/embed/')) {
                    $id = trim(substr($path, strlen('/embed/')), '/');
                }
                elseif (str_starts_with($path, '/shorts/')) {
                    $id = trim(substr($path, strlen('/shorts/')), '/');
                }
            }

            if (!is_string($id) || $id === '') {
                return null;
            }

            $id = preg_replace('/[^A-Za-z0-9_-]/', '', $id);
            if (!is_string($id) || !preg_match('/^[A-Za-z0-9_-]{11}$/', $id)) {
                return null;
            }

            return $id;
        }
            ;

        $videoId = $extractVideoId((string)$input);
        if (!$videoId) {
            return response('Invalid videoId. Provide an 11-character YouTube video ID or a supported YouTube URL.', 400)
            ->header('Content-Type', 'text/plain');
        }

        $response = Http::get('https://www.googleapis.com/youtube/v3/videos', [
            'part' => 'contentDetails',
            'id' => $videoId,
            'key' => env('YOUTUBE_API_KEY'),
        ]);

        if ($response->failed()) {
            return response()->json([
            'status' => $response->status(),
            'error' => $response->json(),
            ], 400);
        }

        $json = $response->json();
        $duration = $json['items'][0]['contentDetails']['duration'] ?? null;

        if (!$duration) {
            return response('Valid API key. Video not found or not accessible (private/deleted/region).', 404)
            ->header('Content-Type', 'text/plain');
        }

        return response((string)$duration, 200)->header('Content-Type', 'text/plain');
    });

Route::post('/razorpay/webhook', [RazorpayWebhookController::class , 'handle'])->name('razorpay.webhook.web');

Route::middleware('guest')->group(function () {
    Route::middleware('admin.slug')->group(function () {
            Route::get('/{slug}/login', [SlugLoginController::class , 'show'])
                ->where(['slug' => '[a-z0-9][a-z0-9\-]{0,149}'])
                ->name('slug.login');
            Route::post('/{slug}/login', [SlugLoginController::class , 'login'])
                ->where(['slug' => '[a-z0-9][a-z0-9\-]{0,149}']);

            Route::get('/{slug}/register', [SlugLoginController::class , 'showRegister'])
                ->where(['slug' => '[a-z0-9][a-z0-9\-]{0,149}'])
                ->name('slug.register');
            Route::post('/{slug}/register', [SlugLoginController::class , 'register'])
                ->where(['slug' => '[a-z0-9][a-z0-9\-]{0,149}']);
        }
        );

        Route::get('/login', [AuthController::class , 'showLogin'])->name('login');
        Route::post('/login', [AuthController::class , 'login']);
        Route::get('/login/register', function () {
            return redirect()->route('register');
        }
        );
        Route::get('/register', [AuthController::class , 'showRegister'])->name('register');
        Route::post('/register', [AuthController::class , 'register']);
    });

Route::middleware(['auth', 'user.exists'])->group(function () {
    Route::post('/logout', [AuthController::class , 'logout'])->name('logout');

    // Super Admin Dashboard (only super_admin can access)
    Route::middleware('role_only:super_admin')->prefix('super-admin')->name('super-admin.')->group(function () {
            Route::get('/dashboard', [SuperAdminDashboardController::class , 'index'])->name('dashboard');
            Route::get('/admins', [AdminManagementController::class , 'index'])->name('admins.index');
            Route::get('/admins/create', [AdminManagementController::class , 'create'])->name('admins.create');
            Route::post('/admins', [AdminManagementController::class , 'store'])->name('admins.store');
            Route::get('/admins/{admin}/edit', [AdminManagementController::class , 'edit'])->name('admins.edit');
            Route::put('/admins/{admin}', [AdminManagementController::class , 'update'])->name('admins.update');
            Route::delete('/admins/{admin}', [AdminManagementController::class , 'destroy'])->name('admins.destroy');
            Route::get('/students', [StudentManagementController::class , 'index'])->name('students.index');
            Route::delete('/students/{student}', [StudentManagementController::class , 'destroy'])->name('students.destroy');

            // Super Admin Fee Routes (READ ONLY - GET only)
            Route::get('/fees', [SuperAdminFeeController::class , 'index'])->name('fees.index');
            Route::get('/courses/{course}/fees', [SuperAdminFeeController::class , 'showCourseFee'])->name('courses.fees.show');
            Route::get('/payments', [SuperAdminFeeController::class , 'payments'])->name('fees.payments');
        }
        );

        // Admin Dashboard (admin + super_admin can access; super_admin is read-only)
        Route::middleware(['role:admin,super_admin', 'block.super.admin.modifications'])->prefix('admin')->name('admin.')->group(function () {
            Route::get('/dashboard', [AdminAdminDashboardController::class , 'index'])->name('dashboard');
            Route::get('/chat/students', [AdminDashboardChatController::class , 'students'])->name('chat.students');
            Route::get('/chat/conversation', [AdminDashboardChatController::class , 'conversation'])->name('chat.conversation');
            Route::post('/chat/send-personal', [AdminDashboardChatController::class , 'sendPersonal'])->name('chat.send-personal');
            Route::post('/chat/send-group', [AdminDashboardChatController::class , 'sendGroup'])->name('chat.send-group');
            Route::get('/profile', [AdminProfileController::class , 'edit'])->name('profile.edit');
            Route::put('/profile', [AdminProfileController::class , 'update'])->name('profile.update');
            Route::resource('courses', AdminCourseController::class);
            Route::resource('users', AdminUserController::class);
            Route::resource('panchayats', AdminPanchayatController::class);
            Route::get('/students', [StudentManagementController::class , 'index'])->name('students.index');
            Route::get('/students/create', [StudentManagementController::class , 'create'])->name('students.create');
            Route::post('/students', [StudentManagementController::class , 'store'])->name('students.store');
            Route::get('/students/{student}', [StudentManagementController::class , 'show'])->name('students.show');
            Route::get('/students/{student}/edit', [StudentManagementController::class , 'edit'])->name('students.edit');
            Route::put('/students/{student}', [StudentManagementController::class , 'update'])->name('students.update');
            Route::delete('/students/{student}', [StudentManagementController::class , 'destroy'])->name('students.destroy');
            Route::get('/students/{student}/assign-course', [StudentManagementController::class , 'assignCourse'])->name('students.assign-course');
            Route::post('/students/{student}/assign-course', [StudentManagementController::class , 'storeCourseAssignment'])->name('students.store-course-assignment');
            Route::delete('/students/{student}/enrollments/{enrollment}', [StudentManagementController::class , 'destroyEnrollment'])->name('students.enrollments.destroy');
            Route::post('/students/{student}/assign-panchayat', [AdminStudentController::class , 'assignPanchayat'])->name('students.assign-panchayat');
            Route::get('/students/{student}/fees', [AdminStudentFeeControllerNew::class , 'index'])->name('students.fees.index');
            Route::get('/computer-module/products', [AdminComputerModuleProductController::class , 'index'])->name('computer-module.products.index');
            Route::post('/computer-module/products', [AdminComputerModuleProductController::class , 'store'])->name('computer-module.products.store');
            Route::put('/computer-module/products/{product}', [AdminComputerModuleProductController::class , 'update'])->name('computer-module.products.update');
            Route::delete('/computer-module/products/{product}', [AdminComputerModuleProductController::class , 'destroy'])->name('computer-module.products.destroy');
            Route::get('/computer-module/requests', [AdminComputerModuleRequestController::class , 'index'])->name('computer-module.requests.index');
            Route::post('/computer-module/requests/{computerRequest}/status', [AdminComputerModuleRequestController::class , 'updateStatus'])->name('computer-module.requests.status');
            Route::post('/computer-module/requests/{computerRequest}/installments/{computerInstallment}/unpaid', [AdminComputerModuleRequestController::class , 'markInstallmentUnpaid'])->name('computer-module.requests.installments.unpaid');
            Route::put('/computer-module/requests/{computerRequest}/installments/{computerInstallment}', [AdminComputerModuleRequestController::class , 'updateInstallment'])->name('computer-module.requests.installments.update');
            Route::delete('/computer-module/requests/{computerRequest}/installments/{computerInstallment}', [AdminComputerModuleRequestController::class , 'destroyInstallment'])->name('computer-module.requests.installments.destroy');
            Route::get('/computer-module/requests/export', [AdminComputerModuleRequestController::class , 'export'])->name('computer-module.requests.export');
            Route::post('/students/{student}/fees/assign/{course}', [AdminStudentFeeControllerNew::class , 'assign'])->name('students.fees.assign');
            Route::get('/enrollments', [AdminEnrollmentController::class , 'index'])->name('enrollments.index');
            Route::post('/enrollments/{enrollment}/toggle', [AdminEnrollmentController::class , 'toggleStatus'])->name('enrollments.toggle');
            Route::delete('/enrollments/{enrollment}', [AdminEnrollmentController::class , 'destroy'])->name('enrollments.destroy');

            Route::get('/admission-submissions', [AdminAdmissionSubmissionController::class , 'index'])->name('admission-submissions.index');
            Route::get('/admission-submissions/{submission}', [AdminAdmissionSubmissionController::class , 'show'])->name('admission-submissions.show');
            Route::get('/admission-submissions/{submission}/documents/{key}', [AdminAdmissionSubmissionController::class , 'document'])
                ->where('key', '[A-Za-z0-9_\-]+')
                ->name('admission-submissions.documents.show');
            Route::get('/admission-submissions/{submission}/documents/{key}/download', [AdminAdmissionSubmissionController::class , 'documentDownload'])
                ->where('key', '[A-Za-z0-9_\-]+')
                ->name('admission-submissions.documents.download');
            Route::post('/admission-submissions/{submission}/approve', [AdminAdmissionSubmissionController::class , 'approve'])->name('admission-submissions.approve');
            Route::post('/admission-submissions/{submission}/reject', [AdminAdmissionSubmissionController::class , 'reject'])->name('admission-submissions.reject');
            Route::delete('/admission-submissions/{submission}', [AdminAdmissionSubmissionController::class , 'destroy'])->name('admission-submissions.destroy');
            Route::get('/admission-sessions', [AdminAdmissionSessionController::class , 'index'])->name('admission-sessions.index');
            Route::post('/admission-sessions', [AdminAdmissionSessionController::class , 'store'])->name('admission-sessions.store');
            Route::put('/admission-sessions/{admissionSession}', [AdminAdmissionSessionController::class , 'update'])->name('admission-sessions.update');
            Route::post('/admission-sessions/{admissionSession}/toggle-status', [AdminAdmissionSessionController::class , 'toggleStatus'])->name('admission-sessions.toggle-status');
            Route::delete('/admission-sessions/{admissionSession}', [AdminAdmissionSessionController::class , 'destroy'])->name('admission-sessions.destroy');

            Route::get('/reports/students', [AdminStudentReportController::class , 'index'])->name('reports.students.index');
            Route::get('/reports/fee-collection', [AdminFeeCollectionReportController::class , 'index'])->name('reports.fee-collection.index');
            Route::get('/courses/{course}/lessons', [AdminLessonController::class , 'index'])->name('courses.lessons.index');
            Route::post('/courses/{course}/lessons', [AdminLessonController::class , 'store'])->name('courses.lessons.store');
            Route::post('/courses/{course}/lessons/pdf', [AdminLessonController::class , 'storePdfQuick'])->name('courses.lessons.pdf.store');
            Route::get('/courses/{course}/lessons/{lesson}', [AdminLessonController::class , 'show'])->name('courses.lessons.show');
            Route::get('/courses/{course}/lessons/{lesson}/edit', [AdminLessonController::class , 'edit'])->name('courses.lessons.edit');
            Route::put('/courses/{course}/lessons/{lesson}', [AdminLessonController::class , 'update'])->name('courses.lessons.update');
            Route::delete('/courses/{course}/lessons/{lesson}', [AdminLessonController::class , 'destroy'])->name('courses.lessons.destroy');

            Route::get('/courses/{course}/lessons/{lesson}/pdf/view', [AdminLessonPdfController::class , 'view'])->name('courses.lessons.pdf.view');
            Route::get('/courses/{course}/lessons/{lesson}/pdf/download', [AdminLessonPdfController::class , 'download'])->name('courses.lessons.pdf.download');

            Route::get('/courses/{course}/sections', [AdminCourseSectionController::class , 'index'])->name('courses.sections.index');
            Route::get('/courses/{course}/sections/create', [AdminCourseSectionController::class , 'create'])->name('courses.sections.create');
            Route::post('/courses/{course}/sections', [AdminCourseSectionController::class , 'store'])->name('courses.sections.store');
            Route::get('/courses/{course}/sections/{courseSection}/edit', [AdminCourseSectionController::class , 'edit'])->name('courses.sections.edit');
            Route::put('/courses/{course}/sections/{courseSection}', [AdminCourseSectionController::class , 'update'])->name('courses.sections.update');
            Route::delete('/courses/{course}/sections/{courseSection}', [AdminCourseSectionController::class , 'destroy'])->name('courses.sections.destroy');

            Route::get('/courses/{course}/sections/{courseSection}/lessons', [AdminCourseLessonController::class , 'index'])->name('courses.sections.lessons.index');
            Route::get('/courses/{course}/sections/{courseSection}/lessons/create', [AdminCourseLessonController::class , 'create'])->name('courses.sections.lessons.create');
            Route::post('/courses/{course}/sections/{courseSection}/lessons', [AdminCourseLessonController::class , 'store'])->name('courses.sections.lessons.store');
            Route::post('/courses/{course}/sections/{courseSection}/lessons/pdf', [AdminCourseLessonController::class , 'storePdfQuick'])->name('courses.sections.lessons.pdf.store');
            Route::get('/courses/{course}/sections/{courseSection}/lessons/{courseLesson}/edit', [AdminCourseLessonController::class , 'edit'])->name('courses.sections.lessons.edit');
            Route::put('/courses/{course}/sections/{courseSection}/lessons/{courseLesson}', [AdminCourseLessonController::class , 'update'])->name('courses.sections.lessons.update');
            Route::delete('/courses/{course}/sections/{courseSection}/lessons/{courseLesson}', [AdminCourseLessonController::class , 'destroy'])->name('courses.sections.lessons.destroy');

            Route::get('/courses/{course}/sections/{courseSection}/lessons/{courseLesson}/pdf/view', [AdminCourseLessonPdfController::class , 'view'])->name('courses.sections.lessons.pdf.view');
            Route::get('/courses/{course}/sections/{courseSection}/lessons/{courseLesson}/pdf/download', [AdminCourseLessonPdfController::class , 'download'])->name('courses.sections.lessons.pdf.download');

            Route::get('/courses/{course}/progress', [CourseProgressController::class , 'index'])->name('courses.progress.index');
            Route::get('/courses/late-fee-rules', [CourseLateFeeRuleController::class , 'index'])->name('courses.late-fee-rules.index');
            Route::post('/courses/late-fee-rules', [CourseLateFeeRuleController::class , 'store'])->name('courses.late-fee-rules.store');
            Route::get(
                '/student-fees/{studentFee}/installments',
            [StudentInstallmentController::class , 'index']
            )->name('student-fees.installments.index');
            Route::post('/student-fees/{studentFee}/installments', [StudentInstallmentController::class , 'store'])->name('student-fees.installments.store');
            Route::post('/installments/{installment}/mark-paid', [InstallmentController::class , 'markPaid'])->name('installments.mark_paid');
            Route::post('/installments/{installment}/mark-unpaid', [InstallmentController::class , 'markUnpaid'])->name('installments.mark_unpaid');
            Route::delete('/installments/{installment}', [AdminFeeController::class , 'deleteInstallment'])->name('course-installments.destroy');

            // Student Fees Routes
            Route::get('/student-fees', [AdminStudentFeeController::class , 'index'])->name('student-fees.index');
            Route::get('/students/{student}/assign-fee', [AdminStudentFeeController::class , 'createForStudent'])->name('student-fees.create-for-student');
            Route::post('/student-fees', [AdminStudentFeeController::class , 'store'])->name('student-fees.store');
            Route::get('/student-fees/{studentFee}', [AdminStudentFeeController::class , 'show'])->name('student-fees.show');
            Route::post('/student-fees/{studentFee}/split-installments', [AdminStudentFeeController::class , 'splitIntoInstallments'])->name('student-fees.split-installments');

            Route::post('/student-fees/recompute-statuses', [AdminStudentFeeController::class , 'recomputeAllStatuses'])
                ->name('student-fees.recompute-statuses');

            Route::post('/student-installments/{studentInstallment}/mark-paid', [StudentInstallmentController::class , 'markPaid'])->name('student-installments.mark-paid');
            Route::post('/student-installments/{studentInstallment}/mark-unpaid', [StudentInstallmentController::class , 'markUnpaid'])->name('student-installments.mark-unpaid');
            Route::get('/student-installments/{studentInstallment}/edit', [StudentInstallmentController::class , 'edit'])->name('student-installments.edit');
            Route::put('/student-installments/{studentInstallment}', [StudentInstallmentController::class , 'update'])->name('student-installments.update');
            Route::delete('/student-installments/{studentInstallment}', [StudentInstallmentController::class , 'destroy'])->name('installments.destroy');
            Route::get('/razorpay/settings', [AdminRazorpayController::class , 'settings'])->name('razorpay.settings');
            Route::post('/razorpay/settings', [AdminRazorpayController::class , 'updateSettings'])->name('razorpay.settings.update');
            Route::get('/late-fee-rules', [LateFeeRuleController::class , 'index'])->name('late-fee-rules.index');
            Route::post('/late-fee-rules/set-plan', [LateFeeRuleController::class , 'setPlan'])->name('late-fee-rules.set-plan');
            Route::get('/late-fee-rules/create', [LateFeeRuleController::class , 'create'])->name('late-fee-rules.create');
            Route::post('/late-fee-rules', [LateFeeRuleController::class , 'store'])->name('late-fee-rules.store');
            Route::get('/late-fee-rules/{id}/edit', [LateFeeRuleController::class , 'edit'])->name('late-fee-rules.edit');
            Route::put('/late-fee-rules/{id}', [LateFeeRuleController::class , 'update'])->name('late-fee-rules.update');
            Route::delete('/late-fee-rules/{id}', [LateFeeRuleController::class , 'destroy'])->name('late-fee-rules.destroy');

            Route::get('/course-notice-blocks', [CourseNoticeBlockController::class , 'index'])->name('course-notice-blocks.index');
            Route::get('/course-notice-blocks/create', [CourseNoticeBlockController::class , 'create'])->name('course-notice-blocks.create');
            Route::post('/course-notice-blocks', [CourseNoticeBlockController::class , 'store'])->name('course-notice-blocks.store');
            Route::get('/course-notice-blocks/{courseNoticeBlock}/edit', [CourseNoticeBlockController::class , 'edit'])->name('course-notice-blocks.edit');
            Route::put('/course-notice-blocks/{courseNoticeBlock}', [CourseNoticeBlockController::class , 'update'])->name('course-notice-blocks.update');
            Route::delete('/course-notice-blocks/{courseNoticeBlock}', [CourseNoticeBlockController::class , 'destroy'])->name('course-notice-blocks.destroy');

            // Exams
            Route::middleware(['deny.super_admin.exam'])->scopeBindings()->group(function () {
                    Route::get('/exams', [AdminExamController::class , 'index'])->name('exams.index');
                    Route::post('/exams', [AdminExamController::class , 'store'])->name('exams.store');
                    Route::put('/exams/{exam}', [AdminExamController::class , 'update'])->name('exams.update');
                    Route::delete('/exams/{exam}', [AdminExamController::class , 'destroy'])->name('exams.destroy');

                    // Exam Attempts moderation
                    Route::get('/exam-attempts', [AdminExamAttemptController::class , 'index'])->name('exam-attempts.index');
                    Route::post('/exam-attempts/{examAttempt}/approve', [AdminExamAttemptController::class , 'approve'])->name('exam-attempts.approve');
                    Route::post('/exam-attempts/{examAttempt}/reject', [AdminExamAttemptController::class , 'reject'])->name('exam-attempts.reject');
                    Route::post('/exam-attempts/{examAttempt}/override-score', [AdminExamAttemptController::class , 'overrideScore'])->name('exam-attempts.override-score');

                    // Enrollment access extension (used by exam module)
                    Route::post('/enrollments/{enrollment}/extend-access', [AdminExamAttemptController::class , 'extendEnrollmentAccess'])->name('enrollments.extend-access');
                }
                );

                // Main University Exam Form
                Route::get('/main-exam/forms', [AdminMainExamFormController::class , 'index'])->name('main-exam.forms.index');
                Route::post('/main-exam/forms', [AdminMainExamFormController::class , 'store'])->name('main-exam.forms.store');
                Route::put('/main-exam/forms/{examForm}', [AdminMainExamFormController::class , 'update'])->name('main-exam.forms.update');
                Route::delete('/main-exam/forms/{examForm}', [AdminMainExamFormController::class , 'destroy'])->name('main-exam.forms.destroy');

                Route::get('/main-exam/submissions', [AdminMainExamSubmissionController::class , 'index'])->name('main-exam.submissions.index');
                Route::get('/main-exam/submissions/{examSubmission}/signature', [AdminMainExamSubmissionController::class , 'signature'])->name('main-exam.submissions.signature');
                Route::get('/main-exam/submissions/{examSubmission}/signature/download', [AdminMainExamSubmissionController::class , 'signatureDownload'])->name('main-exam.submissions.signature.download');
                Route::post('/main-exam/submissions/{examSubmission}/approve', [AdminMainExamSubmissionController::class , 'approve'])->name('main-exam.submissions.approve');
                Route::post('/main-exam/submissions/{examSubmission}/reject', [AdminMainExamSubmissionController::class , 'reject'])->name('main-exam.submissions.reject');
                Route::delete('/main-exam/submissions/{examSubmission}', [AdminMainExamSubmissionController::class , 'destroy'])->name('main-exam.submissions.destroy');
                Route::post('/main-exam/submissions/{examSubmission}/force-approve', [AdminMainExamSubmissionController::class , 'forceApprove'])->name('main-exam.submissions.force-approve');
                Route::post('/main-exam/submissions/credentials/upload', [AdminMainExamSubmissionController::class , 'uploadCredentials'])->name('main-exam.submissions.credentials.upload');

                Route::get('/preview/admission', [AdminPreviewController::class , 'admission'])->name('preview.admission');
                Route::get('/preview/exam', [AdminPreviewController::class , 'exam'])->name('preview.exam');
            }
            );

            Route::middleware(['panchayat', 'panchayat.access'])->prefix('panchayat')->name('panchayat.')->group(function () {
            Route::get('/dashboard', [PanchayatDashboardController::class , 'dashboard'])->name('dashboard');
            Route::get('/students', [PanchayatStudentController::class , 'index'])->name('students.index');
            Route::get('/enrollments', [PanchayatStudentController::class , 'enrollments'])->name('enrollments.index');
        }
        );

        Route::middleware(['student', 'intro.video'])->prefix('student')->name('student.')->group(function () {
            Route::get('/intro-video', [\App\Http\Controllers\Student\IntroVideoController::class , 'show'])->name('intro-video.show');
            Route::post('/intro-video/complete', [\App\Http\Controllers\Student\IntroVideoController::class , 'complete'])->name('intro-video.complete');
            Route::get('/chat/messages', [StudentDashboardChatController::class , 'messages'])->name('chat.messages');
            Route::post('/chat/send', [StudentDashboardChatController::class , 'send'])->name('chat.send');
            Route::post('/ai/chat', [StudentAIChatController::class , 'chat'])
                ->middleware(['throttle:ai_chat_strict', 'throttle:ai_chat_hourly'])
                ->name('ai.chat');
            Route::get('/ai/sessions/{session}/history', [StudentAIChatController::class , 'history'])->name('ai.history');
            Route::get('/dashboard', [StudentDashboardController::class , 'dashboard'])->name('dashboard');
            Route::get('/visibility-status', [\App\Http\Controllers\Student\VisibilityController::class , 'status'])->name('visibility.status');

            Route::middleware(['student.enrolled'])->group(function () {
                    Route::get('/admission', [StudentAdmissionController::class , 'form'])->name('admission.form');
                    Route::post('/admission', [StudentAdmissionController::class , 'submit'])->name('admission.submit');
                    Route::post('/admission/modal', [StudentAdmissionController::class , 'submitModal'])->name('admission.modal.submit');
                }
                );

                // Main University Exam Form
                Route::middleware(['admission.complete'])->scopeBindings()->group(function () {
                    Route::get('/main-exam/forms/{examForm}', [StudentMainExamFormController::class , 'form'])->name('main-exam.form');
                    Route::post('/main-exam/forms/{examForm}', [StudentMainExamFormController::class , 'submit'])->name('main-exam.submit');
                    Route::get('/main-exam/submissions/{examSubmission}/signature', [StudentMainExamFormController::class , 'signature'])->name('main-exam.signature');
                }
                );

                Route::get('/courses', [StudentCourseController::class , 'index'])->name('courses.index');
                Route::get('/courses/{course}', [StudentCourseController::class , 'show'])->name('courses.show');
                Route::post('/courses/{course}/enroll', [StudentEnrollmentController::class , 'enroll'])->name('courses.enroll');
                Route::get('/courses/{course}/content', [StudentCourseContentController::class , 'show'])
                    ->name('courses.content.show');
                Route::get('/courses/{course}/lessons', [StudentLessonController::class , 'index'])
                    ->name('courses.lessons.index');
                Route::get('/courses/{course}/lessons/{courseLesson}', [StudentLessonController::class , 'showCourseLesson'])
                    ->name('courses.course-lessons.show');

                Route::post('/courses/{course}/lessons/{courseLesson}/complete', [CourseLessonProgressController::class , 'complete'])
                    ->name('courses.course-lessons.complete');
                Route::post('/courses/{course}/lessons/{courseLesson}/uncomplete', [CourseLessonProgressController::class , 'uncomplete'])
                    ->name('courses.course-lessons.uncomplete');

                Route::get('/courses/{course}/lessons/{courseLesson}/pdf/view', [StudentCourseLessonPdfController::class , 'view'])
                    ->name('courses.course-lessons.pdf.view');
                Route::get('/courses/{course}/lessons/{courseLesson}/pdf/download', [StudentCourseLessonPdfController::class , 'download'])
                    ->name('courses.course-lessons.pdf.download');

                Route::get('/courses/{course}/lessons/{lesson}/pdf/view', [StudentLessonPdfController::class , 'view'])
                    ->name('courses.lessons.pdf.view');
                Route::get('/courses/{course}/lessons/{lesson}/pdf/download', [StudentLessonPdfController::class , 'download'])
                    ->name('courses.lessons.pdf.download');
                Route::get('/lessons/{lesson}', [StudentLessonController::class , 'show'])
                    ->middleware(['lesson.access', 'fee.status'])
                    ->name('lessons.show');
                Route::get('/fees', [StudentFeeController::class , 'index'])
                    ->name('fees.index');
                Route::delete('/fees/enrollments/{enrollment}', [StudentFeeController::class , 'removeUnenrolled'])
                    ->name('fees.unenrolled.remove');
                Route::get('/computer-module', [StudentComputerModuleController::class , 'index'])->name('computer-module.index');
                Route::post('/computer-module/apply', [StudentComputerModuleController::class , 'apply'])->name('computer-module.apply');
                Route::get('/computer-module/installments/{computerInstallment}/pay', [StudentComputerModuleController::class , 'payInstallment'])
                    ->name('computer-module.installments.pay');
                Route::post('/computer-module/requests/{computerRequest}/return', [StudentComputerModuleController::class , 'requestReturn'])
                    ->name('computer-module.requests.return');
                Route::get('/pay/{installment}', [StudentPaymentController::class , 'pay'])
                    ->whereNumber('installment')
                    ->name('pay');

                // Exams (student)
                Route::middleware(['deny.super_admin.exam', 'admission.complete'])->scopeBindings()->group(function () {
                    Route::get('/exam-attempts', [StudentExamAttemptController::class , 'index'])->name('exam-attempts.index');
                    Route::post('/exams/{exam}/start', [StudentExamAttemptController::class , 'start'])->name('exams.start');
                    Route::post('/exam-attempts/{examAttempt}/submit', [StudentExamAttemptController::class , 'submit'])->name('exam-attempts.submit');
                }
                );
            }
            );
        });

Route::get('/ai-test', function () {
    return view('ai-chat');
});
