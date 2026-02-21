<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AdmissionSession;
use App\Models\AdmissionSubmission;
use App\Models\AdditionalFee;
use App\Models\ComputerRequest;
use App\Models\Course;
use App\Models\ExamFormPayment;
use App\Models\ExamSubmission;
use App\Models\PaymentItem;
use App\Models\StudentFee;
use App\Models\StudentInstallment;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Schema;
use Illuminate\Validation\Rule;

class StudentReportController extends Controller
{
    public function index(Request $request)
    {
        $user = auth()->user();
        if (!$user || !$user->isAdmin()) {
            abort(403);
        }

        $adminId = (int) $user->id;

        $admissionSessions = AdmissionSession::query()
            ->where('admin_id', $adminId)
            ->orderByDesc('is_active')
            ->orderByDesc('start_date')
            ->orderByDesc('id')
            ->get(['id', 'session_name', 'is_active', 'start_date', 'end_date']);

        $validated = $request->validate([
            'admission_session_id' => [
                'nullable',
                'integer',
                Rule::exists('admission_sessions', 'id')->where(function ($query) use ($adminId) {
                    $query->where('admin_id', $adminId);
                }),
            ],
            'course_id' => ['nullable', 'integer', Rule::exists('courses', 'id')],
            'payment_status' => ['nullable', Rule::in(['all', 'fully_paid', 'partially_paid', 'pending'])],
            'search' => ['nullable', 'string', 'max:120'],
        ]);

        $selectedSessionId = isset($validated['admission_session_id'])
            ? (int) $validated['admission_session_id']
            : null;
        $selectedCourseId = isset($validated['course_id']) ? (int) $validated['course_id'] : null;
        $selectedPaymentStatus = (string) ($validated['payment_status'] ?? 'all');
        $searchTerm = trim((string) ($validated['search'] ?? ''));

        $courseOptions = Course::query()
            ->whereHas('enrollments.user', function ($query) use ($adminId) {
                $query->where('role', 'student')->where('admin_id', $adminId);
            })
            ->orderBy('title')
            ->get(['id', 'title']);

        $studentsBaseQuery = User::query()
            ->where('role', 'student')
            ->where('admin_id', $adminId);

        if ($selectedSessionId) {
            $studentsBaseQuery->where('admission_session_id', $selectedSessionId);
        }

        if ($selectedCourseId) {
            $studentsBaseQuery->whereHas('enrollments', function ($query) use ($selectedCourseId) {
                $query->where('course_id', $selectedCourseId);
            });
        }

        if ($searchTerm !== '') {
            $studentsBaseQuery->where(function ($query) use ($searchTerm) {
                $query->where('name', 'like', '%' . $searchTerm . '%');

                if (Schema::hasColumn('users', 'mobile_number')) {
                    $query->orWhere('mobile_number', 'like', '%' . $searchTerm . '%');
                }
            });
        }

        $studentIds = (clone $studentsBaseQuery)->pluck('id');

        $totalStudents = (int) (clone $studentsBaseQuery)->count('id');
        $totalLateAdmissionFee = $studentIds->isEmpty()
            ? 0.0
            : (float) AdditionalFee::query()
                ->whereIn('student_id', $studentIds)
                ->whereIn('fee_type', ['admission_late_fee', 'late_admission'])
                ->sum('amount');

        $baseAdmissionAmount = $studentIds->isEmpty()
            ? 0.0
            : (float) StudentFee::query()
                ->whereIn('student_id', $studentIds)
                ->sum('total_fee');

        $totalAdmissionAmount = $baseAdmissionAmount + $totalLateAdmissionFee;

        $studentFeeTotalExpr = '(SELECT COALESCE(SUM(sf.total_fee), 0) FROM student_fees sf WHERE sf.student_id = users.id)';
        $additionalFeeTotalExpr = '(SELECT COALESCE(SUM(af.amount), 0) FROM additional_fees af WHERE af.student_id = users.id)';
        $examFeeTotalExpr = '(SELECT COALESCE(SUM(es.exam_fee), 0) FROM exam_submissions es WHERE es.student_id = users.id)';
        $computerDepositExpectedExpr = '(SELECT COALESCE(SUM(cp.deposit_amount), 0) FROM computer_requests cr INNER JOIN computer_products cp ON cp.id = cr.computer_product_id WHERE cr.student_id = users.id)';
        $computerInstallmentExpectedExpr = '(SELECT COALESCE(SUM(ci.amount), 0) FROM computer_installments ci INNER JOIN computer_requests cri ON cri.id = ci.request_id WHERE cri.student_id = users.id)';
        $computerExpectedExpr = "({$computerDepositExpectedExpr} + {$computerInstallmentExpectedExpr})";
        $totalPayableExpr = "({$studentFeeTotalExpr} + {$additionalFeeTotalExpr} + {$examFeeTotalExpr} + {$computerExpectedExpr})";

        $installmentPaidExpr = '(SELECT COALESCE(SUM(COALESCE(si.paid_amount, si.amount)), 0) FROM student_installments si INNER JOIN student_fees sfp ON sfp.id = si.student_fee_id WHERE sfp.student_id = users.id AND si.status = "paid")';
        $additionalPaidExpr = '(SELECT COALESCE(SUM(afp.amount), 0) FROM additional_fees afp WHERE afp.student_id = users.id AND afp.status = "paid")';
        $examPaidExpr = '(SELECT COALESCE(SUM(efp.amount), 0) FROM exam_form_payments efp INNER JOIN exam_submissions esp ON esp.id = efp.exam_submission_id WHERE esp.student_id = users.id AND efp.status = "success")';
        $computerDepositPaidExpr = '(SELECT COALESCE(SUM(cp.deposit_amount), 0) FROM computer_requests cr INNER JOIN computer_products cp ON cp.id = cr.computer_product_id WHERE cr.student_id = users.id AND cr.deposit_paid = 1)';
        $computerInstallmentPaidExpr = '(SELECT COALESCE(SUM(ci.amount), 0) FROM computer_installments ci INNER JOIN computer_requests cri ON cri.id = ci.request_id WHERE cri.student_id = users.id AND ci.status = "paid")';
        $computerPaidExpr = "({$computerDepositPaidExpr} + {$computerInstallmentPaidExpr})";
        $totalPaidExpr = "({$installmentPaidExpr} + {$additionalPaidExpr} + {$examPaidExpr} + {$computerPaidExpr})";

        $computerRefundLedgerExpr = '(SELECT COALESCE(SUM(pi.amount), 0) FROM payment_items pi INNER JOIN payments p ON p.id = pi.payment_id WHERE pi.type = "refund" AND pi.direction = "debit" AND p.user_id = users.id AND p.status = "success")';
        $computerRefundFallbackExpr = '(SELECT COALESCE(SUM(cr.refund_amount), 0) FROM computer_requests cr WHERE cr.student_id = users.id)';
        $computerRefundExpr = "(CASE WHEN {$computerRefundLedgerExpr} > 0 THEN {$computerRefundLedgerExpr} ELSE {$computerRefundFallbackExpr} END)";

        $totalPendingExpr = "GREATEST({$totalPayableExpr} - {$totalPaidExpr} - {$computerRefundExpr}, 0)";

        $financialSummary = [
            [
                'label' => 'Admission Fee',
                'expected' => 0.0,
                'received' => 0.0,
                'pending' => 0.0,
            ],
            [
                'label' => 'Admission Late Fee',
                'expected' => 0.0,
                'received' => 0.0,
                'pending' => 0.0,
            ],
            [
                'label' => 'Installment Total',
                'expected' => 0.0,
                'received' => 0.0,
                'pending' => 0.0,
            ],
            [
                'label' => 'Installment Late Fee',
                'expected' => 0.0,
                'received' => 0.0,
                'pending' => 0.0,
            ],
            [
                'label' => 'Exam Fee',
                'expected' => 0.0,
                'received' => 0.0,
                'pending' => 0.0,
            ],
            [
                'label' => 'Computer Total Amount',
                'expected' => 0.0,
                'received' => 0.0,
                'pending' => 0.0,
            ],
        ];

        if ($studentIds->isNotEmpty()) {
            $studentIdsArray = $studentIds->map(fn ($id) => (int) $id)->all();
            $principalExpr = Schema::hasColumn('student_installments', 'base_amount')
                ? 'COALESCE(student_installments.base_amount, student_installments.amount)'
                : 'student_installments.amount';

            $admissionInstallmentBaseQuery = StudentInstallment::query()
                ->from('student_installments')
                ->join('student_fees', 'student_installments.student_fee_id', '=', 'student_fees.id')
                ->whereIn('student_fees.student_id', $studentIdsArray)
                ->where('student_installments.installment_no', 1);

            $admissionFeeExpected = (float) ((clone $admissionInstallmentBaseQuery)
                ->selectRaw("COALESCE(SUM({$principalExpr}), 0) as total")
                ->value('total') ?? 0);

            $admissionFeeReceived = (float) ((clone $admissionInstallmentBaseQuery)
                ->where('student_installments.status', 'paid')
                ->selectRaw("COALESCE(SUM({$principalExpr}), 0) as total")
                ->value('total') ?? 0);

            $admissionLateFeeExpected = (float) AdditionalFee::query()
                ->whereIn('student_id', $studentIdsArray)
                ->whereIn('fee_type', ['admission_late_fee', 'late_admission'])
                ->sum('amount');

            $admissionLateFeeReceived = (float) AdditionalFee::query()
                ->whereIn('student_id', $studentIdsArray)
                ->whereIn('fee_type', ['admission_late_fee', 'late_admission'])
                ->where('status', 'paid')
                ->sum('amount');

            $installmentBaseQuery = StudentInstallment::query()
                ->from('student_installments')
                ->join('student_fees', 'student_installments.student_fee_id', '=', 'student_fees.id')
                ->whereIn('student_fees.student_id', $studentIdsArray)
                ->where('student_installments.installment_no', '>', 1);

            $installmentExpected = (float) ((clone $installmentBaseQuery)
                ->selectRaw("COALESCE(SUM({$principalExpr}), 0) as total")
                ->value('total') ?? 0);

            $installmentReceived = (float) ((clone $installmentBaseQuery)
                ->where('student_installments.status', 'paid')
                ->selectRaw("COALESCE(SUM({$principalExpr}), 0) as total")
                ->value('total') ?? 0);

            $installmentLateFeeReceived = (float) ((clone $installmentBaseQuery)
                ->where('student_installments.status', 'paid')
                ->selectRaw("COALESCE(SUM(GREATEST(COALESCE(student_installments.paid_amount, student_installments.amount) - {$principalExpr}, 0)), 0) as total")
                ->value('total') ?? 0);
            $installmentLateFeeExpected = $installmentLateFeeReceived;

            $examFeeExpected = (float) ExamSubmission::query()
                ->whereIn('student_id', $studentIdsArray)
                ->sum('exam_fee');

            $examFeeReceived = (float) ExamFormPayment::query()
                ->where('status', 'success')
                ->whereHas('submission', function ($query) use ($studentIdsArray) {
                    $query->whereIn('student_id', $studentIdsArray);
                })
                ->sum('amount');

            $computerRequests = ComputerRequest::query()
                ->whereIn('student_id', $studentIdsArray)
                ->with(['product:id,deposit_amount', 'installments:id,request_id,amount,status'])
                ->get();

            $computerDepositExpected = (float) $computerRequests->sum(function ($request) {
                return (float) ($request->product?->deposit_amount ?? 0);
            });
            $computerDepositPaid = (float) $computerRequests->sum(function ($request) {
                if (!(bool) ($request->deposit_paid ?? false)) {
                    return 0;
                }

                return (float) ($request->product?->deposit_amount ?? 0);
            });
            $computerInstallmentExpected = (float) $computerRequests->sum(function ($request) {
                return (float) collect($request->installments ?? [])->sum('amount');
            });
            $computerInstallmentPaid = (float) $computerRequests->sum(function ($request) {
                return (float) collect($request->installments ?? [])->where('status', 'paid')->sum('amount');
            });
            $computerRefundFallback = (float) $computerRequests->sum(function ($request) {
                return (float) ($request->refund_amount ?? 0);
            });
            $computerRequestIds = $computerRequests->pluck('id')->map(fn ($id) => (int) $id)->filter()->values()->all();
            $computerRefundFromLedger = !empty($computerRequestIds)
                ? (float) PaymentItem::query()
                    ->where('type', 'refund')
                    ->where('direction', 'debit')
                    ->whereIn('reference_id', $computerRequestIds)
                    ->whereHas('payment', function ($query) use ($studentIdsArray) {
                        $query->whereIn('user_id', $studentIdsArray)
                            ->where('status', 'success');
                    })
                    ->sum('amount')
                : 0.0;

            $computerExpected = $computerDepositExpected + $computerInstallmentExpected;
            $computerPaid = $computerDepositPaid + $computerInstallmentPaid;
            $computerRefund = $computerRefundFromLedger > 0 ? $computerRefundFromLedger : $computerRefundFallback;
            $computerPending = max(0, $computerExpected - $computerPaid - $computerRefund);

            $financialSummary = [
                [
                    'label' => 'Admission Fee',
                    'expected' => round($admissionFeeExpected, 2),
                    'received' => round($admissionFeeReceived, 2),
                    'pending' => round(max(0, $admissionFeeExpected - $admissionFeeReceived), 2),
                ],
                [
                    'label' => 'Admission Late Fee',
                    'expected' => round($admissionLateFeeExpected, 2),
                    'received' => round($admissionLateFeeReceived, 2),
                    'pending' => round(max(0, $admissionLateFeeExpected - $admissionLateFeeReceived), 2),
                ],
                [
                    'label' => 'Installment Total',
                    'expected' => round($installmentExpected, 2),
                    'received' => round($installmentReceived, 2),
                    'pending' => round(max(0, $installmentExpected - $installmentReceived), 2),
                ],
                [
                    'label' => 'Installment Late Fee',
                    'expected' => round($installmentLateFeeExpected, 2),
                    'received' => round($installmentLateFeeReceived, 2),
                    'pending' => round(max(0, $installmentLateFeeExpected - $installmentLateFeeReceived), 2),
                ],
                [
                    'label' => 'Exam Fee',
                    'expected' => round($examFeeExpected, 2),
                    'received' => round($examFeeReceived, 2),
                    'pending' => round(max(0, $examFeeExpected - $examFeeReceived), 2),
                ],
                [
                    'label' => 'Computer Total Amount',
                    'expected' => round($computerExpected, 2),
                    'received' => round($computerPaid, 2),
                    'pending' => round($computerPending, 2),
                ],
            ];
        }

        $studentsQuery = (clone $studentsBaseQuery)
            ->with([
                'admissionSession:id,session_name',
                'enrollments.course:id,title',
            ])
            ->withSum('studentFees as total_base_admission_amount', 'total_fee')
            ->withSum([
                'additionalFees as total_late_admission_amount' => function ($query) {
                    $query->whereIn('fee_type', ['admission_late_fee', 'late_admission']);
                },
            ], 'amount')
            ->withCount('enrollments')
            ->select('users.*')
            ->selectRaw("{$totalPayableExpr} as total_payable_amount")
            ->selectRaw("{$totalPaidExpr} as total_paid_amount")
            ->selectRaw("{$computerRefundExpr} as total_refunded_amount")
            ->selectRaw("GREATEST({$totalPaidExpr} - {$computerRefundExpr}, 0) as total_revenue_amount")
            ->selectRaw("{$totalPendingExpr} as total_pending_amount")
            ->orderByDesc('id');

        if ($selectedPaymentStatus === 'fully_paid') {
            $studentsQuery->havingRaw('total_pending_amount <= 0.01 AND total_payable_amount > 0');
        } elseif ($selectedPaymentStatus === 'partially_paid') {
            $studentsQuery->havingRaw('total_paid_amount > 0.01 AND total_pending_amount > 0.01');
        } elseif ($selectedPaymentStatus === 'pending') {
            $studentsQuery->havingRaw('total_paid_amount <= 0.01 AND total_payable_amount > 0.01');
        }

        $students = $studentsQuery->paginate(30)->withQueryString();

        $reportStudentIds = $students->getCollection()
            ->pluck('id')
            ->map(fn ($id) => (int) $id)
            ->filter(fn ($id) => $id > 0)
            ->values();

        if ($reportStudentIds->isNotEmpty()) {
            $latestSubmissionByStudent = AdmissionSubmission::query()
                ->whereIn('student_id', $reportStudentIds->all())
                ->orderByDesc('id')
                ->get(['student_id', 'mobile', 'personal_details'])
                ->unique('student_id')
                ->keyBy('student_id');

            $students->setCollection(
                $students->getCollection()->map(function (User $student) use ($latestSubmissionByStudent) {
                    $submission = $latestSubmissionByStudent->get((int) $student->id);
                    $mobile = trim((string) ($submission?->mobile ?? ''));

                    if ($mobile === '' && is_array($submission?->personal_details)) {
                        $mobile = trim((string) ($submission->personal_details['mobile'] ?? ''));
                    }

                    $student->report_mobile = $mobile !== ''
                        ? $mobile
                        : trim((string) ($student->mobile_number ?? ''));

                    return $student;
                })
            );
        }

        return view('admin.reports.students.index', [
            'students' => $students,
            'admissionSessions' => $admissionSessions,
            'courseOptions' => $courseOptions,
            'selectedSessionId' => $selectedSessionId,
            'selectedCourseId' => $selectedCourseId,
            'selectedPaymentStatus' => $selectedPaymentStatus,
            'search' => $searchTerm,
            'totalStudents' => $totalStudents,
            'totalLateAdmissionFee' => $totalLateAdmissionFee,
            'totalAdmissionAmount' => $totalAdmissionAmount,
            'financialSummary' => $financialSummary,
        ]);
    }
}
