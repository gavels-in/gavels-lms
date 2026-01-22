<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Course;
use App\Models\Fee;
use App\Models\Installment;
use App\Models\LateFee;
use Illuminate\Http\Request;

class FeeController extends Controller
{
    public function index(Course $course)
    {
        $fee = $course->fee;
        $installments = $fee ? $fee->installments()->with('lateFee')->get() : collect();
        return view('admin.fees.index', compact('course', 'fee', 'installments'));
    }

    public function store(Request $request, Course $course)
    {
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
        $fee = $course->fee;
        if (!$fee) {
            return back()->with('error', 'Please set total fee first.');
        }

        $validated = $request->validate([
            'installment_no' => ['required', 'integer', 'min:1'],
            'amount' => ['required', 'numeric', 'min:0'],
            'due_date' => ['required', 'date'],
        ]);

        Installment::updateOrCreate(
            [
                'fee_id' => $fee->id,
                'installment_no' => $validated['installment_no'],
            ],
            [
                'amount' => $validated['amount'],
                'due_date' => $validated['due_date'],
            ]
        );

        return back()->with('success', 'Installment added successfully.');
    }

    public function markPaid(Installment $installment)
    {
        $installment->update(['status' => 'paid']);
        return back()->with('success', 'Installment marked as paid.');
    }

    public function deleteInstallment(Installment $installment)
    {
        $installment->delete();
        return back()->with('success', 'Installment deleted.');
    }

    public function storeLateFee(Request $request, Installment $installment)
    {
        $isLastInstallment = $installment->installment_no === $installment->fee->installments->max('installment_no');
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
        $lateFee->delete();
        return back()->with('success', 'Late fee deleted.');
    }
}
