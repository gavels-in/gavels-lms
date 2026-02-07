<?php

namespace App\Http\Controllers\Student;

use App\Http\Controllers\Controller;
use App\Models\Enrollment;
use App\Models\Payment;
use App\Services\LateFeeCalculatorService;
use Illuminate\Support\Facades\Auth;

class FeeController extends Controller
{
    public function index(LateFeeCalculatorService $lateFeeCalculator)
    {
        if (!Auth::user()->isStudent()) {
            abort(403, 'Only students can access this page.');
        }

        $enrollments = Enrollment::where('user_id', Auth::id())
            ->with(['course:id,title', 'studentFee.installments'])
            ->orderBy('id')
            ->get();

        foreach ($enrollments as $enrollment) {
            $fee = $enrollment->studentFee;
            if (!$fee || !$fee->installments) {
                continue;
            }
            $installments = $fee->installments;
            $courseId = (int) $enrollment->course_id;
            $plan = $lateFeeCalculator->getActivePlan($courseId);
            foreach ($installments as $inst) {
                $display = $lateFeeCalculator->getDisplayData($inst, $installments, $plan, $courseId);
                $inst->days_late = $display['days_late'];
                $inst->total_days_late = $display['total_days_late'];
                $inst->slab_label = $display['slab_label'];
                $inst->late_fee_display = $display;
            }
        }

        $recentPayments = Payment::where('user_id', Auth::id())
            ->orderByDesc('paid_at')
            ->limit(5)
            ->get();

        return view('student.fees.index', [
            'enrollments'    => $enrollments,
            'recentPayments' => $recentPayments,
        ]);
    }
}
