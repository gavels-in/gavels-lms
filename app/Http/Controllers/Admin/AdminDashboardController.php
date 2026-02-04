<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Course;
use App\Models\Enrollment;
use App\Models\StudentFee;
use App\Models\User;
use Illuminate\Support\Facades\DB;

class AdminDashboardController extends Controller
{
    public function index()
    {
        $totalStudents = User::where('role', 'student')->count();

        $activeCourses = Course::where('status', 'active')->count();

        // ✅ Correct source of truth
        $totalFeeCollected = (float) DB::table('installments')
            ->where('status', 'paid')
            ->sum('paid_amount');

        $totalFees = (float) StudentFee::sum('total_fee');
        $pendingFee = $totalFees - $totalFeeCollected;

        // ---- Charts (last 6 months) ----
        $sixMonthsAgo = now()->subMonths(5)->startOfMonth();

        $monthKeys = [];
        for ($i = 5; $i >= 0; $i--) {
            $monthKeys[] = now()->subMonths($i)->format('Y-m');
        }

        // Students per month
        $studentsPerMonthRaw = User::where('role', 'student')
            ->where('created_at', '>=', $sixMonthsAgo)
            ->selectRaw('DATE_FORMAT(created_at, "%Y-%m") as month, COUNT(*) as total')
            ->groupBy('month')
            ->pluck('total', 'month');

        $studentsPerMonth = [];
        foreach ($monthKeys as $key) {
            $studentsPerMonth[] = (int) ($studentsPerMonthRaw[$key] ?? 0);
        }

        // Payments per month (from installments)
        $paymentsPerMonthRaw = DB::table('installments')
            ->where('status', 'paid')
            ->where('paid_at', '>=', $sixMonthsAgo)
            ->selectRaw('DATE_FORMAT(paid_at, "%Y-%m") as month, SUM(paid_amount) as total')
            ->groupBy('month')
            ->pluck('total', 'month');

        $paymentsPerMonth = [];
        foreach ($monthKeys as $key) {
            $paymentsPerMonth[] = (float) ($paymentsPerMonthRaw[$key] ?? 0);
        }

        $monthLabels = [];
        for ($i = 5; $i >= 0; $i--) {
            $monthLabels[] = now()->subMonths($i)->format('M');
        }

        // Top courses
        $enrollmentsPerCourse = Enrollment::query()
            ->join('courses', 'enrollments.course_id', '=', 'courses.id')
            ->selectRaw('courses.title as course_title, COUNT(enrollments.id) as total')
            ->groupBy('courses.id', 'courses.title')
            ->orderByDesc('total')
            ->limit(10)
            ->get();

        $topCourses = $enrollmentsPerCourse->map(fn ($r) => [
            'course_title' => $r->course_title,
            'total' => (int) $r->total
        ])->values()->all();

        // ✅ Recent payments (correct joins)
        $recentPayments = DB::table('installments')
            ->join('student_fees', 'installments.student_fee_id', '=', 'student_fees.id')
            ->join('enrollments', 'student_fees.enrollment_id', '=', 'enrollments.id')
            ->join('users', 'enrollments.user_id', '=', 'users.id')
            ->where('installments.status', 'paid')
            ->select(
                'installments.paid_amount as amount',
                'installments.paid_at',
                'users.name as user_name'
            )
            ->orderByDesc('installments.paid_at')
            ->limit(5)
            ->get();

        $recentStudents = User::where('role', 'student')
            ->select('name', 'created_at')
            ->orderByDesc('created_at')
            ->limit(5)
            ->get();

        $chartsData = [
            'month_labels'       => $monthLabels,
            'students_per_month' => $studentsPerMonth,
            'payments_per_month' => $paymentsPerMonth,
            'enrollments_per_course' => [
                'labels' => $enrollmentsPerCourse->pluck('course_title')->values()->all(),
                'data'   => $enrollmentsPerCourse->pluck('total')->map(fn ($v) => (int) $v)->values()->all(),
            ],
        ];

        return view('admin.dashboard', compact(
            'totalStudents',
            'activeCourses',
            'totalFeeCollected',
            'pendingFee',
            'chartsData',
            'topCourses',
            'recentPayments',
            'recentStudents'
        ));
    }
}
