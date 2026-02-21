<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\Course;
use App\Models\Fee;
use App\Models\Installment;
use App\Models\Payment;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Schema;

class AdminFeeController extends Controller
{
    public function index(Course $course)
    {
        $fee = $course->fee;
        // NOTE: Installments now belong to StudentFee, not Fee
        // Course-level installments are templates only - actual installments are student-specific
        $installments = collect(); // Empty collection since installments are accessed via StudentFee
        if ($fee) {
            $this->authorize('view', $fee);
        } else {
            $this->authorize('viewAny', Fee::class);
        }

        $otherApprovedCoursesQuery = Course::query()
            ->where('id', '!=', $course->id)
            ->with('fee');

        $otherApprovedCourses = collect();

        if (Schema::hasColumn('fees', 'status')) {
            $otherApprovedCourses = (clone $otherApprovedCoursesQuery)
                ->whereHas('fee', function ($q) {
                    $q->whereRaw('LOWER(status) = ?', ['approved']);
                })
                ->orderByDesc('id')
                ->limit(20)
                ->get();
        }

        if ($otherApprovedCourses->isEmpty()) {
            $otherApprovedCourses = (clone $otherApprovedCoursesQuery)
                ->whereHas('fee')
                ->orderByDesc('id')
                ->limit(20)
                ->get();
        }

        return view('admin.fees.index', compact('course', 'fee', 'installments', 'otherApprovedCourses'));
    }

    public function store(Request $request, Course $course)
    {
        $this->authorize('create', Fee::class);
        $validated = $request->validate(['total_fee' => ['required', 'numeric', 'min:0']]);
        Fee::updateOrCreate(
            ['course_id' => $course->id],
            ['total_fee' => $validated['total_fee']]
        );
        return redirect()->route('admin.courses.fees.index', $course)->with('success', 'Fee set successfully.');
    }

    public function approve(Course $course)
    {
        $fee = $course->fee;
        if (!$fee) {
            return redirect()->route('admin.courses.fees.index', $course)->with('error', 'No fee record to approve.');
        }
        $this->authorize('update', $fee);

        $oldValue = $fee->only(['id', 'status']);
        if (\Illuminate\Support\Facades\Schema::hasColumn($fee->getTable(), 'status')) {
            $fee->forceFill(['status' => 'approved'])->save();
        }

        $fee->refresh();
        $newValue = $fee->only(['id', 'status']);
        AuditLog::logAction('fee_approval', 'Fee', (int) $fee->id, $oldValue, $newValue);
        return redirect()->route('admin.courses.fees.index', $course)->with('success', 'Fee approved.');
    }

    public function reject(Course $course)
    {
        $fee = $course->fee;
        if (!$fee) {
            return redirect()->route('admin.courses.fees.index', $course)->with('error', 'No fee record to reject.');
        }
        $this->authorize('update', $fee);

        $oldValue = $fee->only(['id', 'status']);
        if (\Illuminate\Support\Facades\Schema::hasColumn($fee->getTable(), 'status')) {
            $fee->forceFill(['status' => 'rejected'])->save();
        }

        $fee->refresh();
        $newValue = $fee->only(['id', 'status']);
        AuditLog::logAction('fee_rejection', 'Fee', (int) $fee->id, $oldValue, $newValue);
        return redirect()->route('admin.courses.fees.index', $course)->with('success', 'Fee rejected.');
    }

    /**
     * Mark installment as paid with paid amount
     * Saves payment record and updates installment status
     */
    public function markPaid(Request $request, Installment $installment)
    {
        $oldValue = $installment->only(['id', 'status', 'paid_amount', 'paid_at']);

        // Validate paid_amount: required, numeric, min 0, max installment amount
        $validated = $request->validate([
            'paid_amount' => ['required', 'numeric', 'min:0', 'max:' . $installment->amount],
        ]);

        // Prevent marking already paid installments
        if ($installment->status === 'paid') {
            return back()->with('error', 'This installment is already marked as paid.');
        }

        // Create payment record (using admin user ID)
        Payment::create([
            'admin_id' => (int) Auth::id(),
            'user_id' => Auth::id(),
            'installment_id' => $installment->id,
            'amount' => $validated['paid_amount'],
        ]);

        $installment->update([
            'status' => 'paid',
            'paid_at' => now(),
            'paid_amount' => (float) $installment->amount,
        ]);

        $installment->refresh();
        $newValue = $installment->only(['id', 'status', 'paid_amount', 'paid_at']);
        AuditLog::logAction('manual_payment_mark', 'Installment', (int) $installment->id, $oldValue, $newValue);

        return back()->with('success', 'Installment marked as paid.');
    }
}
