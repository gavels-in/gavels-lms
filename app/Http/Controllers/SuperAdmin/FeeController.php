<?php

namespace App\Http\Controllers\SuperAdmin;

use App\Http\Controllers\Controller;
use App\Models\Course;
use App\Models\Enrollment;
use App\Models\Fee;
use App\Models\StudentFee;
use App\Models\Payment;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class FeeController extends Controller
{
    /**
     * Display all fees across all courses (read-only)
     */
    public function index()
    {
        // Ensure user is super admin
        if (!Auth::user()->isSuperAdmin()) {
            abort(403, 'Only super admins can access this page.');
        }

        // NOTE: Installments now belong to StudentFee, not Fee
        // Access installments through StudentFee for each student
        $courses = Course::with('fee')->get();
        
        return view('super-admin.fees.index', compact('courses'));
    }

    /**
     * Display fee details for a specific course (read-only)
     */
    public function showCourseFee(Course $course)
    {
        if (!Auth::user()->isSuperAdmin()) {
            abort(403, 'Only super admins can access this page.');
        }

        $fee = $course->fee;
        $installments = collect();
        
        $studentSummaries = [];
        if ($fee) {
            $enrollments = Enrollment::where('course_id', $course->id)
                ->where('status', 'enrolled')
                ->with(['user', 'studentFee.installments'])
                ->get();
            
            $enrollmentIds = $enrollments->pluck('id')->unique();
            $studentFees = StudentFee::whereIn('enrollment_id', $enrollmentIds)
                ->with('installments')
                ->get()
                ->keyBy('enrollment_id');
            
            $allInstallmentIds = $studentFees->pluck('installments')->flatten()->pluck('id')->unique();
            $allPayments = Payment::whereIn('installment_id', $allInstallmentIds)
                ->get()
                ->groupBy('user_id')
                ->map(function ($payments) {
                    return [
                        'by_installment' => $payments->groupBy('installment_id'),
                        'total' => $payments->sum('amount'),
                    ];
                });
            
            foreach ($enrollments as $enrollment) {
                $studentFee = $studentFees->get($enrollment->id);
                
                if ($studentFee) {
                    $studentInstallments = $studentFee->installments;
                    
                    $userPayments = $allPayments->get($enrollment->user_id);
                    if ($userPayments) {
                        $paidInstallments = $studentInstallments->filter(function ($installment) use ($userPayments) {
                            return $userPayments['by_installment']->has($installment->id);
                        })->pluck('id')->toArray();
                        
                        $totalPaid = $userPayments['total'];
                    } else {
                        $paidInstallments = [];
                        $totalPaid = 0;
                    }
                    
                    $studentSummaries[] = [
                        'student' => $enrollment->user,
                        'total_paid' => $totalPaid,
                        'paid_installments' => count($paidInstallments),
                        'total_installments' => $studentInstallments->count(),
                        'pending_installments' => $studentInstallments->count() - count($paidInstallments),
                    ];
                }
            }
        }
        
        return view('super-admin.fees.show', compact('course', 'fee', 'installments', 'studentSummaries'));
    }

    /**
     * Display all payments (read-only)
     */
    public function payments()
    {
        // Ensure user is super admin
        if (!Auth::user()->isSuperAdmin()) {
            abort(403, 'Only super admins can access this page.');
        }

        // NOTE: Installments now belong to StudentFee
        // Access installments through StudentFee->installments
        $payments = Payment::with(['user', 'installment.studentFee.course'])
            ->orderBy('created_at', 'desc')
            ->paginate(50);
        
        return view('super-admin.fees.payments', compact('payments'));
    }
}
