<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Computer Module - Products</title>
    <style>
        * { box-sizing: border-box; }
        body { margin: 0; font-family: sans-serif; background: #f5f7fb; color: #0f172a; }
        .header { background: #fff; border-bottom: 1px solid #e2e8f0; padding: 16px 20px; }
        .header-row { max-width: 1180px; margin: 0 auto; display:flex; align-items:center; justify-content:space-between; gap:10px; }
        .container { max-width: 1180px; margin: 0 auto; padding: 20px; }
        .card { background: #fff; border: 1px solid #e2e8f0; border-radius: 10px; padding: 16px; margin-bottom: 14px; }
        .grid { display:grid; grid-template-columns: repeat(3, minmax(0, 1fr)); gap: 10px; }
        label { display:block; font-size: 12px; color: #475569; margin-bottom: 4px; }
        input, select, textarea { width: 100%; border: 1px solid #cbd5e1; border-radius: 6px; padding: 8px; }
        .btn { border: 0; border-radius: 6px; padding: 9px 14px; background: #0f766e; color: #fff; cursor: pointer; }
        .btn-secondary { background: #334155; }
        .btn-danger { background: #b91c1c; color: #fff; }
        .btn-edit { background: #2563eb; color: #fff; text-decoration: none; display: inline-block; }
        .inline-edit { margin-top: 8px; padding: 10px; border: 1px solid #e2e8f0; border-radius: 8px; background: #f8fafc; }
        .inline-edit-grid { display:grid; grid-template-columns: repeat(2, minmax(0, 1fr)); gap: 8px; }
        table { width: 100%; border-collapse: collapse; }
        th, td { border-bottom: 1px solid #e2e8f0; text-align:left; padding: 10px 8px; font-size: 14px; vertical-align: top; }
        th { background: #f8fafc; }
        .alert { padding: 10px 12px; border-radius: 8px; margin-bottom: 12px; }
        .alert-success { background: #dcfce7; color: #166534; }
        .alert-error { background: #fee2e2; color: #991b1b; }
        @media (max-width: 900px) { .grid { grid-template-columns: 1fr; } }
    </style>
</head>
<body>
<div class="header">
    <div class="header-row">
        <h1 style="margin:0;">Computer Module - Products</h1>
        <a href="{{ route('admin.computer-module.requests.index') }}" class="btn btn-secondary" style="text-decoration:none;">Back</a>
    </div>
</div>
<div class="container">
    @if(session('success')) <div class="alert alert-success">{{ session('success') }}</div> @endif
    @if(session('error')) <div class="alert alert-error">{{ session('error') }}</div> @endif

    <div class="card">
        <h2 style="margin-top:0;">Create Product</h2>
        <form method="POST" action="{{ route('admin.computer-module.products.store') }}">
            @csrf
            <div class="grid">
                <div>
                    <label>Course</label>
                    <select name="course_id" required>
                        <option value="">Select Course</option>
                        @foreach($courses as $course)
                            <option value="{{ (int) $course->id }}">{{ $course->title }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label>Price</label>
                    <input type="number" step="0.01" min="0.01" name="price" required>
                </div>
                <div>
                    <label>Student Payable Price</label>
                    <input type="number" step="0.01" min="0.01" name="student_price" required>
                </div>
                <div>
                    <label>Deposit Amount</label>
                    <input type="number" step="0.01" min="0" name="deposit_amount" required>
                </div>
                <div>
                    <label>Installment Months</label>
                    <input type="number" min="1" name="installment_months" required>
                </div>
                <div>
                    <label>Eligibility Rule</label>
                    <input type="text" value="second_installment_paid" readonly>
                </div>
                <div>
                    <label>Active</label>
                    <select name="is_active">
                        <option value="1">Yes</option>
                        <option value="0">No</option>
                    </select>
                </div>
            </div>
            <div style="margin-top:10px;">
                <label>Terms</label>
                <textarea name="terms_text" rows="4" required></textarea>
            </div>
            <div style="margin-top:10px;"><button type="submit" class="btn">Save Product</button></div>
        </form>
    </div>

    <div class="card">
        <h2 style="margin-top:0;">Products</h2>
        <table>
            <thead>
                <tr>
                    <th>ID</th>
                    <th>Course</th>
                    <th>Product Price</th>
                    <th>Student Price</th>
                    <th>Deposit</th>
                    <th>Installment Months</th>
                    <th>Installment/Month</th>
                    <th>Status</th>
                    <th>Action</th>
                </tr>
            </thead>
            <tbody>
                @forelse($products as $product)
                    <tr>
                        <td>#{{ (int) $product->id }}</td>
                        <td>{{ $product->course?->title ?? '—' }}</td>
                        <td>₹{{ number_format((float) ($product->price ?? 0), 2) }}</td>
                        <td>₹{{ number_format((float) ($product->student_price ?? $product->price ?? 0), 2) }}</td>
                        <td>₹{{ number_format((float) ($product->deposit_amount ?? 0), 2) }}</td>
                        <td>{{ (int) ($product->installment_months ?? $product->total_installments ?? 0) }}</td>
                        <td>₹{{ number_format((float) ($product->installment_amount ?? 0), 2) }}</td>
                        <td>{{ (bool) ($product->is_active ?? false) ? 'Active' : 'Inactive' }}</td>
                        <td style="min-width: 130px;">
                            <form method="POST" action="{{ route('admin.computer-module.products.destroy', $product) }}" onsubmit="return confirm('Are you sure you want to delete this product?');" style="margin-bottom:8px;">
                                @csrf
                                @method('DELETE')
                                <button type="submit" class="btn btn-danger">Delete</button>
                            </form>
                            <details>
                                <summary class="btn btn-edit" style="cursor:pointer;">Edit</summary>
                                <form method="POST" action="{{ route('admin.computer-module.products.update', $product) }}" class="inline-edit">
                                    @csrf
                                    @method('PUT')
                                    <div class="inline-edit-grid">
                                        <div>
                                            <label>Price</label>
                                            <input type="number" step="0.01" min="0.01" name="price" value="{{ number_format((float) ($product->price ?? 0), 2, '.', '') }}" required>
                                        </div>
                                        <div>
                                            <label>Student Payable Price</label>
                                            <input type="number" step="0.01" min="0.01" name="student_price" value="{{ number_format((float) ($product->student_price ?? $product->price ?? 0), 2, '.', '') }}" required>
                                        </div>
                                        <div>
                                            <label>Deposit Amount</label>
                                            <input type="number" step="0.01" min="0" name="deposit_amount" value="{{ number_format((float) ($product->deposit_amount ?? 0), 2, '.', '') }}" required>
                                        </div>
                                        <div>
                                            <label>Installment Months</label>
                                            <input type="number" min="1" name="installment_months" value="{{ (int) ($product->installment_months ?? $product->total_installments ?? 1) }}" required>
                                        </div>
                                        <div>
                                            <label>Active</label>
                                            <select name="is_active" required>
                                                <option value="1" @selected((bool) ($product->is_active ?? false))>Yes</option>
                                                <option value="0" @selected(!(bool) ($product->is_active ?? false))>No</option>
                                            </select>
                                        </div>
                                    </div>
                                    <div style="margin-top:8px;">
                                        <label>Terms</label>
                                        <textarea name="terms_text" rows="3" required>{{ (string) ($product->terms_text ?? '') }}</textarea>
                                    </div>
                                    <div style="margin-top:8px;">
                                        <button type="submit" class="btn">Update</button>
                                    </div>
                                </form>
                            </details>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="9">No products found.</td></tr>
                @endforelse
            </tbody>
        </table>
        <div style="margin-top:10px;">{{ $products->links() }}</div>
    </div>
</div>
</body>
</html>
