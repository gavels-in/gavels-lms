<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Installment;
use App\Models\Payment;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class InstallmentController extends Controller
{
    /**
     * Mark installment as PAID
     *
     * RULES:
     * - Late fee is NOT stored in DB
     * - paid_amount must be EXACT amount admin receives (base + late fee if any)
     * - installment amount NEVER changes
     * - No days/subtractions on mark paid
     */
    public function markPaid(Request $request, Installment $installment)
    {
        // ❌ Already paid protection
        if ($installment->status === 'paid') {
            return back()->with('error', 'This installment is already marked as paid.');
        }

        /**
         * paid_amount:
         * - Comes from UI
         * - May include late fee (runtime calculated)
         * - We trust UI because admin controls it
         */
        $validated = $request->validate([
            'paid_amount' => ['required', 'numeric', 'min:1'],
        ]);

        DB::transaction(function () use ($installment, $validated) {

            // 1️⃣ Update installment (ONLY payment facts)
            $installment->update([
                'paid_amount' => (float) $validated['paid_amount'], // ✅ FIXED
                'paid_at'     => now(),
                'status'      => 'paid',
            ]);

            // 2️⃣ Create payment record (ledger entry)
            Payment::create([
                'user_id'        => Auth::id(),
                'installment_id'=> $installment->id,
                'amount'         => (float) $validated['paid_amount'],
            ]);

            /**
             * ❌ DO NOT:
             * - modify days_late
             * - modify total_days_late
             * - modify slab
             * - modify plan
             * - modify course fee
             *
             * Late fee is runtime only.
             */
        });

        return back()->with('success', 'Installment marked as paid successfully.');
    }

    /**
     * Mark installment as UNPAID
     *
     * RULES:
     * - DO NOT recalculate days here
     * - DO NOT touch late fee logic
     * - Just rollback payment state
     */
    public function markUnpaid(Installment $installment)
    {
        // ❌ Already pending protection
        if ($installment->status === 'pending') {
            return back()->with('error', 'This installment is already unpaid.');
        }

        DB::transaction(function () use ($installment) {

            // 1️⃣ Delete related payments (safe rollback)
            Payment::where('installment_id', $installment->id)->delete();

            // 2️⃣ Reset installment payment fields
            $installment->update([
                'paid_amount' => null,
                'paid_at'     => null,
                'status'      => 'pending',
            ]);

            /**
             * ❌ DO NOT:
             * - touch days_late
             * - touch total_days_late
             * - touch plan/slab
             *
             * Those will be recalculated at runtime
             * based on due_date vs today.
             */
        });

        return back()->with('success', 'Installment marked as unpaid successfully.');
    }
}