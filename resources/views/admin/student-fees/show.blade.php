<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Student Fee Details - Admin Dashboard</title>
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body { font-family: sans-serif; background: #f5f5f5; }
        .header { background: white; padding: 20px; margin-bottom: 20px; }
        .container { max-width: 1200px; margin: 0 auto; padding: 20px; }
        .card { background: white; padding: 30px; border-radius: 4px; margin-bottom: 20px; }
        table { width: 100%; border-collapse: collapse; }
        th, td { padding: 12px; text-align: left; border-bottom: 1px solid #ddd; }
        th { background: #f8f9fa; }
        .btn { padding: 8px 16px; background: #4a90e2; color: white; text-decoration: none; border-radius: 4px; display: inline-block; margin-right: 8px; }
        .btn-secondary { background: #6c757d; }
        .btn-secondary:hover { background: #5a6268; }
        .info-row { margin-bottom: 15px; }
        .info-label { font-weight: bold; display: inline-block; width: 150px; }
        .alert { padding: 12px; margin-bottom: 20px; background: #d4edda; color: #155724; border-radius: 4px; }
    </style>
</head>
<body>
    <div class="header">
        <h1>Student Fee Details</h1>
        <a href="{{ route('admin.student-fees.index') }}" class="btn btn-secondary">Back to List</a>
        @if(isset($studentFee) && $studentFee && $studentFee->id)
            <a href="{{ route('admin.student-fees.installments.index', ['studentFee' => $studentFee->id]) }}" class="btn">Manage Installments</a>
        @else
            <span class="text-danger">Student fee record missing — cannot manage installments</span>
        @endif
    </div>

    <div class="container">
        <div class="card">
            @if(session('success'))
                <div class="alert">{{ session('success') }}</div>
            @endif

            <h2>Student Fee Information</h2>
            <div class="info-row">
                <span class="info-label">Student:</span>
                <span>{{ $studentFee->enrollment?->user?->name ?? '-' }}</span>
            </div>
            <div class="info-row">
                <span class="info-label">Course:</span>
                <span>{{ $studentFee->enrollment?->course?->title ?? '-' }}</span>
            </div>
            <div class="info-row">
                <span class="info-label">Total Fee:</span>
                <span>₹{{ number_format($studentFee->total_fee, 2) }}</span>
            </div>
            <div class="info-row">
                <span class="info-label">Paid Amount:</span>
                <span>₹{{ number_format($studentFee->installments->where('status', 'paid')->sum(function($installment) { return $installment->paid_amount ?? 0; }), 2) }}</span>
            </div>
            <div class="info-row">
                <span class="info-label">Status:</span>
                <span>{{ ucfirst($studentFee->status) }}</span>
            </div>
        </div>

        <div class="card">
            <h2>Installments</h2>
            <table>
                <thead>
                    <tr>
                        <th>Installment No</th>
                        <th>Amount</th>
                        <th>Due Date</th>
                        <th>Paid Amount</th>
                        <th>Status</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($studentFee->installments as $installment)
                        <tr>
                            <td>{{ $installment->installment_no }}</td>
                            <td>₹{{ number_format($installment->amount, 2) }}</td>
                            <td>{{ $installment->due_date ? $installment->due_date->format('M d, Y') : '-' }}</td>
                            <td>₹{{ number_format($installment->paid_amount ?? 0, 2) }}</td>
                            <td>{{ ucfirst($installment->status ?? 'pending') }}</td>
                            <td>
                                @if($installment->status === 'pending')
                                    <form method="POST" action="{{ route('admin.installments.mark_paid', $installment) }}" style="display: inline;">
                                        @csrf
                                        <input type="number" name="paid_amount" step="0.01" min="1" max="{{ $installment->amount }}" required style="width: 100px; margin-right: 5px;" placeholder="Amount">
                                        <button type="submit" class="btn" style="padding: 4px 8px; font-size: 12px;">Mark Paid</button>
                                    </form>
                                @else
                                    <span>Paid</span>
                                    <form method="POST" action="{{ route('admin.installments.mark_unpaid', $installment) }}" style="display: inline; margin-left: 5px;">
                                        @csrf
                                        <button type="submit" class="btn" style="padding: 4px 8px; font-size: 12px;">Mark Unpaid</button>
                                    </form>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6">No installments found.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</body>
</html>
