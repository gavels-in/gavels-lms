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
use App\Http\Controllers\Admin\StudentController as AdminStudentController;
use App\Http\Controllers\Admin\StudentManagementController;
use App\Http\Controllers\Admin\UserController as AdminUserController;
use App\Http\Controllers\AdminDashboardController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\Panchayat\StudentController as PanchayatStudentController;
use App\Http\Controllers\PanchayatDashboardController;
use App\Http\Controllers\RazorpayWebhookController;
use App\Http\Controllers\Student\CourseController as StudentCourseController;
use App\Http\Controllers\Student\EnrollmentController as StudentEnrollmentController;
use App\Http\Controllers\Student\FeeController as StudentFeeController;
use App\Http\Controllers\Student\LessonController as StudentLessonController;
use App\Http\Controllers\Student\PaymentController as StudentPaymentController;
use App\Http\Controllers\StudentDashboardController;
use App\Http\Controllers\SuperAdminDashboardController;
use App\Http\Controllers\SuperAdmin\AdminManagementController;
use App\Http\Controllers\SuperAdmin\FeeController as SuperAdminFeeController;
use App\Http\Controllers\Panchayat\PanchayatDashboardController as PanchayatPanchayatDashboardController;
use Illuminate\Support\Facades\Route;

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
    return redirect('/login');
});

Route::middleware('guest')->group(function () {
    Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
    Route::post('/login', [AuthController::class, 'login']);
    Route::get('/register', [AuthController::class, 'showRegister'])->name('register');
    Route::post('/register', [AuthController::class, 'register']);
});

