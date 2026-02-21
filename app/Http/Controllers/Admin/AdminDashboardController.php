<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ComputerInstallment;
use App\Models\Course;
use App\Models\Enrollment;
use App\Models\Payment;
use App\Models\PaymentItem;
use App\Models\StudentFee;
use App\Models\StudentInstallment;
use App\Models\User;

use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class AdminDashboardController extends Controller
{
    public function index(Request $request)
    {
        $authUser = auth()->user();
        $currentInstituteId = (int) ($authUser->institute_id ?? 0);
        $currentAdminId = auth()->check() ? (int) auth()->id() : 0;

        $defaultProgressCourse = Course::query()->orderByDesc('id')->first();
        $filters = $this->resolveFilters($request);

        $applyTenantFilters = function ($query, string $table) use ($authUser, $currentInstituteId, $currentAdminId) {
            if (Schema::hasColumn($table, 'institute_id')) {
                if ($currentInstituteId > 0) {
                    $query->where("{$table}.institute_id", $currentInstituteId);
                } else {
                    $query->whereRaw('1 = 0');
                }
            }

            if (Schema::hasColumn($table, 'admin_id') && $authUser && method_exists($authUser, 'isAdmin') && $authUser->isAdmin()) {
                $query->where("{$table}.admin_id", $currentAdminId);
            }

            return $query;
        };

        // Keep existing financial logic unchanged.
        $coursePendingAmountQuery = StudentInstallment::query()->where('status', 'pending');
        $applyTenantFilters($coursePendingAmountQuery, 'student_installments');
        $coursePendingAmount = (float) $coursePendingAmountQuery->sum('amount');

        $computerPendingAmountQuery = ComputerInstallment::query()
            ->where('status', 'pending');
        $applyTenantFilters($computerPendingAmountQuery, 'computer_installments');
        $computerPendingAmount = (float) $computerPendingAmountQuery->sum('amount');

        $courseCollectedAmountQuery = Payment::query()
            ->where('status', 'success')
            ->whereNotNull('installment_id');
        $applyTenantFilters($courseCollectedAmountQuery, 'payments');
        $courseCollectedAmount = (float) $courseCollectedAmountQuery->sum('amount');

        $computerCollectedAmountQuery = PaymentItem::query()
            ->from('payment_items')
            ->join('payments', 'payment_items.payment_id', '=', 'payments.id')
            ->where('payment_items.type', 'computer')
            ->where('payments.status', 'success');
        $applyTenantFilters($computerCollectedAmountQuery, 'payment_items');
        $computerCollectedAmount = (float) $computerCollectedAmountQuery->sum('payment_items.amount');

        $totalPendingAmount = round($coursePendingAmount + $computerPendingAmount, 2);
        $totalCollectedAmount = round($courseCollectedAmount + $computerCollectedAmount, 2);

        $totalFeeCollected = $totalCollectedAmount;
        $totalExpectedFee = round($totalCollectedAmount + $totalPendingAmount, 2);
        $pendingFee = $totalPendingAmount;

        $studentsQuery = User::where('role', 'student');
        if (auth()->check() && auth()->user()->isAdmin()) {
            $studentsQuery->where('admin_id', (int) auth()->id());
        }
        $totalStudents = (int) $studentsQuery->count();

        $activeStudents = $totalStudents;
        if (Schema::hasColumn('users', 'student_status')) {
            $activeStudentsQuery = User::where('role', 'student')->where('student_status', 'ACTIVE');
            if (auth()->check() && auth()->user()->isAdmin()) {
                $activeStudentsQuery->where('admin_id', (int) auth()->id());
            }
            $activeStudents = (int) $activeStudentsQuery->count();
        }

        $activeCourses = (int) Course::where('status', 'active')->count();

        $resolvedStudentIdExpr = 'COALESCE(student_fees.student_id, enrollments.user_id)';

        $paidByStudent = StudentInstallment::query()
            ->join('student_fees', 'student_installments.student_fee_id', '=', 'student_fees.id')
            ->leftJoin('enrollments', 'student_fees.enrollment_id', '=', 'enrollments.id')
            ->where('student_installments.status', 'paid')
            ->whereRaw($resolvedStudentIdExpr . ' IS NOT NULL')
            ->selectRaw($resolvedStudentIdExpr . ' as student_id, COALESCE(SUM(COALESCE(student_installments.paid_amount, student_installments.amount)), 0) as total_paid')
            ->groupBy(DB::raw($resolvedStudentIdExpr));

        $feeTotalsByStudent = StudentFee::query()
            ->leftJoin('enrollments', 'student_fees.enrollment_id', '=', 'enrollments.id')
            ->whereRaw($resolvedStudentIdExpr . ' IS NOT NULL')
            ->selectRaw($resolvedStudentIdExpr . ' as student_id, COALESCE(SUM(student_fees.total_fee), 0) as total_course_fee')
            ->groupBy(DB::raw($resolvedStudentIdExpr));

        $studentFeeHealthRows = DB::query()
            ->fromSub($feeTotalsByStudent, 'fee_by_student')
            ->leftJoinSub($paidByStudent, 'paid_by_student', function ($join) {
                $join->on('fee_by_student.student_id', '=', 'paid_by_student.student_id');
            })
            ->get([
                'fee_by_student.student_id',
                DB::raw('COALESCE(fee_by_student.total_course_fee, 0) as total_course_fee'),
                DB::raw('COALESCE(paid_by_student.total_paid, 0) as total_paid'),
            ]);

        $partialFeeStudents = (int) $studentFeeHealthRows
            ->filter(function ($row) {
                $paid = (float) ($row->total_paid ?? 0);
                $total = (float) ($row->total_course_fee ?? 0);
                return $paid > 0.00001 && $paid < ($total - 0.01);
            })
            ->count();

        $fullyPaidStudents = (int) $studentFeeHealthRows
            ->filter(function ($row) {
                $paid = (float) ($row->total_paid ?? 0);
                $total = (float) ($row->total_course_fee ?? 0);
                return $total > 0.00001 && $paid >= ($total - 0.01);
            })
            ->count();

        $collectionEfficiency = $totalExpectedFee > 0
            ? round(($totalFeeCollected / $totalExpectedFee) * 100, 2)
            : 0.0;

        $collectionEfficiencyTone = $collectionEfficiency < 50
            ? 'danger'
            : ($collectionEfficiency <= 75 ? 'warning' : 'success');

        $courseOptionsQuery = Course::query()->select('id', 'title')->orderBy('title');
        $applyTenantFilters($courseOptionsQuery, 'courses');
        $courseOptions = $courseOptionsQuery->limit(200)->get();

        $analyticsPaymentQuery = Payment::query()
            ->from('payments')
            ->where('payments.status', 'success')
            ->leftJoin('student_installments as si', 'payments.installment_id', '=', 'si.id')
            ->leftJoin('student_fees as sf', 'si.student_fee_id', '=', 'sf.id');
        $applyTenantFilters($analyticsPaymentQuery, 'payments');

        $start = Carbon::parse($filters['start_date'])->startOfDay();
        $end = Carbon::parse($filters['end_date'])->endOfDay();
        $hasExplicitDateFilter = $request->has('start_date') || $request->has('end_date');
        if ($hasExplicitDateFilter) {
            $analyticsPaymentQuery->whereBetween('payments.paid_at', [$start, $end]);
        }

        if ($filters['course_id']) {
            $analyticsPaymentQuery->where(function ($q) use ($filters) {
                $q->where('sf.course_id', $filters['course_id']);
            });
        }

        $analyticsCourseRevenue = (float) (clone $analyticsPaymentQuery)
            ->whereNotNull('payments.installment_id')
            ->sum('payments.amount');

        $analyticsComputerRevenueQuery = PaymentItem::query()
            ->from('payment_items')
            ->join('payments', 'payment_items.payment_id', '=', 'payments.id')
            ->where('payment_items.type', 'computer')
            ->where('payments.status', 'success');
        $applyTenantFilters($analyticsComputerRevenueQuery, 'payment_items');
        if ($hasExplicitDateFilter) {
            $analyticsComputerRevenueQuery->whereBetween('payments.paid_at', [$start, $end]);
        }
        $analyticsComputerRevenueGross = (float) $analyticsComputerRevenueQuery->sum('payment_items.amount');

        $analyticsRefundQuery = PaymentItem::query()
            ->from('payment_items')
            ->join('payments', 'payment_items.payment_id', '=', 'payments.id')
            ->where('payment_items.type', 'refund')
            ->where('payment_items.direction', 'debit')
            ->where('payments.status', 'success');
        $applyTenantFilters($analyticsRefundQuery, 'payment_items');
        if ($hasExplicitDateFilter) {
            $analyticsRefundQuery->whereBetween('payments.paid_at', [$start, $end]);
        }
        $analyticsRefundAmount = (float) $analyticsRefundQuery->sum('payment_items.amount');

        $analyticsComputerRevenue = round(max(0, $analyticsComputerRevenueGross - $analyticsRefundAmount), 2);

        $analyticsTotalRevenue = round(max(0, $analyticsCourseRevenue + $analyticsComputerRevenueGross - $analyticsRefundAmount), 2);

        $analyticsCoursePendingQuery = StudentInstallment::query()
            ->from('student_installments')
            ->join('student_fees', 'student_installments.student_fee_id', '=', 'student_fees.id')
            ->where('student_installments.status', 'pending');
        $applyTenantFilters($analyticsCoursePendingQuery, 'student_installments');
        if ($filters['course_id']) {
            $analyticsCoursePendingQuery->where('student_fees.course_id', $filters['course_id']);
        }
        if ($hasExplicitDateFilter && Schema::hasColumn('student_installments', 'due_date')) {
            $analyticsCoursePendingQuery->whereBetween('student_installments.due_date', [$start->toDateString(), $end->toDateString()]);
        }

        $analyticsCoursePending = (float) $analyticsCoursePendingQuery->sum('student_installments.amount');

        $analyticsComputerPendingQuery = ComputerInstallment::query()
            ->from('computer_installments')
            ->leftJoin('computer_requests', 'computer_installments.request_id', '=', 'computer_requests.id')
            ->leftJoin('computer_products', 'computer_requests.computer_product_id', '=', 'computer_products.id')
            ->where('computer_installments.status', 'pending');
        $applyTenantFilters($analyticsComputerPendingQuery, 'computer_installments');
        if ($filters['course_id']) {
            $analyticsComputerPendingQuery->where('computer_products.course_id', $filters['course_id']);
        }
        if ($hasExplicitDateFilter) {
            $analyticsComputerPendingQuery->whereBetween('computer_installments.due_date', [$start->toDateString(), $end->toDateString()]);
        }
        $analyticsComputerPending = (float) $analyticsComputerPendingQuery->sum('computer_installments.amount');

        $analyticsTotalPending = round($analyticsCoursePending + $analyticsComputerPending, 2);
        $analyticsTotalExpected = max(0.0, $analyticsTotalRevenue + $analyticsTotalPending);
        $collectedPercent = $analyticsTotalExpected > 0 ? round(($analyticsTotalRevenue / $analyticsTotalExpected) * 100, 2) : 0.0;
        $pendingPercent = max(0, round(100 - $collectedPercent, 2));

        [$trendLabels, $trendKeys] = $this->buildTrendBuckets($filters['view_mode']);
        $groupFormat = $filters['view_mode'] === 'year' ? '%Y' : '%Y-%m';
        $trendRows = (clone $analyticsPaymentQuery)
            ->leftJoin('payment_items as trend_pi', 'payments.id', '=', 'trend_pi.payment_id')
            ->selectRaw('DATE_FORMAT(payments.paid_at, ?) as bucket_key, CASE WHEN trend_pi.type = "computer" THEN "computer" ELSE "course" END as payment_type, COALESCE(SUM(payments.amount),0) as total', [$groupFormat])
            ->groupBy('bucket_key', 'payment_type')
            ->orderBy('bucket_key')
            ->get();

        $trendCourseMap = [];
        $trendComputerMap = [];
        foreach ($trendRows as $row) {
            $bucket = (string) ($row->bucket_key ?? '');
            if ((string) $row->payment_type === 'computer') {
                $trendComputerMap[$bucket] = (float) ($row->total ?? 0);
            } else {
                $trendCourseMap[$bucket] = (float) ($row->total ?? 0);
            }
        }

        $courseTrend = [];
        $computerTrend = [];
        foreach ($trendKeys as $key) {
            $courseTrend[] = (float) ($trendCourseMap[$key] ?? 0);
            $computerTrend[] = (float) ($trendComputerMap[$key] ?? 0);
        }

        $topCoursesRevenueQuery = (clone $analyticsPaymentQuery)
            ->leftJoin('courses as c_sf', 'sf.course_id', '=', 'c_sf.id');

        $topCourseTitleExpr = 'COALESCE(c_sf.title, "Unknown")';

        $topCoursesRevenueQuery = $topCoursesRevenueQuery
            ->selectRaw("{$topCourseTitleExpr} as course_title, COALESCE(SUM(payments.amount), 0) as total_revenue")
            ->groupBy('course_title')
            ->orderByDesc('total_revenue')
            ->limit(5)
            ->get();

        $overdueCourseRows = collect();
        $overdueComputerRows = collect();

        if (Schema::hasColumn('student_installments', 'due_date')) {
            $overdueCourseQuery = StudentInstallment::query()
                ->from('student_installments')
                ->join('student_fees', 'student_installments.student_fee_id', '=', 'student_fees.id')
                ->join('enrollments', 'student_fees.enrollment_id', '=', 'enrollments.id')
                ->join('users', 'enrollments.user_id', '=', 'users.id')
                ->where('student_installments.status', 'pending')
                ->whereDate('student_installments.due_date', '<', now()->toDateString())
                ->selectRaw('users.name as student_name, student_installments.amount as amount, DATEDIFF(CURDATE(), student_installments.due_date) as days_late, "Course" as fee_type');
            $applyTenantFilters($overdueCourseQuery, 'student_installments');
            if ($filters['course_id']) {
                $overdueCourseQuery->where('student_fees.course_id', $filters['course_id']);
            }
            $overdueCourseRows = $overdueCourseQuery->get();
        }

        $overdueComputerQuery = ComputerInstallment::query()
            ->from('computer_installments')
            ->leftJoin('computer_requests', 'computer_installments.request_id', '=', 'computer_requests.id')
            ->leftJoin('computer_products', 'computer_requests.computer_product_id', '=', 'computer_products.id')
            ->leftJoin('users', 'computer_requests.student_id', '=', 'users.id')
            ->where('computer_installments.status', 'pending')
            ->whereDate('computer_installments.due_date', '<', now()->toDateString())
            ->selectRaw('users.name as student_name, computer_installments.amount as amount, DATEDIFF(CURDATE(), computer_installments.due_date) as days_late, "Computer" as fee_type');
        $applyTenantFilters($overdueComputerQuery, 'computer_installments');
        if ($filters['course_id']) {
            $overdueComputerQuery->where('computer_products.course_id', $filters['course_id']);
        }
        $overdueComputerRows = $overdueComputerQuery->get();

        $overdueInstallments = $this->mergeAndLimit($overdueCourseRows, $overdueComputerRows, 'days_late', 7);
        $overdueInstallmentsCount = $overdueCourseRows->count() + $overdueComputerRows->count();

        $recentPaymentsQuery = (clone $analyticsPaymentQuery)
            ->leftJoin('payment_items as pi', 'payments.id', '=', 'pi.payment_id')
            ->leftJoin('enrollments as en_sf', 'sf.enrollment_id', '=', 'en_sf.id')
            ->leftJoin('users as usf', 'en_sf.user_id', '=', 'usf.id')
            ->leftJoin('computer_installments as ci', 'pi.reference_id', '=', 'ci.id')
            ->leftJoin('computer_requests as cr', 'ci.request_id', '=', 'cr.id')
            ->leftJoin('users as ucm', 'cr.student_id', '=', 'ucm.id')
            ->selectRaw('COALESCE(usf.name, ucm.name, "—") as user_name, payments.amount as amount, payments.paid_at as paid_at, payments.status as status, CASE WHEN pi.type = "computer" THEN "Computer" ELSE "Course" END as type')
            ->groupBy('payments.id', 'usf.name', 'ucm.name', 'payments.amount', 'payments.paid_at', 'payments.status', 'pi.type')
            ->orderByDesc('payments.paid_at')
            ->limit(8)
            ->get();

        $recentAdmissionsQuery = Enrollment::query()
            ->join('users', 'enrollments.user_id', '=', 'users.id')
            ->join('courses', 'enrollments.course_id', '=', 'courses.id')
            ->select('users.name', 'courses.title as course_title', 'enrollments.created_at');
        $applyTenantFilters($recentAdmissionsQuery, 'enrollments');
        if ($filters['course_id']) {
            $recentAdmissionsQuery->where('enrollments.course_id', $filters['course_id']);
        }
        $recentAdmissionsQuery->whereBetween('enrollments.created_at', [$start, $end]);
        $recentStudents = $recentAdmissionsQuery->orderByDesc('enrollments.created_at')->limit(8)->get();

        $trendCurrentCourse = (float) ($courseTrend[count($courseTrend) - 1] ?? 0);
        $trendPrevCourse = (float) ($courseTrend[count($courseTrend) - 2] ?? 0);
        $trendCurrentComputer = (float) ($computerTrend[count($computerTrend) - 1] ?? 0);
        $trendPrevComputer = (float) ($computerTrend[count($computerTrend) - 2] ?? 0);

        $cardTrends = [
            'totalRevenue' => $this->pctChange($trendCurrentCourse + $trendCurrentComputer, $trendPrevCourse + $trendPrevComputer),
            'totalPending' => $this->pctChange($analyticsTotalPending, $totalPendingAmount),
            'courseRevenue' => $this->pctChange($trendCurrentCourse, $trendPrevCourse),
            'computerRevenue' => $this->pctChange($trendCurrentComputer, $trendPrevComputer),
            'coursePending' => $this->pctChange($analyticsCoursePending, $coursePendingAmount),
            'computerPending' => $this->pctChange($analyticsComputerPending, $computerPendingAmount),
        ];

        $chartsData = [
            'trend_labels' => $trendLabels,
            'course_revenue_trend' => $courseTrend,
            'computer_revenue_trend' => $computerTrend,
            'collection_ratio' => [
                'collected' => $collectedPercent,
                'pending' => $pendingPercent,
            ],
            'top_courses_revenue' => [
                'labels' => $topCoursesRevenueQuery->pluck('course_title')->values()->all(),
                'data' => $topCoursesRevenueQuery->pluck('total_revenue')->map(fn ($v) => (float) $v)->values()->all(),
            ],
        ];

        $payload = [
            'totalStudents' => $totalStudents,
            'activeStudents' => $activeStudents,
            'partialFeeStudents' => $partialFeeStudents,
            'fullyPaidStudents' => $fullyPaidStudents,
            'totalExpectedFee' => $totalExpectedFee,
            'coursePendingAmount' => $coursePendingAmount,
            'computerPendingAmount' => $computerPendingAmount,
            'totalPendingAmount' => $totalPendingAmount,
            'courseCollectedAmount' => $courseCollectedAmount,
            'computerCollectedAmount' => $computerCollectedAmount,
            'totalCollectedAmount' => $totalCollectedAmount,
            'activeCourses' => $activeCourses,
            'totalFeeCollected' => $totalFeeCollected,
            'pendingFee' => $pendingFee,
            'collectionEfficiency' => $collectionEfficiency,
            'collectionEfficiencyTone' => $collectionEfficiencyTone,
            'chartsData' => $chartsData,
            'recentPayments' => $recentPaymentsQuery,
            'recentStudents' => $recentStudents,
            'defaultProgressCourse' => $defaultProgressCourse,
            'filters' => $filters,
            'courseOptions' => $courseOptions,
            'analyticsTotalRevenue' => $analyticsTotalRevenue,
            'analyticsTotalPending' => $analyticsTotalPending,
            'analyticsCourseRevenue' => $analyticsCourseRevenue,
            'analyticsComputerRevenue' => $analyticsComputerRevenue,
            'analyticsCoursePending' => $analyticsCoursePending,
            'analyticsComputerPending' => $analyticsComputerPending,
            'cardTrends' => $cardTrends,
            'overdueInstallmentsCount' => $overdueInstallmentsCount,
            'overdueInstallments' => $overdueInstallments,
            'collectedPercent' => $collectedPercent,
            'pendingPercent' => $pendingPercent,
            'topCoursesByRevenue' => $topCoursesRevenueQuery,
        ];

        if ($request->query('export') === 'csv') {
            return $this->exportCsv($payload, $filters);
        }

        return view('admin.dashboard', $payload);
    }

    public function exportCsv(array $payload, array $filters)
    {
        $fileName = 'dashboard-report-' . now()->format('Ymd_His') . '.csv';

        $rows = [
            ['Metric', 'Value'],
            ['Date Range', $filters['start_date'] . ' to ' . $filters['end_date']],
            ['View Mode', strtoupper($filters['view_mode'])],
            ['Course ID', $filters['course_id'] ?: 'All'],
            ['Total Revenue', (string) round((float) ($payload['analyticsTotalRevenue'] ?? 0), 2)],
            ['Total Pending', (string) round((float) ($payload['analyticsTotalPending'] ?? 0), 2)],
            ['Course Revenue', (string) round((float) ($payload['analyticsCourseRevenue'] ?? 0), 2)],
            ['Computer Revenue', (string) round((float) ($payload['analyticsComputerRevenue'] ?? 0), 2)],
            ['Collection Ratio %', (string) round((float) ($payload['collectedPercent'] ?? 0), 2)],
            ['Overdue Installments', (string) ((int) ($payload['overdueInstallmentsCount'] ?? 0))],
        ];

        return response()->streamDownload(function () use ($rows) {
            $handle = fopen('php://output', 'w');
            foreach ($rows as $row) {
                fputcsv($handle, $row);
            }
            fclose($handle);
        }, $fileName, ['Content-Type' => 'text/csv']);
    }

    private function resolveFilters(Request $request): array
    {
        $startDate = $request->query('start_date', now()->subDays(30)->toDateString());
        $endDate = $request->query('end_date', now()->toDateString());
        $viewMode = $request->query('view_mode', 'month');
        $viewMode = in_array($viewMode, ['month', 'year'], true) ? $viewMode : 'month';

        $courseId = $request->query('course_id');
        if (!is_numeric($courseId)) {
            $courseId = null;
        }

        return [
            'start_date' => Carbon::parse($startDate)->toDateString(),
            'end_date' => Carbon::parse($endDate)->toDateString(),
            'view_mode' => $viewMode,
            'course_id' => $courseId ? (int) $courseId : null,
        ];
    }

    private function buildTrendBuckets(string $viewMode): array
    {
        $labels = [];
        $keys = [];

        if ($viewMode === 'year') {
            for ($i = 4; $i >= 0; $i--) {
                $dt = now()->subYears($i);
                $labels[] = $dt->format('Y');
                $keys[] = $dt->format('Y');
            }
            return [$labels, $keys];
        }

        for ($i = 5; $i >= 0; $i--) {
            $dt = now()->subMonths($i);
            $labels[] = $dt->format('M y');
            $keys[] = $dt->format('Y-m');
        }

        return [$labels, $keys];
    }

    private function pctChange(float $current, float $previous): float
    {
        if (abs($previous) < 0.00001) {
            return $current > 0 ? 100.0 : 0.0;
        }

        return round((($current - $previous) / abs($previous)) * 100, 2);
    }

    private function mergeAndLimit(Collection $first, Collection $second, string $sortBy, int $limit): Collection
    {
        return $first
            ->merge($second)
            ->sortByDesc(function ($row) use ($sortBy) {
                return (float) ($row->{$sortBy} ?? 0);
            })
            ->take($limit)
            ->values();
    }
}