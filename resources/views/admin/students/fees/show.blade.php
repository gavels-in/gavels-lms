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
        table { width: 100%; border-collapse: collapse; margin-top: 20px; }
        th, td { padding: 12px; text-align: left; border-bottom: 1px solid #ddd; }
        th { background: #f8f9fa; }
        .btn { padding: 8px 16px; background: #4a90e2; color: white; text-decoration: none; border-radius: 4px; border: none; cursor: pointer; display: inline-block; margin-right: 8px; }
        .btn-secondary { background: #6c757d; }
        .btn-danger { background: #dc3545; }
        .alert { padding: 12px; margin-bottom: 20px; border-radius: 4px; }
        .alert-success { background: #d4edda; color: #155724; }
        .info-row { margin-bottom: 10px; }
        .info-label { font-weight: bold; display: inline-block; width: 150px; }
    </style>
</head>
<body>
    <div class="header">
        <h1>Student Fee Details</h1>
        @include('admin.partials.back-button', ['back' => route('admin.students.fees.index', $student)])
        @if(isset($studentFee) && $studentFee && $studentFee->id)
            <a href="{{ route('admin.student-fees.installments.index', ['studentFee' => $studentFee->id]) }}" class="btn">Manage Installments</a>
        @else
            <span class="text-danger">Student fee record missing — cannot manage installments</span>
        @endif
    </div>

    <div class="container">
        <div class="card">
            @if(session('success'))
                <div class="alert alert-success">{{ session('success') }}</div>
            @endif

            @php
                $additionalFeeTotal = (float) ($studentFee->additionalFees->sum('amount') ?? 0);
                $finalPayable = (float) ($studentFee->total_fee ?? 0) + $additionalFeeTotal;
            @endphp

            <div class="info-row">
                <span class="info-label">Student:</span>
                <span>{{ $student->name }}</span>
            </div>
            <div class="info-row">
                <span class="info-label">Course:</span>
                <span>{{ $studentFee->enrollment?->course?->title ?? '-' }}</span>
            </div>
            <div class="info-row">
                <span class="info-label">Base Amount:</span>
                <span>₹{{ number_format((float) ($studentFee->total_fee ?? 0), 2) }}</span>
            </div>
            <div class="info-row">
                <span class="info-label">Additional Fees:</span>
                <span>₹{{ number_format($additionalFeeTotal, 2) }}</span>
            </div>
            <div class="info-row">
                <span class="info-label">Final Payable:</span>
                <span>₹{{ number_format($finalPayable, 2) }}</span>
            </div>
            <div class="info-row">
                <span class="info-label">Status:</span>
                <span>{{ ucfirst($studentFee->status ?? 'pending') }}</span>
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
                        <th>Status</th>
                        <th>Late Fee</th>
                        <th>Paid Amount</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($studentFee->installments as $installment)
                        <tr>
                            <td>{{ $installment->installment_no }}</td>
                            <td>₹{{ number_format($installment->amount, 2) }}</td>
                            <td>{{ $installment->due_date->format('M d, Y') }}</td>
                            <td>{{ ucfirst($installment->status) }}</td>
                            <td>{{ $installment->status === 'pending' ? 'Applies on payment' : '—' }}</td>
                            <td>₹{{ number_format($installment->paid_amount ?? 0, 2) }}</td>
                            <td>
                                @if($installment->status === 'pending')
                                    <span class="text-muted" style="font-size: 0.875rem;">Use Manage Installments to mark paid (late fee applied at payment).</span>
                                @else
                                    <form method="POST" action="{{ route('admin.student-installments.mark-unpaid', $installment) }}" style="display: inline;">
                                        @csrf
                                        <button type="submit" class="btn btn-danger" style="padding: 4px 8px; font-size: 12px;">Mark Unpaid</button>
                                    </form>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7">No installments found.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</body>
</html>
