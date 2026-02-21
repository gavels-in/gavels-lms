<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AdmissionSession;
use App\Models\AdditionalFee;
use App\Models\Course;
use App\Models\AdmissionSubmission;
use App\Models\ComputerRequest;
use App\Models\Enrollment;
use App\Models\ExamFormPayment;
use App\Models\ExamSubmission;
use App\Models\Fee;
use App\Models\Payment;
use App\Models\PaymentItem;
use App\Models\Panchayat;
use App\Models\StudentFee;
use App\Models\StudentInstallment;
use App\Models\User;
use App\Services\CourseAssignmentService;
use App\Services\LateFeeCalculatorService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;
use Illuminate\Validation\Rule;

class StudentManagementController extends Controller
{
    /* ===============================
     * STUDENT LIST
     * =============================== */
    public function index()
    {
        $studentsQuery = User::where('role', 'student');

        if (auth()->check() && auth()->user()->isAdmin()) {
            $studentsQuery->where('admin_id', (int) auth()->id());
        }

        $students = $studentsQuery
            ->with(['enrollments.course:id,title'])
            ->withCount('enrollments')
            ->orderByDesc('id')
            ->get();

        $studentIds = $students->pluck('id')->filter()->values();
        if ($studentIds->isNotEmpty()) {
            $latestSubmissionByStudent = AdmissionSubmission::query()
                ->whereIn('student_id', $studentIds)
                ->orderByDesc('id')
                ->get(['student_id', 'mobile', 'personal_details'])
                ->unique('student_id')
                ->keyBy('student_id');

            $students->transform(function (User $student) use ($latestSubmissionByStudent) {
                $submission = $latestSubmissionByStudent->get((int) $student->id);
                $mobile = $submission?->mobile;

                if (!$mobile && is_array($submission?->personal_details)) {
                    $mobile = $submission->personal_details['mobile'] ?? null;
                }

                $student->mobile_number = $mobile;
                return $student;
            });
        }

        if (auth()->user()->role === 'super_admin') {
            return view('super-admin.students.index', compact('students'));
        }

        return view('admin.students.index', compact('students'));
    }

    /* ===============================
     * CREATE STUDENT
     * =============================== */
    public function create()
    {
        if (auth()->user()->role === 'super_admin') {
            abort(403);
        }

        $adminId = (int) auth()->id();

        $panchayats = Panchayat::where('admin_id', $adminId)
            ->orderBy('name')
            ->get(['id', 'name']);

        $admissionSessions = AdmissionSession::query()
            ->where('admin_id', $adminId)
            ->orderByDesc('is_active')
            ->orderByDesc('start_date')
            ->orderByDesc('id')
            ->get(['id', 'session_name', 'is_active']);

        return view('admin.students.create', compact('panchayats', 'admissionSessions'));
    }

    public function store(Request $request)
    {
        if (auth()->user()->role === 'super_admin') {
            abort(403);
        }

        $adminId = (int) auth()->id();

        $validated = $request->validate([
            'name'     => 'required|string|max:255',
            'email'    => 'required|email|unique:users',
            'password' => 'required|string|min:8|confirmed',
            'panchayat_id' => 'nullable|exists:panchayats,id',
            'admission_session_id' => [
                'nullable',
                'integer',
                Rule::exists('admission_sessions', 'id')->where(function ($query) use ($adminId) {
                    $query->where('admin_id', $adminId);
                }),
            ],
        ]);

        User::create([
            'name'     => $validated['name'],
            'email'    => $validated['email'],
            'password' => Hash::make($validated['password']),
            'role'     => 'student',
            'admin_id'  => $adminId,
            'panchayat_id' => $validated['panchayat_id'] ?? null,
            'admission_session_id' => isset($validated['admission_session_id'])
                ? (int) $validated['admission_session_id'] ?: null
                : null,
        ]);

        return redirect()->route('admin.students.index')
            ->with('success', 'Student created successfully');
    }

    /* ===============================
     * EDIT / UPDATE
     * =============================== */
    public function edit(User $student)
    {
        if ($student->role !== 'student') {
            abort(403);
        }

        if (auth()->check() && auth()->user()->isAdmin() && (int) ($student->admin_id ?? 0) !== (int) auth()->id()) {
            abort(403);
        }

        $adminId = (int) auth()->id();

        $panchayats = Panchayat::where('admin_id', $adminId)
            ->orderBy('name')
            ->get(['id', 'name']);

        $admissionSessions = AdmissionSession::query()
            ->where('admin_id', $adminId)
            ->orderByDesc('is_active')
            ->orderByDesc('start_date')
            ->orderByDesc('id')
            ->get(['id', 'session_name', 'is_active']);

        return view('admin.students.edit', compact('student', 'panchayats', 'admissionSessions'));
    }

