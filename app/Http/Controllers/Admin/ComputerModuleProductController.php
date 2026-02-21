<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ComputerProduct;
use App\Models\Course;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class ComputerModuleProductController extends Controller
{
    public function index()
    {
        $adminId = (int) auth()->id();

        $courses = Course::query()
            ->where('created_by', $adminId)
            ->orderBy('title')
            ->get(['id', 'title']);

        $products = ComputerProduct::query()
            ->with('course:id,title')
            ->orderByDesc('id')
            ->paginate(20)
            ->withQueryString();

        return view('admin.computer-module.products.index', [
            'courses' => $courses,
            'products' => $products,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'course_id' => ['required', 'integer'],
            'price' => ['required', 'numeric', 'min:0.01'],
            'student_price' => ['required', 'numeric', 'min:0.01'],
            'deposit_amount' => ['required', 'numeric', 'min:0'],
            'installment_months' => ['required', 'integer', 'min:1'],
            'terms_text' => ['required', 'string', 'max:20000'],
            'is_active' => ['nullable', 'boolean'],
        ]);

        if ((float) $validated['deposit_amount'] > (float) $validated['student_price']) {
            return back()->withErrors([
                'deposit_amount' => 'Deposit amount cannot be greater than student payable price.',
            ])->withInput();
        }

        $course = Course::query()
            ->where('id', (int) $validated['course_id'])
            ->where('created_by', (int) auth()->id())
            ->firstOrFail();

        ComputerProduct::query()->create([
            'institute_id' => (int) (auth()->user()->institute_id ?? 0) ?: null,
            'admin_id' => (int) auth()->id(),
            'course_id' => (int) $course->id,
            'price' => round((float) $validated['price'], 2),
            'student_price' => round((float) $validated['student_price'], 2),
            'deposit_amount' => round((float) $validated['deposit_amount'], 2),
            'installment_months' => (int) $validated['installment_months'],
            'terms_text' => trim((string) $validated['terms_text']),
            'eligibility_rule' => 'second_installment_paid',
            'is_active' => (bool) ($validated['is_active'] ?? true),
            'created_at' => now(),
        ]);

        return back()->with('success', 'Computer product created successfully.');
    }

    public function update(Request $request, ComputerProduct $product): RedirectResponse
    {
        if ((int) ($product->admin_id ?? 0) !== (int) auth()->id()) {
            abort(403);
        }

        $validated = $request->validate([
            'price' => ['required', 'numeric', 'min:0.01'],
            'student_price' => ['required', 'numeric', 'min:0.01'],
            'deposit_amount' => ['required', 'numeric', 'min:0'],
            'installment_months' => ['required', 'integer', 'min:1'],
            'terms_text' => ['required', 'string', 'max:20000'],
            'is_active' => ['required', 'boolean'],
        ]);

        if ((float) $validated['deposit_amount'] > (float) $validated['student_price']) {
            return back()->withErrors([
                'deposit_amount' => 'Deposit amount cannot be greater than student payable price.',
            ]);
        }

        $product->update([
            'price' => round((float) $validated['price'], 2),
            'student_price' => round((float) $validated['student_price'], 2),
            'deposit_amount' => round((float) $validated['deposit_amount'], 2),
            'installment_months' => (int) $validated['installment_months'],
            'terms_text' => trim((string) $validated['terms_text']),
            'is_active' => (bool) $validated['is_active'],
        ]);

        return back()->with('success', 'Computer product updated successfully.');
    }

    public function destroy(ComputerProduct $product): RedirectResponse
    {
        if ((int) ($product->admin_id ?? 0) !== (int) auth()->id()) {
            abort(403);
        }

        $hasRequests = $product->requests()->exists();
        if ($hasRequests) {
            return back()->with('error', 'Cannot delete product because requests already exist for this product.');
        }

        $product->delete();

        return back()->with('success', 'Computer product deleted successfully.');
    }
}