Route::middleware('auth')->group(function () {
    Route::post('/logout', [AuthController::class, 'logout'])->name('logout');
    
    // Super Admin Dashboard (only super_admin can access)
    Route::middleware('role_only:super_admin')->prefix('super-admin')->name('super-admin.')->group(function () {
        Route::get('/dashboard', [SuperAdminDashboardController::class, 'index'])->name('dashboard');
        Route::get('/admins', [AdminManagementController::class, 'index'])->name('admins.index');
        Route::get('/admins/create', [AdminManagementController::class, 'create'])->name('admins.create');
        Route::post('/admins', [AdminManagementController::class, 'store'])->name('admins.store');
        Route::get('/admins/{admin}/edit', [AdminManagementController::class, 'edit'])->name('admins.edit');
        Route::put('/admins/{admin}', [AdminManagementController::class, 'update'])->name('admins.update');
        Route::delete('/admins/{admin}', [AdminManagementController::class, 'destroy'])->name('admins.destroy');
        Route::get('/students', [StudentManagementController::class, 'index'])->name('students.index');
        
        // Super Admin Fee Routes (READ ONLY - GET only)
        Route::get('/fees', [SuperAdminFeeController::class, 'index'])->name('fees.index');
        Route::get('/courses/{course}/fees', [SuperAdminFeeController::class, 'showCourseFee'])->name('courses.fees.show');
        Route::get('/payments', [SuperAdminFeeController::class, 'payments'])->name('fees.payments');
    });
    
    // Admin Dashboard (only admin can access)
    Route::middleware('role_only:admin')->prefix('admin')->name('admin.')->group(function () {
        Route::get('/dashboard', [AdminAdminDashboardController::class, 'index'])->name('dashboard');
        Route::resource('courses', AdminCourseController::class);
        Route::resource('users', AdminUserController::class);
        Route::resource('panchayats', AdminPanchayatController::class);
        Route::get('/students', [StudentManagementController::class, 'index'])->name('students.index');
        Route::get('/students/create', [StudentManagementController::class, 'create'])->name('students.create');
        Route::post('/students', [StudentManagementController::class, 'store'])->name('students.store');
        Route::get('/students/{student}', [StudentManagementController::class, 'show'])->name('students.show');
        Route::get('/students/{student}/edit', [StudentManagementController::class, 'edit'])->name('students.edit');
        Route::put('/students/{student}', [StudentManagementController::class, 'update'])->name('students.update');
        Route::delete('/students/{student}', [StudentManagementController::class, 'destroy'])->name('students.destroy');
        Route::get('/students/{student}/assign-course', [StudentManagementController::class, 'assignCourse'])->name('students.assign-course');
        Route::post('/students/{student}/assign-course', [StudentManagementController::class, 'storeCourseAssignment'])->name('students.store-course-assignment');
        Route::post('/students/{student}/assign-panchayat', [AdminStudentController::class, 'assignPanchayat'])->name('students.assign-panchayat');
        Route::get('/students/{student}/fees', [AdminStudentFeeControllerNew::class, 'index'])->name('students.fees.index');
        Route::post('/students/{student}/fees/assign/{course}', [AdminStudentFeeControllerNew::class, 'assign'])->name('students.fees.assign');
        Route::get('/enrollments', [AdminEnrollmentController::class, 'index'])->name('enrollments.index');
        Route::post('/enrollments/{enrollment}/toggle', [AdminEnrollmentController::class, 'toggleStatus'])->name('enrollments.toggle');
        Route::get('/courses/{course}/lessons', [AdminLessonController::class, 'index'])->name('courses.lessons.index');
        Route::get('/courses/{course}/lessons/create', [AdminLessonController::class, 'create'])->name('courses.lessons.create');
        Route::post('/courses/{course}/lessons', [AdminLessonController::class, 'store'])->name('courses.lessons.store');
        Route::get('/courses/{course}/lessons/{lesson}', [AdminLessonController::class, 'show'])->name('courses.lessons.show');
        Route::get('/courses/{course}/lessons/{lesson}/edit', [AdminLessonController::class, 'edit'])->name('courses.lessons.edit');
        Route::put('/courses/{course}/lessons/{lesson}', [AdminLessonController::class, 'update'])->name('courses.lessons.update');
        Route::delete('/courses/{course}/lessons/{lesson}', [AdminLessonController::class, 'destroy'])->name('courses.lessons.destroy');
        Route::get('/fees', function () {
            $courses = \App\Models\Course::with('fee')->get();
            return view('admin.fees.overview', compact('courses'));
        })->name('fees.index');
        Route::get('/courses/{course}/fees', [AdminFeeController::class, 'index'])->name('courses.fees.index');
        Route::get('/courses/late-fee-rules', [CourseLateFeeRuleController::class, 'index'])->name('courses.late-fee-rules.index');
        Route::post('/courses/late-fee-rules', [CourseLateFeeRuleController::class, 'store'])->name('courses.late-fee-rules.store');
        Route::middleware('block.super.admin.modifications')->group(function () {

            Route::get(
                '/student-fees/{studentFee}/installments',
                [StudentInstallmentController::class, 'index']
            )->name('student-fees.installments.index');
        
        });
        Route::post('/student-fees/{studentFee}/installments', [StudentInstallmentController::class, 'store'])->name('student-fees.installments.store');
        Route::middleware('block.super.admin.modifications')->group(function () {
            Route::post('/courses/{course}/fees', [AdminFeeController::class, 'store'])->name('courses.fees.store');
            Route::post('/courses/{course}/fees/approve', [AdminFeeController::class, 'approveFee'])->name('courses.fees.approve');
            Route::post('/courses/{course}/fees/reject', [AdminFeeController::class, 'rejectFee'])->name('courses.fees.reject');
            Route::post('/courses/{course}/fees/installments', [AdminFeeController::class, 'storeInstallment'])->name('courses.fees.installments.store');
            Route::post('/installments/{installment}/mark-paid', [InstallmentController::class, 'markPaid'])->name('installments.mark_paid');
            Route::post('/installments/{installment}/mark-unpaid', [InstallmentController::class, 'markUnpaid'])->name('installments.mark_unpaid');
            Route::delete('/installments/{installment}', [AdminFeeController::class, 'deleteInstallment'])->name('course-installments.destroy');
            
            // Student Fees Routes
            Route::get('/student-fees', [AdminStudentFeeController::class, 'index'])->name('student-fees.index');
            Route::get('/student-fees/create', [AdminStudentFeeController::class, 'create'])->name('student-fees.create');
            Route::get('/students/{student}/assign-fee', [AdminStudentFeeController::class, 'createForStudent'])->name('student-fees.create-for-student');
            Route::post('/student-fees', [AdminStudentFeeController::class, 'store'])->name('student-fees.store');
            Route::get('/student-fees/{studentFee}', [AdminStudentFeeController::class, 'show'])->name('student-fees.show');
            Route::post('/student-fees/{studentFee}/split-installments', [AdminStudentFeeController::class, 'splitIntoInstallments'])->name('student-fees.split-installments');
            Route::post('/student-installments/{studentInstallment}/mark-paid', [StudentInstallmentController::class, 'markPaid'])->name('student-installments.mark-paid');
            Route::post('/student-installments/{studentInstallment}/mark-unpaid', [StudentInstallmentController::class, 'markUnpaid'])->name('student-installments.mark-unpaid');
            Route::get('/student-installments/{studentInstallment}/edit', [StudentInstallmentController::class, 'edit'])->name('student-installments.edit');
            Route::put('/student-installments/{studentInstallment}', [StudentInstallmentController::class, 'update'])->name('student-installments.update');
            Route::delete('/student-installments/{studentInstallment}', [StudentInstallmentController::class, 'destroy'])->name('installments.destroy');
        });
        Route::get('/razorpay/settings', [AdminRazorpayController::class, 'settings'])->name('razorpay.settings');
        Route::post('/razorpay/settings', [AdminRazorpayController::class, 'updateSettings'])->name('razorpay.settings.update');
        Route::get('/late-fee-rules', [LateFeeRuleController::class, 'index'])->name('late-fee-rules.index');
        Route::post('/late-fee-rules/set-plan', [LateFeeRuleController::class, 'setPlan'])->name('late-fee-rules.set-plan');
        Route::get('/late-fee-rules/create', [LateFeeRuleController::class, 'create'])->name('late-fee-rules.create');
        Route::post('/late-fee-rules', [LateFeeRuleController::class, 'store'])->name('late-fee-rules.store');
        Route::get('/late-fee-rules/{id}/edit', [LateFeeRuleController::class, 'edit'])->name('late-fee-rules.edit');
        Route::put('/late-fee-rules/{id}', [LateFeeRuleController::class, 'update'])->name('late-fee-rules.update');
        Route::delete('/late-fee-rules/{id}', [LateFeeRuleController::class, 'destroy'])->name('late-fee-rules.destroy');
    });
    
    Route::middleware(['panchayat', 'panchayat.access'])->prefix('panchayat')->name('panchayat.')->group(function () {
        Route::get('/dashboard', [PanchayatDashboardController::class, 'dashboard'])->name('dashboard');
        Route::get('/students', [PanchayatStudentController::class, 'index'])->name('students.index');
        Route::get('/enrollments', [PanchayatStudentController::class, 'enrollments'])->name('enrollments.index');
    });
    
    Route::middleware('student')->prefix('student')->name('student.')->group(function () {
        Route::get('/dashboard', [StudentDashboardController::class, 'dashboard'])->name('dashboard');
        Route::get('/courses', [StudentCourseController::class, 'index'])->name('courses.index');
        Route::get('/courses/{course}', [StudentCourseController::class, 'show'])->name('courses.show');
        Route::post('/courses/{course}/enroll', [StudentEnrollmentController::class, 'enroll'])->name('courses.enroll');
        Route::get('/courses/{course}/lessons', [StudentLessonController::class, 'index'])->name('courses.lessons.index');
        Route::get('/lessons/{lesson}', [StudentLessonController::class, 'show'])
            ->middleware(['lesson.access', 'fee.status'])
            ->name('lessons.show');
        Route::get('/fees', [StudentFeeController::class, 'index'])->name('fees.index');
        Route::get('/pay/{installment}', [StudentPaymentController::class, 'pay'])->name('pay');
    });
});
