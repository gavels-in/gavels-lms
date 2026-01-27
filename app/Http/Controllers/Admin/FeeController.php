<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Course;
use App\Models\Fee;
use App\Models\Installment;
use App\Models\LateFee;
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
            'total_amount' => ['required', 'numeric', 'min:0'],
        ]);

        $fee = Fee::updateOrCreate(
            ['course_id' => $course->id],
            ['total_amount' => $validated['total_amount']]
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

        $installment->update(['status' => 'paid']);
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

    public function storeLateFee(Request $request, Installment $installment)
    {
        // Ensure user is admin
        if (!Auth::user()->isAdmin()) {
            abort(403, 'Only admins can configure late fees.');
        }

        // NOTE: Installments now belong to StudentFee
        // Access installments through StudentFee->installments() instead
        $studentFee = $installment->studentFee;
        if (!$studentFee) {
            return back()->with('error', 'Installment is not linked to a student fee.');
        }
        
        $isLastInstallment = $installment->installment_no === $studentFee->installments->max('installment_no');
        if (!$isLastInstallment) {
            return back()->with('error', 'Late fee can only be set on the last installment.');
        }

        $validated = $request->validate([
            'days_late' => ['required', 'integer', 'min:1'],
            'late_amount' => ['required', 'numeric', 'min:0'],
        ]);

        LateFee::updateOrCreate(
            ['installment_id' => $installment->id],
            [
                'days_late' => $validated['days_late'],
                'late_amount' => $validated['late_amount'],
            ]
        );

        return back()->with('success', 'Late fee configured successfully.');
    }

    public function deleteLateFee(LateFee $lateFee)
    {
        // Ensure user is admin
        if (!Auth::user()->isAdmin()) {
            abort(403, 'Only admins can delete late fees.');
        }

        $lateFee->delete();
        return back()->with('success', 'Late fee deleted.');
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

        if (\Illuminate\Support\Facades\Schema::hasColumn($fee->getTable(), 'status')) {
            $fee->forceFill(['status' => 'approved'])->save();
        }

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

        if (\Illuminate\Support\Facades\Schema::hasColumn($fee->getTable(), 'status')) {
            $fee->forceFill(['status' => 'rejected'])->save();
        }

        return redirect()->route('admin.courses.fees.index', $course)
            ->with('success', 'Fee rejected.');
    }
}
