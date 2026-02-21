<?php

use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        api: __DIR__.'/../routes/api.php',
        apiPrefix: '',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->validateCsrfTokens(except: [
            'razorpay/webhook',
        ]);

        $middleware->alias([
            'role' => \App\Http\Middleware\RoleGuard::class,
            'role_only' => \App\Http\Middleware\RoleOnly::class,
            'super_admin' => \App\Http\Middleware\SuperAdminMiddleware::class,
            'admin' => \App\Http\Middleware\AdminMiddleware::class,
            'panchayat' => \App\Http\Middleware\PanchayatMiddleware::class,
            'panchayat.access' => \App\Http\Middleware\CheckPanchayatAccess::class,
            'student' => \App\Http\Middleware\StudentMiddleware::class,
            'intro.video' => \App\Http\Middleware\EnsurePanchayatIntroWatched::class,
            'enrolled' => \App\Http\Middleware\CheckEnrollment::class,
            'lesson.access' => \App\Http\Middleware\CheckLessonAccess::class,
            'fee.status' => \App\Http\Middleware\CheckFeeStatus::class,
            'guest' => \App\Http\Middleware\RedirectIfAuthenticated::class,
            'user.exists' => \App\Http\Middleware\EnsureUserExists::class,
            'admin.slug' => \App\Http\Middleware\ResolveAdminBySlug::class,
            'block.super.admin.modifications' => \App\Http\Middleware\BlockSuperAdminModifications::class,
            'deny.super_admin.exam' => \App\Http\Middleware\DenySuperAdminExamModule::class,
            'student.enrolled' => \App\Http\Middleware\EnsureStudentEnrolled::class,
            'admission.complete' => \App\Http\Middleware\EnsureAdmissionCompleted::class,
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        //
    })->create();
