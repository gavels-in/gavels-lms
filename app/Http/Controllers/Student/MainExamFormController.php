<?php

namespace App\Http\Controllers\Student;

use App\Http\Controllers\Controller;
use App\Models\Enrollment;
use App\Models\ExamForm;
use App\Models\ExamFormPayment;
use App\Models\ExamSubmission;
use App\Models\StudentFee;
use App\Services\RazorpayService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

class MainExamFormController extends Controller
{
    public function form(ExamForm $examForm)
    {
        $user = Auth::user();
        if (!$user || !method_exists($user, 'isStudent') || !$user->isStudent()) {
            abort(403);
        }

        $this->ensureEligibleOrFail($examForm, $user->id);

        return view('student.main-exam.form', [
            'examForm' => $examForm,
        ]);
    }

    public function submit(Request $request, ExamForm $examForm, RazorpayService $razorpay)
    {
        $user = Auth::user();
        if (!$user || !method_exists($user, 'isStudent') || !$user->isStudent()) {
            abort(403);
        }

        $this->ensureEligibleOrFail($examForm, (int) $user->id);

        $validated = $request->validate([
            'exam_mode' => ['required', 'in:open,center'],
            'aadhaar' => ['required', 'string', 'max:50'],
            'student_name' => ['required', 'string', 'max:255'],
            'signature' => ['required', 'file', 'max:5120', 'mimes:jpg,jpeg,png'],
        ]);

        $instituteId = (int) ($user->institute_id ?? 0);
        if ($instituteId <= 0) {
            abort(403);
        }

        $courseId = (int) ($examForm->course_id ?? 0);
        if ($courseId <= 0) {
            abort(403);
        }

        $mode = (string) $validated['exam_mode'];
        $fee = $mode === 'center'
            ? (int) ($examForm->center_mode_fee ?? 0)
            : (int) ($examForm->open_mode_fee ?? 0);
        if ($fee <= 0) {
            return back()->with('error', 'Exam fee not configured.');
        }

        $adminId = (int) ($examForm->course?->created_by ?? 0);
        if ($adminId <= 0) {
            return back()->with('error', 'Payment gateway not configured.');
        }

        $created = DB::transaction(function () use ($validated, $examForm, $instituteId, $courseId, $fee, $adminId) {
            $photoPath = null;
            $signaturePath = request()->file('signature')->store('main-exam/' . $instituteId . '/' . $courseId . '/' . (int) Auth::id(), 'public');

            $norm = function (string $v): string {
                $v = strtolower(trim($v));
                $v = preg_replace('/\s+/', ' ', $v);
                return (string) $v;
            };

            $submission = ExamSubmission::create([
                'institute_id' => $instituteId,
                'exam_form_id' => (int) $examForm->id,
                'course_id' => $courseId,
                'student_id' => (int) Auth::id(),
                'exam_mode' => (string) $validated['exam_mode'],
                'aadhaar' => (string) $validated['aadhaar'],
                'student_name' => (string) $validated['student_name'],
                'student_name_norm' => $norm((string) $validated['student_name']),
                'father_name' => '',
                'father_name_norm' => '',
                'mother_name' => '',
                'mother_name_norm' => '',
                'photo_path' => $photoPath,
                'signature_path' => $signaturePath,
                'exam_fee' => $fee,
                'status' => 'payment_pending',
            ]);

            $receipt = 'EXAMFORM_' . (int) $submission->id . '_' . (int) Auth::id() . '_' . time();

            return [
                'submission' => $submission,
                'receipt' => $receipt,
                'admin_id' => $adminId,
            ];
        });

        /** @var \App\Models\ExamSubmission $submission */
        $submission = $created['submission'];

        $api = $razorpay->apiForAdminOrFail((int) $created['admin_id']);
        $orderData = [
            'receipt' => (string) $created['receipt'],
            'amount' => (int) $fee * 100,
            'currency' => 'INR',
            'notes' => [
                'student_id' => (int) Auth::id(),
                'exam_submission_id' => (int) $submission->id,
                'course_id' => (int) $courseId,
                'admin_id' => (int) $created['admin_id'],
                'purpose' => 'main_exam_form',
            ],
        ];

        $razorpayOrder = $api->order->create($orderData);
        $orderId = (string) ($razorpayOrder['id'] ?? '');
        if ($orderId === '') {
            abort(500);
        }

        ExamFormPayment::create([
            'institute_id' => $instituteId,
            'exam_submission_id' => (int) $submission->id,
            'student_id' => (int) Auth::id(),
            'admin_id' => (int) $created['admin_id'],
            'amount' => (int) $fee,
            'razorpay_order_id' => $orderId,
            'status' => 'created',
        ]);

        return view('student.main-exam.razorpay', [
            'submission' => $submission,
            'amount' => (int) $fee,
            'razorpayOrderId' => $orderId,
            'keyId' => (string) $razorpay->getCredentialsForAdminOrFail((int) $created['admin_id'])['key_id'],
            'user' => $user,
        ]);
    }

    private function ensureEligibleOrFail(ExamForm $examForm, int $studentId): void
    {
        $user = Auth::user();
        if (!$user) {
            abort(403);
        }

        $hasEnrollment = Enrollment::query()
            ->where('user_id', $studentId)
            ->where('course_id', (int) $examForm->course_id)
            ->where('status', 'enrolled')
            ->exists();
        if (!$hasEnrollment) {
            abort(403);
        }

        $profileDone = Schema::hasColumn('users', 'profile_completed') ? (bool) ($user->profile_completed ?? false) : false;
        $docsDone = Schema::hasColumn('users', 'documents_completed') ? (bool) ($user->documents_completed ?? false) : false;
        if (!$profileDone || !$docsDone) {
            abort(403);
        }

        $feeCompleted = StudentFee::query()
            ->where('student_id', $studentId)
            ->where('course_id', (int) $examForm->course_id)
            ->where('status', 'completed')
            ->exists();
        if (!$feeCompleted) {
            abort(403);
        }

        if (!(bool) ($examForm->is_enabled ?? false)) {
            abort(403);
        }

        $today = now()->toDateString();
        if ($today < (string) $examForm->start_date || $today > (string) $examForm->end_date) {
            abort(403);
        }

        $activeExists = ExamSubmission::query()
            ->where('student_id', $studentId)
            ->where('exam_form_id', (int) $examForm->id)
            ->whereIn('status', ['under_review', 'approved'])
            ->exists();
        if ($activeExists) {
            abort(403);
        }
    }
}
