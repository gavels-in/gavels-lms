<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Setting;
use Illuminate\Http\Request;

class FeeSettingsController extends Controller
{
    /**
     * Show fee settings form (late fee mode). Admin only.
     */
    public function index()
    {
        $lateFeeMode = Setting::get('late_fee_mode', 'last_installment');

        return view('admin.fee-settings.index', [
            'lateFeeMode' => $lateFeeMode,
        ]);
    }

    /**
     * Save late fee mode. Validates and stores only allowed values.
     * Mode A = per_installment (late fee on each); Mode B = last_installment (total on last only).
     */
    public function update(Request $request)
    {
        $validated = $request->validate([
            'late_fee_mode' => ['required', 'string', 'in:per_installment,last_installment'],
        ]);

        Setting::set('late_fee_mode', $validated['late_fee_mode']);

        if ($request->wantsJson()) {
            return response()->json(['success' => true, 'message' => 'Fee settings saved.']);
        }

        return back()->with('success', 'Fee settings saved.');
    }

    /**
     * Save late fee mode only (used from Manage Installments page). Admin only.
     * Stores in settings table: setting_key = 'late_fee_mode', value = per_installment | last_installment.
     * Mode A = per_installment; Mode B = last_installment.
     */
    public function updateLateFeeMode(Request $request)
    {
        $validated = $request->validate([
            'late_fee_mode' => ['required', 'string', 'in:per_installment,last_installment'],
        ]);

        Setting::set('late_fee_mode', $validated['late_fee_mode']);

        if ($request->wantsJson()) {
            return response()->json(['success' => true, 'message' => 'Late fee mode saved.']);
        }

        return back()->with('success', 'Late fee mode saved.');
    }
}
