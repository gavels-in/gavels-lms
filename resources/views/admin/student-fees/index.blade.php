<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Student Fees - Admin Dashboard</title>
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body { font-family: sans-serif; background: #f5f5f5; }
        .header { background: white; padding: 20px; margin-bottom: 20px; }
        .container { max-width: 1200px; margin: 0 auto; padding: 20px; }
        .card { background: white; padding: 20px; border-radius: 4px; }
        table { width: 100%; border-collapse: collapse; }
        th, td { padding: 12px; text-align: left; border-bottom: 1px solid #ddd; }
        th { background: #f8f9fa; }
        .btn { padding: 8px 16px; background: #4a90e2; color: white; text-decoration: none; border-radius: 4px; display: inline-block; margin-right: 8px; }
        .alert { padding: 12px; margin-bottom: 20px; background: #d4edda; color: #155724; border-radius: 4px; }
        .alert-error { background: #f8d7da; color: #721c24; }
    </style>
</head>
<body>
    <div class="header">
        <h1>Student Fees Management</h1>
        <a href="{{ route('admin.dashboard') }}" class="btn">Back to Dashboard</a>
        <a href="{{ route('admin.student-fees.create') }}" class="btn">Create Student Fee</a>
    </div>

    <div class="container">
        <div class="card">
            @if(session('success'))
                <div class="alert">{{ session('success') }}</div>
            @endif
            @if(session('error'))
                <div class="alert alert-error">{{ session('error') }}</div>
            @endif

            <table>
                <thead>
                    <tr>
                        <th>Student Name</th>
                        <th>Course Name</th>
                        <th>Total Fee</th>
                        <th>Paid Amount</th>
                        <th>Status</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($studentFees as $studentFee)
                        @php
                            $paidAmount = $studentFee->installments->where('status', 'paid')->sum(function($installment) {
                                return $installment->paid_amount ?? 0;
                            });
                        @endphp
                        <tr>
                            <td>{{ $studentFee->enrollment?->user?->name ?? '-' }}</td>
                            <td>{{ $studentFee->enrollment?->course?->title ?? '-' }}</td>
                            <td>{{ number_format($studentFee->total_fee, 2) }}</td>
                            <td>{{ number_format($paidAmount, 2) }}</td>
                            <td>{{ ucfirst($studentFee->status) }}</td>
                            <td>
                                <a href="{{ route('admin.student-fees.show', $studentFee) }}" class="btn">View Installments</a>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6">No student fees found.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</body>
</html>
