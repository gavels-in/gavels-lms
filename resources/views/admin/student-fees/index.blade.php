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
        .badge { display: inline-block; padding: 4px 10px; border-radius: 999px; font-size: 12px; font-weight: 700; letter-spacing: 0.2px; }
        .badge-success { background: #dcfce7; color: #166534; }
        .badge-warning { background: #fef9c3; color: #854d0e; }
        .badge-danger { background: #fee2e2; color: #991b1b; }
        .badge-muted { background: #e2e8f0; color: #334155; }
        .alert { padding: 12px; margin-bottom: 20px; background: #d4edda; color: #155724; border-radius: 4px; }
        .alert-error { background: #f8d7da; color: #721c24; }
    </style>
</head>
<body>
    <div class="header">
        <h1>Student Fees Management</h1>
        @include('admin.partials.back-button')
        <form method="POST" action="{{ route('admin.student-fees.recompute-statuses') }}" style="display:inline; margin-left: 8px;">
            @csrf
            <button type="submit" class="btn" onclick="return confirm('Recompute ALL fee statuses based on paid vs total fee?')">Recompute Statuses</button>
        </form>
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
                            $additionalFee = (float) ($studentFee->additionalFees->sum('amount') ?? 0);
                            $totalFee = (float) ($studentFee->total_fee ?? 0) + $additionalFee;
                            $installmentCount = (int) ($studentFee->installments?->count() ?? 0);
                            $derivedStatus = '';
                            if ($installmentCount <= 0 && $paidAmount <= 0.00001) {
                                $derivedStatus = 'pending';
                            } elseif ($totalFee <= 0.00001 && $paidAmount <= 0.00001) {
                                $derivedStatus = 'pending';
                            } elseif ($totalFee > 0.00001 && $paidAmount >= $totalFee - 0.01) {
                                $derivedStatus = 'completed';
                            } elseif ($paidAmount > 0.00001) {
                                $derivedStatus = 'active';
                            } else {
                                $derivedStatus = 'pending';
                            }
                        @endphp
                        <tr>
                            <td>{{ $studentFee->enrollment?->user?->name ?? '-' }}</td>
                            <td>{{ $studentFee->enrollment?->course?->title ?? '-' }}</td>
                            <td>{{ number_format($totalFee, 2) }}</td>
                            <td>{{ number_format($paidAmount, 2) }}</td>
                            @php
                                $status = $derivedStatus;
                                $badgeClass = match ($status) {
                                    'paid', 'completed' => 'badge-success',
                                    'active', 'approved' => 'badge-success',
                                    'pending' => 'badge-warning',
                                    'blocked', 'cancelled', 'canceled', 'failed' => 'badge-danger',
                                    default => 'badge-muted',
                                };
                            @endphp
                            <td><span class="badge {{ $badgeClass }}">{{ ucfirst($status !== '' ? $status : '-') }}</span></td>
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
