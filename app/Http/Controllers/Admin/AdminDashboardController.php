<?php



namespace App\Http\Controllers\Admin;



use App\Http\Controllers\Controller;

use App\Models\Course;

use App\Models\Enrollment;

use App\Models\StudentInstallment;

use App\Models\StudentFee;

use App\Models\User;



class AdminDashboardController extends Controller

{

    public function index()

    {

        $totalStudents = User::where('role', 'student')->count();



        $activeCourses = Course::where('status', 'active')->count();



        $totalFeeCollected = (float) StudentInstallment::where('status', 'paid')->sum('paid_amount');



        $totalFees = (float) StudentFee::sum('total_fee');

        $pendingFee = $totalFees - $totalFeeCollected;



        // ===== Months (last 6) =====

        $sixMonthsAgo = now()->subMonths(5)->startOfMonth();

        $monthKeys = [];

        for ($i = 5; $i >= 0; $i--) {

            $monthKeys[] = now()->subMonths($i)->format('Y-m');

        }



        // ===== Students per month =====

        $studentsPerMonthRaw = User::where('role', 'student')

            ->where('created_at', '>=', $sixMonthsAgo)

            ->selectRaw('DATE_FORMAT(created_at, "%Y-%m") as month, COUNT(*) as total')

            ->groupBy('month')

            ->orderBy('month')

            ->pluck('total', 'month');



        $studentsPerMonth = [];

        foreach ($monthKeys as $key) {

            $studentsPerMonth[] = (int) ($studentsPerMonthRaw[$key] ?? 0);

        }



        // ===== Payments per month (SAFE: StudentInstallment only) =====

        $paymentsPerMonthRaw = StudentInstallment::where('status', 'paid')

            ->whereNotNull('paid_at')

            ->where('paid_at', '>=', $sixMonthsAgo)

            ->selectRaw('DATE_FORMAT(paid_at, "%Y-%m") as month, COALESCE(SUM(paid_amount), 0) as total')

            ->groupBy('month')

            ->orderBy('month')

            ->pluck('total', 'month');



        $paymentsPerMonth = [];

        foreach ($monthKeys as $key) {

            $paymentsPerMonth[] = (float) ($paymentsPerMonthRaw[$key] ?? 0);

        }



        // ===== Month labels =====

        $monthLabels = [];

        for ($i = 5; $i >= 0; $i--) {

            $monthLabels[] = now()->subMonths($i)->format('M');

        }



        // ===== Enrollments per course =====

        $enrollmentsPerCourse = Enrollment::query()

            ->join('courses', 'enrollments.course_id', '=', 'courses.id')

            ->selectRaw('courses.title as course_title, COUNT(enrollments.id) as total')

            ->groupBy('courses.id', 'courses.title')

            ->orderByDesc('total')

            ->limit(10)

            ->get();



        $topCourses = $enrollmentsPerCourse

            ->map(fn ($r) => [

                'course_title' => $r->course_title,

                'total' => (int) $r->total,

            ])

            ->values()

            ->all();



        // ===== Recent payments (SAFE) =====

        $recentPayments = StudentInstallment::query()

            ->join('student_fees', 'installments.fee_id', '=', 'student_fees.id')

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



        // ===== Recent students =====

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



        return view('admin.dashboard', [

            'totalStudents'     => $totalStudents,

            'activeCourses'     => $activeCourses,

            'totalFeeCollected' => $totalFeeCollected,

            'pendingFee'        => $pendingFee,

            'chartsData'        => $chartsData,

            'topCourses'        => $topCourses,

            'recentPayments'    => $recentPayments,

            'recentStudents'    => $recentStudents,

        ]);

    }

}