    public function update(Request $request, User $student)
    {
        if ($student->role !== 'student') {
            abort(403);
        }

        if (auth()->check() && auth()->user()->isAdmin() && (int) ($student->admin_id ?? 0) !== (int) auth()->id()) {
            abort(403);
        }

        $adminId = (int) auth()->id();

        $validated = $request->validate([
            'name'     => 'required|string|max:255',
            'email'    => 'required|email|unique:users,email,' . $student->id,
            'password' => 'nullable|string|min:8|confirmed',
            'panchayat_id' => 'nullable|exists:panchayats,id',
            'admission_session_id' => [
                'nullable',
                'integer',
                Rule::exists('admission_sessions', 'id')->where(function ($query) use ($adminId) {
                    $query->where('admin_id', $adminId);
                }),
            ],
        ]);

        $data = [
            'name'  => $validated['name'],
            'email' => $validated['email'],
            'panchayat_id' => $validated['panchayat_id'] ?? null,
            'admission_session_id' => isset($validated['admission_session_id'])
                ? (int) $validated['admission_session_id'] ?: null
                : null,
        ];

        if (!empty($validated['password'])) {
            $data['password'] = Hash::make($validated['password']);
        }

        $student->update($data);

        return redirect()->route('admin.students.index')
            ->with('success', 'Student updated successfully');
    }

