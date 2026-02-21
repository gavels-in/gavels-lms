<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\Course;
use App\Models\Fee;
use App\Models\Installment;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class FeeController extends Controller
{
    public function index(Course $course)
    {
        // Ensure user is admin (middleware should handle this, but double-check)
        if (!Auth::check() || !Auth::user()->isAdmin()) {
            abort(403, 'Only admins can access this page.');
        }

        $fee = $course->fee;
        // NOTE: Installments now belong to StudentFee, not Fee
        // Course-level installments are templates only - actual installments are student-specific
        $installments = collect(); // Empty collection since installments are accessed via StudentFee
        return view('admin.fees.index', compact('course', 'fee', 'installments'));
    }

    public function store(Request $request, Course $course)
    {
        // Ensure user is admin
        if (!Auth::user()->isAdmin()) {
            abort(403, 'Only admins can create fees.');
        }

        $validated = $request->validate([
            'total_fee' => ['required', 'numeric', 'min:0'],
        ]);

        $fee = Fee::updateOrCreate(
            ['course_id' => $course->id],
            ['total_amount' => $validated['total_fee']]
        );

        return redirect()->route('admin.courses.fees.index', $course)
            ->with('success', 'Fee set successfully.');
    }

    public function storeInstallment(Request $request, Course $course)
    {
        // Ensure user is admin
        if (!Auth::user()->isAdmin()) {
            abort(403, 'Only admins can create installments.');
        }

        // NOTE: Course-level installments are no longer supported
        // Installments must be created through StudentFee
        return back()->with('error', 'Course-level installments are no longer supported. Create installments through Student Fee assignment.');
    }

    public function markPaid(Installment $installment)
    {
        // Ensure user is admin
        if (!Auth::user()->isAdmin()) {
            abort(403, 'Only admins can mark installments as paid.');
        }

        $installment->update([
            'status' => 'paid',
            'paid_at' => now(),
            'paid_amount' => (float) $installment->amount,
        ]);
        return back()->with('success', 'Installment marked as paid.');
    }

    public function deleteInstallment(Installment $installment)
    {
        // Ensure user is admin
        if (!Auth::user()->isAdmin()) {
            abort(403, 'Only admins can delete installments.');
        }

        $installment->delete();
        return back()->with('success', 'Installment deleted.');
    }

    public function approveFee(Course $course)
    {
        if (!Auth::user()->isAdmin()) {
            abort(403, 'Only admins can approve fees.');
        }

        $fee = $course->fee;
        if (!$fee) {
            return redirect()->route('admin.courses.fees.index', $course)
                ->with('error', 'No fee record to approve.');
        }

        $oldValue = $fee->only(['id', 'status']);

        if (\Illuminate\Support\Facades\Schema::hasColumn($fee->getTable(), 'status')) {
            $fee->forceFill(['status' => 'approved'])->save();
        }

        $fee->refresh();
        $newValue = $fee->only(['id', 'status']);
        AuditLog::logAction('fee_approval', 'Fee', (int) $fee->id, $oldValue, $newValue);

        return redirect()->route('admin.courses.fees.index', $course)
            ->with('success', 'Fee approved.');
    }

    public function rejectFee(Course $course)
    {
        if (!Auth::user()->isAdmin()) {
            abort(403, 'Only admins can reject fees.');
        }

        $fee = $course->fee;
        if (!$fee) {
            return redirect()->route('admin.courses.fees.index', $course)
                ->with('error', 'No fee record to reject.');
        }

        $oldValue = $fee->only(['id', 'status']);

        if (\Illuminate\Support\Facades\Schema::hasColumn($fee->getTable(), 'status')) {
            $fee->forceFill(['status' => 'rejected'])->save();
        }

        $fee->refresh();
        $newValue = $fee->only(['id', 'status']);
        AuditLog::logAction('fee_rejection', 'Fee', (int) $fee->id, $oldValue, $newValue);

        return redirect()->route('admin.courses.fees.index', $course)
            ->with('success', 'Fee rejected.');
    }
}
