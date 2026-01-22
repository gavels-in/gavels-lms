<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Fees - Student Dashboard</title>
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
        .alert { padding: 12px; margin-bottom: 20px; background: #d4edda; color: #155724; border-radius: 4px; }
        .error { padding: 12px; margin-bottom: 20px; background: #f8d7da; color: #721c24; border-radius: 4px; }
        .status-pending { color: #dc3545; }
        .status-paid { color: #28a745; }
        .overdue { color: #dc3545; font-weight: bold; }
    </style>
</head>
<body>
    <div class="header">
        <h1>Fees</h1>
        <a href="{{ route('student.dashboard') }}" class="btn">Back to Dashboard</a>
    </div>

    <div class="container">
        @if(session('success'))
            <div class="alert">{{ session('success') }}</div>
        @endif
        @if(session('error'))
            <div class="error">{{ session('error') }}</div>
        @endif

        @forelse($feeData as $data)
            <div class="card">
                <h2>{{ $data['course']->title }}</h2>
                <p><strong>Total Fee:</strong> ${{ number_format($data['fee']->total_amount, 2) }}</p>
                @if($data['hasOverdue'])
                    <p class="overdue">⚠ You have overdue installments. Course access is blocked.</p>
                @endif

                <table style="margin-top: 20px;">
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
                        @foreach($data['installments'] as $installment)
                            <tr>
                                <td>{{ $installment->installment_no }}</td>
                                <td>
                                    ${{ number_format($installment->amount, 2) }}
                                    @if($data['nextPending'] && $data['nextPending']->id === $installment->id && $data['lateFee'])
                                        <br><small class="overdue">+ Late Fee: ${{ number_format($data['lateFee']->late_amount, 2) }}</small>
                                    @endif
                                </td>
                                <td>
                                    {{ $installment->due_date->format('M d, Y') }}
                                    @if($installment->isOverdue() && !in_array($installment->id, $data['paidInstallments']))
                                        <span class="overdue">(Overdue)</span>
                                    @endif
                                </td>
                                <td>
                                    @if(in_array($installment->id, $data['paidInstallments']))
                                        <span class="status-paid">Paid</span>
                                    @else
                                        <span class="status-pending">Pending</span>
                                    @endif
                                </td>
                                <td>
                                    @if($data['nextPending'] && $data['nextPending']->id === $installment->id && !in_array($installment->id, $data['paidInstallments']))
                                        <a href="{{ route('student.pay', $installment) }}" class="btn">Pay</a>
                                    @endif
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @empty
            <div class="card">
                <p>No fees found for your enrolled courses.</p>
            </div>
        @endforelse
    </div>
</body>
</html>