    /* ===============================
     * SHOW STUDENT
     * =============================== */
    public function show(User $student, LateFeeCalculatorService $lateFeeCalculator)
    {
        if ($student->role !== 'student') {
            abort(404);
        }

        if (auth()->check() && auth()->user()->isAdmin() && (int) ($student->admin_id ?? 0) !== (int) auth()->id()) {
            abort(403);
        }

        $student->load('admissionSession', 'enrollments.course', 'enrollments.studentFee.installments', 'enrollments.studentFee.additionalFees');

        $latestAdmissionSubmission = AdmissionSubmission::query()
            ->where('student_id', (int) $student->id)
            ->orderByDesc('id')
            ->first();

        $latestExamSubmission = ExamSubmission::query()
            ->where('student_id', (int) $student->id)
            ->orderByDesc('id')
            ->first();

        $latestExamPayment = null;
        if ($latestExamSubmission) {
            $latestExamPayment = ExamFormPayment::query()
                ->where('exam_submission_id', (int) $latestExamSubmission->id)
                ->where('status', 'success')
                ->orderByDesc('paid_at')
                ->orderByDesc('id')
                ->first();
        }

        $studentFees = $student->enrollments
            ->pluck('studentFee')
            ->filter()
            ->values();

        $principalByInstallmentId = [];
        $lateByInstallmentId = [];
        $payableByInstallmentId = [];

        $installmentRows = collect();
        foreach ($studentFees as $fee) {
            $feeInstallments = collect($fee->installments ?? [])->sortBy('installment_no')->values();
            $courseId = (int) ($fee->enrollment?->course_id ?? 0) ?: null;

            foreach ($feeInstallments as $installment) {
                $principal = Schema::hasColumn('student_installments', 'base_amount')
                    ? (float) ($installment->base_amount ?? $installment->amount ?? 0)
                    : (float) ($installment->amount ?? 0);
                $paidAmount = round((float) ($installment->paid_amount ?? 0), 2);
                $totalPayable = (float) $lateFeeCalculator->getPayable($installment, $feeInstallments, null, $courseId);
                $isPaidInstallment = (string) ($installment->status ?? '') === 'paid';
                $lateFeeApplied = $isPaidInstallment
                    ? round(max(0, $paidAmount - $principal), 2)
                    : round(max(0, $totalPayable - $principal), 2);
                $pendingAmount = round(max(0, $totalPayable - $paidAmount), 2);

                $status = 'Pending';
                if ((string) ($installment->status ?? '') === 'paid') {
                    $status = 'Paid';
                } elseif (method_exists($installment, 'dueState') && $installment->dueState() === 'overdue') {
                    $status = 'Overdue';
                }

                $principalByInstallmentId[(int) $installment->id] = round($principal, 2);
                $lateByInstallmentId[(int) $installment->id] = $lateFeeApplied;
                $payableByInstallmentId[(int) $installment->id] = round($totalPayable, 2);

                $installmentRows->push((object) [
                    'id' => (int) $installment->id,
                    'installment_no' => (int) ($installment->installment_no ?? 0),
                    'installment_amount' => round($principal, 2),
                    'late_fee_applied' => $lateFeeApplied,
                    'total_installment_payable' => round($totalPayable, 2),
                    'paid_amount' => $paidAmount,
                    'pending_amount' => $pendingAmount,
                    'status_label' => $status,
                    'due_date' => $installment->due_date,
                    'paid_at' => $installment->paid_at,
                ]);
            }
        }

        $installmentRows = $installmentRows
            ->sortBy([
                ['installment_no', 'asc'],
                ['id', 'asc'],
            ])
            ->values();

        $admissionInstallments = $installmentRows->where('installment_no', 1);
        $otherInstallments = $installmentRows->where('installment_no', '>', 1);

        $admissionFeeExpected = round((float) $admissionInstallments->sum('installment_amount'), 2);
        $admissionFeePaid = round((float) $admissionInstallments
            ->where('status_label', 'Paid')
            ->sum('installment_amount'), 2);

        $admissionLateExpected = round((float) AdditionalFee::query()
            ->where('student_id', (int) $student->id)
            ->whereIn('fee_type', ['admission_late_fee', 'late_admission'])
            ->sum('amount'), 2);
        $admissionLatePaid = round((float) AdditionalFee::query()
            ->where('student_id', (int) $student->id)
            ->whereIn('fee_type', ['admission_late_fee', 'late_admission'])
            ->where('status', 'paid')
            ->sum('amount'), 2);

        $installmentPrincipalExpected = round((float) $otherInstallments->sum('installment_amount'), 2);
        $installmentPrincipalPaid = round((float) $otherInstallments
            ->where('status_label', 'Paid')
            ->sum('installment_amount'), 2);

        $installmentLateExpected = round((float) $otherInstallments->sum('late_fee_applied'), 2);
        $installmentLatePaid = round((float) $otherInstallments
            ->where('status_label', 'Paid')
            ->sum(function ($row) {
                return max(0, (float) ($row->paid_amount ?? 0) - (float) ($row->installment_amount ?? 0));
            }), 2);

        $examFeeExpected = round((float) (($latestExamSubmission?->exam_fee ?? 0)), 2);
        $examFeePaid = round((float) ExamFormPayment::query()
            ->where('student_id', (int) $student->id)
            ->where('status', 'success')
            ->sum('amount'), 2);

        $computerRequests = ComputerRequest::query()
            ->where('student_id', (int) $student->id)
            ->with(['product.course:id,title', 'installments'])
            ->orderByDesc('id')
            ->get();

        $computerActiveRequest = $computerRequests->first(function ($request) {
            return in_array((string) ($request->status ?? ''), ComputerRequest::ACTIVE_STATUSES, true);
        }) ?? $computerRequests->first();

        $computerDepositExpected = round((float) $computerRequests->sum(function ($request) {
            return (float) ($request->product?->deposit_amount ?? 0);
        }), 2);
        $computerDepositPaid = round((float) $computerRequests->sum(function ($request) {
            if (!(bool) ($request->deposit_paid ?? false)) {
                return 0;
            }

            return (float) ($request->product?->deposit_amount ?? 0);
        }), 2);
        $computerInstallmentExpected = round((float) $computerRequests->sum(function ($request) {
            return (float) collect($request->installments ?? [])->sum('amount');
        }), 2);
        $computerInstallmentPaid = round((float) $computerRequests->sum(function ($request) {
            return (float) collect($request->installments ?? [])->where('status', 'paid')->sum('amount');
        }), 2);
        $computerInstallmentIds = $computerRequests
            ->pluck('installments')
            ->flatten(1)
            ->pluck('id')
            ->map(fn ($id) => (int) $id)
            ->filter(fn ($id) => $id > 0)
            ->unique()
            ->values()
            ->all();
        $paidComputerInstallmentIds = !empty($computerInstallmentIds)
            ? PaymentItem::query()
                ->where('type', 'computer')
                ->whereIn('reference_id', $computerInstallmentIds)
                ->whereHas('payment', function ($q) use ($student) {
                    $q->where('user_id', (int) $student->id)
                        ->where('status', 'success');
                })
                ->pluck('reference_id')
                ->map(fn ($id) => (int) $id)
                ->filter(fn ($id) => $id > 0)
                ->unique()
                ->values()
                ->all()
            : [];
        $computerRefundFallback = round((float) $computerRequests->sum(function ($request) {
            return (float) ($request->refund_amount ?? 0);
        }), 2);
        $computerRequestIds = $computerRequests->pluck('id')->map(fn ($id) => (int) $id)->filter()->values()->all();
        $computerRefundFromLedger = !empty($computerRequestIds)
            ? round((float) PaymentItem::query()
                ->where('type', 'refund')
                ->where('direction', 'debit')
                ->whereIn('reference_id', $computerRequestIds)
                ->whereHas('payment', function ($q) use ($student) {
                    $q->where('user_id', (int) $student->id)
                        ->where('status', 'success');
                })
                ->sum('amount'), 2)
            : 0.0;
        $computerRefund = $computerRefundFromLedger > 0 ? $computerRefundFromLedger : $computerRefundFallback;

        $computerExpected = round($computerDepositExpected + $computerInstallmentExpected, 2);
        $computerPaid = round($computerDepositPaid + $computerInstallmentPaid, 2);
        $computerPending = round(max(0, $computerExpected - $computerPaid - $computerRefund), 2);

        $financialBreakdown = [
            [
                'category' => 'Admission Fee',
                'expected' => $admissionFeeExpected,
                'paid' => $admissionFeePaid,
                'pending' => round(max(0, $admissionFeeExpected - $admissionFeePaid), 2),
            ],
            [
                'category' => 'Admission Late Fee',
                'expected' => $admissionLateExpected,
                'paid' => $admissionLatePaid,
                'pending' => round(max(0, $admissionLateExpected - $admissionLatePaid), 2),
            ],
            [
                'category' => 'Installment Principal Total',
                'expected' => $installmentPrincipalExpected,
                'paid' => $installmentPrincipalPaid,
                'pending' => round(max(0, $installmentPrincipalExpected - $installmentPrincipalPaid), 2),
            ],
            [
                'category' => 'Installment Late Fee Total',
                'expected' => $installmentLateExpected,
                'paid' => $installmentLatePaid,
                'pending' => round(max(0, $installmentLateExpected - $installmentLatePaid), 2),
            ],
            [
                'category' => 'Exam Fee',
                'expected' => $examFeeExpected,
                'paid' => $examFeePaid,
                'pending' => round(max(0, $examFeeExpected - $examFeePaid), 2),
            ],
            [
                'category' => 'Computer Total Amount',
                'expected' => $computerExpected,
                'paid' => $computerPaid,
                'pending' => $computerPending,
            ],
        ];

        $grandTotalPayable = round((float) collect($financialBreakdown)->sum('expected'), 2);
        $grandTotalPaid = round((float) collect($financialBreakdown)->sum('paid'), 2);
        $grandTotalPending = round((float) collect($financialBreakdown)->sum('pending'), 2);
        $grandTotalRefunded = round((float) $computerRefund, 2);
        $grandTotalRevenue = round(max(0, $grandTotalPaid - $grandTotalRefunded), 2);

        $courseTitles = $student->enrollments
            ->map(fn ($enrollment) => $enrollment->course?->title)
            ->filter()
            ->unique()
            ->values();

        $admissionDetails = [
            'admission_fee' => $admissionFeeExpected,
            'admission_late_fee' => $admissionLateExpected,
            'status' => ($admissionFeeExpected + $admissionLateExpected) <= 0
                ? 'Pending'
                : (($admissionFeePaid + $admissionLatePaid) <= 0
                    ? 'Pending'
                    : ((($admissionFeePaid + $admissionLatePaid) + 0.01) >= ($admissionFeeExpected + $admissionLateExpected)
                        ? 'Paid'
                        : 'Partial')),
            'due_date' => optional($admissionInstallments->sortBy('due_date')->first())->due_date,
            'paid_date' => optional($admissionInstallments->sortByDesc('paid_at')->first())->paid_at,
            'form_status' => (string) ($latestAdmissionSubmission?->status ?? 'Not Submitted'),
        ];

        $examDetails = [
            'fee' => $examFeeExpected,
            'status' => !$latestExamSubmission
                ? 'Exam Not Assigned'
                : (($examFeePaid + 0.01) >= $examFeeExpected && $examFeeExpected > 0 ? 'Paid' : 'Pending'),
            'mode' => $latestExamSubmission
                ? ucfirst((string) ($latestExamSubmission->exam_mode ?? ''))
                : null,
            'form_status' => $latestExamSubmission
                ? ucfirst(str_replace('_', ' ', (string) ($latestExamSubmission->status ?? '')))
                : null,
            'paid_date' => $latestExamPayment?->paid_at,
        ];

        $admissionAddress = 'N/A';
        if ($latestAdmissionSubmission) {
            $fullAddress = trim(implode(', ', array_filter([
                (string) ($latestAdmissionSubmission->city ?? ''),
                (string) ($latestAdmissionSubmission->district ?? ''),
                (string) ($latestAdmissionSubmission->contact_state ?? ''),
            ])));
            if ((string) ($latestAdmissionSubmission->pin_code ?? '') !== '') {
                $fullAddress .= ($fullAddress !== '' ? ' - ' : '') . (string) $latestAdmissionSubmission->pin_code;
            }

            if ($fullAddress !== '') {
                $admissionAddress = $fullAddress;
            } elseif (is_array($latestAdmissionSubmission->personal_details ?? null)) {
                $admissionAddress = (string) ($latestAdmissionSubmission->personal_details['address'] ?? 'N/A');
            }
        }

        $submissionDocs = is_array($latestAdmissionSubmission?->documents ?? null)
            ? $latestAdmissionSubmission->documents
            : [];
        $passportPhotoPath = (string) ($submissionDocs['passport_photo'] ?? '');

        $basicDetails = [
            'student_id' => (int) $student->id,
            'student_name' => (string) ($student->name ?? ''),
            'course' => $courseTitles->isNotEmpty() ? $courseTitles->implode(', ') : 'N/A',
            'admission_session' => (string) ($student->admissionSession?->session_name ?? 'N/A'),
            'joined_date' => $student->created_at,
            'father_or_husband_name' => (string) ($latestAdmissionSubmission?->father_or_husband_name ?? 'N/A'),
            'mother_name' => (string) ($latestAdmissionSubmission?->mother_name ?? 'N/A'),
            'mobile' => (string) ($latestAdmissionSubmission?->mobile
                ?? ($latestAdmissionSubmission?->personal_details['mobile'] ?? 'N/A')),
            'email' => (string) ($latestAdmissionSubmission?->email ?? ($student->email ?? 'N/A')),
            'address' => $admissionAddress,
            'photo_path' => $passportPhotoPath,
        ];

        $computerActiveStatus = (string) ($computerActiveRequest?->status ?? '');
        if ((bool) ($computerActiveRequest?->deposit_forfeited ?? false) && $computerActiveStatus !== 'forfeited') {
            $computerActiveStatus = 'forfeited';
        }

        $computerEnrollment = $computerActiveRequest;
        $computerLedger = $computerRequests;
        $computerSummary = [
            'deposit' => $computerDepositPaid,
            'deposit_expected' => $computerDepositExpected,
            'installment' => $computerInstallmentPaid,
            'installment_expected' => $computerInstallmentExpected,
            'usage' => 0.0,
            'refund' => $computerRefund,
            'total_refunded' => $computerRefund,
            'total_paid' => $computerPaid,
            'total_expected' => $computerExpected,
            'total_pending' => $computerPending,
            'pending_installment' => round(max(0, $computerInstallmentExpected - $computerInstallmentPaid), 2),
            'request_count' => (int) $computerRequests->count(),
            'active_request_id' => (int) ($computerActiveRequest?->id ?? 0),
            'active_status' => $computerActiveStatus !== '' ? $computerActiveStatus : 'N/A',
            'delivery_mode' => (string) ($computerActiveRequest?->delivery_mode ?? 'N/A'),
            'expected_delivery_date' => $computerActiveRequest?->expected_delivery_date,
            'issue_date' => $computerActiveRequest?->issue_date,
            'courier_tracking_id' => (string) ($computerActiveRequest?->courier_tracking_id ?? ''),
            'delivery_address' => (string) ($computerActiveRequest?->delivery_address ?? ''),
        ];

        return view('admin.students.show', compact(
            'student',
            'computerEnrollment',
            'computerLedger',
            'computerSummary',
            'computerRequests',
            'basicDetails',
            'financialBreakdown',
            'grandTotalPayable',
            'grandTotalPaid',
            'grandTotalPending',
            'grandTotalRefunded',
            'grandTotalRevenue',
            'admissionDetails',
            'installmentRows',
            'examDetails',
            'paidComputerInstallmentIds',
            'latestAdmissionSubmission'
        ));
    }

