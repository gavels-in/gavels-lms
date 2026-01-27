<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Installment;
use App\Models\Payment;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class InstallmentController extends Controller
{
    /**
     * Mark installment as paid with paid amount
     * Validates paid_amount, saves payment record, and updates installment status
     */
    public function markPaid(Request $request, Installment $installment)
    {
        // Validate paid_amount: required, numeric, min 1, max installment amount
        $validated = $request->validate([
            'paid_amount' => ['required', 'numeric', 'min:1', 'max:' . $installment->amount],
        ]);

        // Prevent marking already paid installments
        if ($installment->status === 'paid') {
            return back()->with('error', 'This installment is already marked as paid.');
        }

        // Update installment with paid amount and status
        $installment->update([
            'paid_amount' => $validated['paid_amount'],
            'paid_at' => now(),
            'status' => 'paid',
        ]);

        // Create payment record (using admin user ID)
        Payment::create([
            'user_id' => Auth::id(),
            'installment_id' => $installment->id,
            'amount' => $validated['paid_amount'],
        ]);

        return back()->with('success', 'Installment marked as paid.');
    }

    /**
     * Mark installment as unpaid
     * Resets paid_amount, paid_at, and status to pending
     */
    public function markUnpaid(Installment $installment)
    {
        // Prevent marking unpaid if already pending
        if ($installment->status === 'pending') {
            return back()->with('error', 'This installment is already pending.');
        }

        // Reset installment to unpaid
        $installment->update([
            'paid_amount' => null,
            'paid_at' => null,
            'status' => 'pending',
        ]);

        return back()->with('success', 'Installment marked as unpaid.');
    }
}
