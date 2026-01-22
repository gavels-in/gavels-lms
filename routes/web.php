<?php

use App\Http\Controllers\Admin\AdminDashboardController as AdminAdminDashboardController;
use App\Http\Controllers\Admin\CourseController as AdminCourseController;
use App\Http\Controllers\Admin\EnrollmentController as AdminEnrollmentController;
use App\Http\Controllers\Admin\FeeController as AdminFeeController;
use App\Http\Controllers\Admin\LessonController as AdminLessonController;
use App\Http\Controllers\Admin\PanchayatController as AdminPanchayatController;
use App\Http\Controllers\Admin\RazorpayController as AdminRazorpayController;
use App\Http\Controllers\Admin\StudentController as AdminStudentController;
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
    Route::middleware('super_admin')->prefix('super-admin')->name('super-admin.')->group(function () {
        Route::get('/dashboard', [SuperAdminDashboardController::class, 'index'])->middleware('role:super_admin')->name('dashboard');
    });
    
    // Admin Dashboard (only admin can access)
    Route::middleware('admin')->prefix('admin')->name('admin.')->group(function () {
        Route::get('/dashboard', [AdminAdminDashboardController::class, 'index'])->middleware('role:admin')->name('dashboard');
        Route::resource('courses', AdminCourseController::class);
        Route::resource('users', AdminUserController::class);
        Route::resource('panchayats', AdminPanchayatController::class);
        Route::post('/students/{student}/assign-panchayat', [AdminStudentController::class, 'assignPanchayat'])->name('students.assign-panchayat');
        Route::get('/enrollments', [AdminEnrollmentController::class, 'index'])->name('enrollments.index');
        Route::post('/enrollments/{enrollment}/toggle', [AdminEnrollmentController::class, 'toggleStatus'])->name('enrollments.toggle');
        Route::get('/courses/{course}/lessons', [AdminLessonController::class, 'index'])->name('courses.lessons.index');
        Route::get('/courses/{course}/lessons/create', [AdminLessonController::class, 'create'])->name('courses.lessons.create');
        Route::post('/courses/{course}/lessons', [AdminLessonController::class, 'store'])->name('courses.lessons.store');
        Route::get('/courses/{course}/lessons/{lesson}', [AdminLessonController::class, 'show'])->name('courses.lessons.show');
        Route::get('/courses/{course}/lessons/{lesson}/edit', [AdminLessonController::class, 'edit'])->name('courses.lessons.edit');
        Route::put('/courses/{course}/lessons/{lesson}', [AdminLessonController::class, 'update'])->name('courses.lessons.update');
        Route::delete('/courses/{course}/lessons/{lesson}', [AdminLessonController::class, 'destroy'])->name('courses.lessons.destroy');
        Route::get('/courses/{course}/fees', [AdminFeeController::class, 'index'])->name('courses.fees.index');
        Route::post('/courses/{course}/fees', [AdminFeeController::class, 'store'])->name('courses.fees.store');
        Route::post('/courses/{course}/fees/installments', [AdminFeeController::class, 'storeInstallment'])->name('courses.fees.installments.store');
        Route::post('/installments/{installment}/mark-paid', [AdminFeeController::class, 'markPaid'])->name('installments.mark-paid');
        Route::delete('/installments/{installment}', [AdminFeeController::class, 'deleteInstallment'])->name('installments.destroy');
        Route::post('/installments/{installment}/late-fee', [AdminFeeController::class, 'storeLateFee'])->name('installments.late-fee.store');
        Route::delete('/late-fees/{lateFee}', [AdminFeeController::class, 'deleteLateFee'])->name('late-fees.destroy');
        Route::get('/razorpay/settings', [AdminRazorpayController::class, 'settings'])->name('razorpay.settings');
        Route::post('/razorpay/settings', [AdminRazorpayController::class, 'updateSettings'])->name('razorpay.settings.update');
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

    Route::post('/razorpay/webhook', [RazorpayWebhookController::class, 'handle'])->name('razorpay.webhook');
});