    /* ===============================
     * ASSIGN COURSE FORM
     * =============================== */
    public function assignCourse(User $student)
    {
        if ($student->role !== 'student') {
            abort(404);
        }

        $courses = Course::all();

        return view('admin.students.assign-course', compact('student', 'courses'));
    }

    /* ===============================
     * STORE COURSE ASSIGNMENT
     * Rules: no record → allow + create; status=completed → allow + create NEW;
     * status in (pending, approved) → block, show "Course already active".
     * =============================== */
    public function storeCourseAssignment(Request $request, User $student, CourseAssignmentService $assignmentService)
    {
        if ($student->role !== 'student') {
            abort(404);
        }

        $validated = $request->validate([
            'course_id' => ['required', 'exists:courses,id'],
        ], ['course_id.exists' => 'The selected course is invalid.']);

        $course = Course::findOrFail($validated['course_id']);
        $check = $assignmentService->canAssignCourse($student, $course);

        if (!$check['allowed']) {
            return redirect()->route('admin.students.fees.index', $student)
                ->with('error', $check['message'] ?? 'Course already active.');
        }

        $enrollment = $assignmentService->ensureEnrollment($student, $course);
        $courseFee = Fee::where('course_id', $course->id)->first();

        $totalFee = $courseFee
            ? (float) ($courseFee->total_fee ?? 0)
            : (float) ($course->price ?? 0);
        $assignmentService->createStudentFee($enrollment, $totalFee, CourseAssignmentService::STATUS_PENDING);

        return redirect()->route('admin.students.fees.index', $student)
            ->with('success', $check['existingStudentFee'] ? 'New fee cycle created.' : 'Course assigned successfully.');
    }

