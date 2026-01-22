<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Fees - {{ $course->title }}</title>
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body { font-family: sans-serif; background: #f5f5f5; }
        .header { background: white; padding: 20px; margin-bottom: 20px; }
        .container { max-width: 1200px; margin: 0 auto; padding: 20px; }
        .card { background: white; padding: 20px; border-radius: 4px; margin-bottom: 20px; }
        table { width: 100%; border-collapse: collapse; }
        th, td { padding: 12px; text-align: left; border-bottom: 1px solid #ddd; }
        th { background: #f8f9fa; }
        .btn { padding: 8px 16px; background: #4a90e2; color: white; text-decoration: none; border: none; border-radius: 4px; cursor: pointer; display: inline-block; }
        .btn-danger { background: #dc3545; }
        .btn-success { background: #28a745; }
        .alert { padding: 12px; margin-bottom: 20px; background: #d4edda; color: #155724; border-radius: 4px; }
        .error { padding: 12px; margin-bottom: 20px; background: #f8d7da; color: #721c24; border-radius: 4px; }
        .form-group { margin-bottom: 15px; }
        label { display: block; margin-bottom: 5px; }
        input, select { width: 100%; padding: 8px; border: 1px solid #ddd; border-radius: 4px; }
        .status-pending { color: #dc3545; }
        .status-paid { color: #28a745; }
    </style>
</head>
<body>
    <div class="header">
        <h1>Fees - {{ $course->title }}</h1>
        <a href="{{ route('admin.courses.index') }}" class="btn">Back to Courses</a>
    </div>

    <div class="container">
        @if(session('success'))
            <div class="alert">{{ session('success') }}</div>
        @endif
        @if(session('error'))
            <div class="error">{{ session('error') }}</div>
        @endif

        <div class="card">
            <h2>Set Total Fee</h2>
            <form method="POST" action="{{ route('admin.courses.fees.store', $course) }}">
                @csrf
                <div class="form-group">
                    <label>Total Amount *</label>
                    <input type="number" name="total_amount" step="0.01" min="0" value="{{ $fee ? $fee->total_amount : '' }}" required>
                </div>
                <button type="submit" class="btn">{{ $fee ? 'Update' : 'Set' }} Fee</button>
            </form>
        </div>

        @if($fee)
            <div class="card">
                <h2>Installments</h2>
                <form method="POST" action="{{ route('admin.courses.fees.installments.store', $course) }}">
                    @csrf
                    <div class="form-group">
                        <label>Installment Number *</label>
                        <input type="number" name="installment_no" min="1" required>
                    </div>
                    <div class="form-group">
                        <label>Amount *</label>
                        <input type="number" name="amount" step="0.01" min="0" required>
                    </div>
                    <div class="form-group">
                        <label>Due Date *</label>
                        <input type="date" name="due_date" required>
                    </div>
                    <button type="submit" class="btn">Add Installment</button>
                </form>
            </div>

            <div class="card">
                <h2>Installment List</h2>
                <table>
                    <thead>
                        <tr>
                            <th>#</th>
                            <th>Amount</th>
                            <th>Due Date</th>
                            <th>Status</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($installments as $installment)
                            <tr>
                                <td>{{ $installment->installment_no }}</td>
                                <td>${{ number_format($installment->amount, 2) }}</td>
                                <td>{{ $installment->due_date->format('M d, Y') }}</td>
                                <td>
                                    <span class="status-{{ $installment->status }}">
                                        {{ ucfirst($installment->status) }}
                                    </span>
                                    @if($installment->lateFee)
                                        <br><small>Late Fee: ${{ number_format($installment->lateFee->late_amount, 2) }}</small>
                                    @endif
                                </td>
                                <td>
                                    @php
                                        $isLast = $installment->installment_no === $installments->max('installment_no');
                                    @endphp
                                    @if($isLast && !$installment->lateFee)
                                        <form method="POST" action="{{ route('admin.installments.late-fee.store', $installment) }}" style="display: inline-block; margin-right: 5px;">
                                            @csrf
                                            <input type="number" name="days_late" placeholder="Days" style="width: 60px; padding: 4px;" required>
                                            <input type="number" name="late_amount" step="0.01" placeholder="Amount" style="width: 80px; padding: 4px;" required>
                                            <button type="submit" class="btn">Set Late Fee</button>
                                        </form>
                                    @endif
                                    @if($installment->lateFee)
                                        <form method="POST" action="{{ route('admin.late-fees.destroy', $installment->lateFee) }}" style="display: inline;">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="btn-danger" onclick="return confirm('Delete late fee?')">Remove Late Fee</button>
                                        </form>
                                    @endif
                                    @if($installment->status === 'pending')
                                        <form method="POST" action="{{ route('admin.installments.mark-paid', $installment) }}" style="display: inline;">
                                            @csrf
                                            <button type="submit" class="btn btn-success">Mark Paid</button>
                                        </form>
                                    @endif
                                    <form method="POST" action="{{ route('admin.installments.destroy', $installment) }}" style="display: inline;">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="btn-danger" onclick="return confirm('Delete?')">Delete</button>
                                    </form>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="5">No installments defined.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        @endif
    </div>
</body>
</html>
