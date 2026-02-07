<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Course;
use App\Models\Fee;
use App\Models\Installment;
use App\Models\Payment;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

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
        return view('admin.fees.index', compact('course', 'fee', 'installments'));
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
        if (\Illuminate\Support\Facades\Schema::hasColumn($fee->getTable(), 'status')) {
            $fee->forceFill(['status' => 'approved'])->save();
        }
        return redirect()->route('admin.courses.fees.index', $course)->with('success', 'Fee approved.');
    }

    public function reject(Course $course)
    {
        $fee = $course->fee;
        if (!$fee) {
            return redirect()->route('admin.courses.fees.index', $course)->with('error', 'No fee record to reject.');
        }
        $this->authorize('update', $fee);
        if (\Illuminate\Support\Facades\Schema::hasColumn($fee->getTable(), 'status')) {
            $fee->forceFill(['status' => 'rejected'])->save();
        }
        return redirect()->route('admin.courses.fees.index', $course)->with('success', 'Fee rejected.');
    }

    /**
     * Mark installment as paid with paid amount
     * Saves payment record and updates installment status
     */
    public function markPaid(Request $request, Installment $installment)
    {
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
            'user_id' => Auth::id(),
            'installment_id' => $installment->id,
            'amount' => $validated['paid_amount'],
        ]);

        $installment->update([
            'status' => 'paid',
            'paid_at' => now(),
            'paid_amount' => (float) $installment->amount,
        ]);

        return back()->with('success', 'Installment marked as paid.');
    }
}