    /* ===============================
     * DELETE STUDENT
     * =============================== */
    public function destroy(User $student)
    {
        if ($student->role !== 'student') {
            abort(403);
        }

        $student->delete();

        $route = (auth()->check() && auth()->user() && auth()->user()->role === 'super_admin')
            ? 'super-admin.students.index'
            : 'admin.students.index';

        return redirect()->route($route)
            ->with('success', 'Student deleted successfully');
    }

    public function destroyEnrollment(User $student, Enrollment $enrollment)
    {
        if ($student->role !== 'student') {
            abort(404);
        }

        if ((int) $enrollment->user_id !== (int) $student->id) {
            abort(404);
        }

        $studentFeeIds = StudentFee::where('enrollment_id', (int) $enrollment->id)->pluck('id');
        $installmentIds = $studentFeeIds->isNotEmpty()
            ? StudentInstallment::whereIn('student_fee_id', $studentFeeIds)->pluck('id')
            : collect();

        $hasPaidAmount = $studentFeeIds->isNotEmpty()
            ? StudentInstallment::whereIn('student_fee_id', $studentFeeIds)
                ->where('paid_amount', '>', 0)
                ->exists()
            : false;

        $hasSuccessfulPayment = $installmentIds->isNotEmpty()
            ? Payment::whereIn('installment_id', $installmentIds)
                ->where('status', 'success')
                ->where('amount', '>', 0)
                ->exists()
            : false;

        if ($hasPaidAmount || $hasSuccessfulPayment) {
            return back()->with('error', 'Cannot remove this course because payment record(s) exist.');
        }

        DB::transaction(function () use ($enrollment, $studentFeeIds) {
            if ($studentFeeIds->isNotEmpty()) {
                $installmentIds = StudentInstallment::whereIn('student_fee_id', $studentFeeIds)->pluck('id');
                if ($installmentIds->isNotEmpty()) {
                    Payment::whereIn('installment_id', $installmentIds)->delete();
                }
                StudentInstallment::whereIn('student_fee_id', $studentFeeIds)->delete();
                StudentFee::whereIn('id', $studentFeeIds)->delete();
            }

            $enrollment->delete();
        });

        return back()->with('success', 'Course removed from student successfully.');
    }
}
