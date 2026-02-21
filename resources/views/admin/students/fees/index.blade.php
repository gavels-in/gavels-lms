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
        .card { background: white; padding: 30px; border-radius: 4px; margin-bottom: 20px; }
        table { width: 100%; border-collapse: collapse; margin-top: 20px; }
        th, td { padding: 12px; text-align: left; border-bottom: 1px solid #ddd; }
        th { background: #f8f9fa; }
        .btn { padding: 8px 16px; background: #4a90e2; color: white; text-decoration: none; border-radius: 4px; display: inline-block; margin-right: 8px; }
        .btn-secondary { background: #6c757d; }
        .alert { padding: 12px; margin-bottom: 20px; border-radius: 4px; }
        .alert-success { background: #d4edda; color: #155724; }
        .alert-error { background: #f8d7da; color: #721c24; }
        .course-section { margin-bottom: 30px; padding: 20px; background: #f8f9fa; border-radius: 4px; }
        .course-title { font-size: 18px; font-weight: bold; margin-bottom: 10px; }
        .installment-table { margin-top: 10px; }
    </style>
</head>
<body>
    <div class="header">
        <h1>Student Fees - {{ $student->name }}</h1>
        @include('admin.partials.back-button', ['back' => route('admin.students.index')])
    </div>

    <div class="container">
        @if(session('success'))
            <div class="alert alert-success">{{ session('success') }}</div>
        @endif
        @if(session('error'))
            <div class="alert alert-error">{{ session('error') }}</div>
        @endif

        @if($enrollments && $enrollments->count() > 0)
            @foreach($enrollments as $enrollment)
            <div class="card course-section">
                <div class="course-title">{{ $enrollment->course?->title ?? '—' }}</div>

                @if($enrollment->course?->fee)
                    @php
                        $courseFee = $enrollment->course?->fee;
                        $isApproved = isset($courseFee->status) && strtolower($courseFee->status) === 'approved';
                        $studentFee = $enrollment->studentFee;
                    @endphp

                    @if($isApproved)
                        <div style="margin-bottom: 10px;">
                            <strong>Total Course Fee:</strong> ₹{{ number_format($courseFee->total_fee, 2) }}
                        </div>

                        @if($studentFee)
                            @php
                                $additionalFee = (float) ($studentFee->additionalFees->sum('amount') ?? 0);
                                $finalPayable = (float) ($studentFee->total_fee ?? 0) + $additionalFee;
                            @endphp
                            <div style="margin-bottom: 10px;">
                                <strong>Base Fee:</strong> ₹{{ number_format((float) ($studentFee->total_fee ?? 0), 2) }}
                            </div>
                            <div style="margin-bottom: 10px;">
                                <strong>Additional Fees:</strong> ₹{{ number_format($additionalFee, 2) }}
                            </div>
                            <div style="margin-bottom: 10px;">
                                <strong>Final Payable:</strong> ₹{{ number_format($finalPayable, 2) }}
                            </div>
                            <div style="margin-bottom: 10px;">
                                @php
                                    $paidAmount = $studentFee->installments->where('status', 'paid')->sum(function($installment) {
                                        return $installment->paid_amount ?? 0;
                                    });
                                    $totalFee = $finalPayable;
                                    $installmentCount = (int) ($studentFee->installments?->count() ?? 0);
                                    $derivedStatus = strtolower((string) ($studentFee->status ?? ''));
                                    if ($installmentCount <= 0 && $paidAmount <= 0.00001) {
                                        $derivedStatus = 'pending';
                                    } elseif ($totalFee <= 0.00001 && $paidAmount <= 0.00001) {
                                        $derivedStatus = 'pending';
                                    } elseif ($totalFee > 0.00001 && $paidAmount >= $totalFee - 0.01) {
                                        $derivedStatus = 'completed';
                                    } elseif ($paidAmount > 0.00001) {
                                        $derivedStatus = 'active';
                                    } elseif ($derivedStatus === '') {
                                        $derivedStatus = 'pending';
                                    }
                                @endphp
                                <strong>Fee Status:</strong> {{ ucfirst($derivedStatus !== '' ? $derivedStatus : '-') }}
                            </div>

                            @if($studentFee->installments->count() > 0)
                                <table class="installment-table">
                                    <thead>
                                        <tr>
                                            <th>Installment No</th>
                                            <th>Amount</th>
                                            <th>Due Date</th>
                                            <th>Status</th>
                                            <th>Paid Amount</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        @foreach($studentFee->installments as $installment)
                                            <tr>
                                                <td>{{ $installment->installment_no }}</td>
                                                <td>₹{{ number_format($installment->amount, 2) }}</td>
                                                <td>{{ $installment->due_date->format('M d, Y') }}</td>
                                                <td>{{ ucfirst($installment->status) }}</td>
                                                <td>₹{{ number_format($installment->paid_amount ?? 0, 2) }}</td>
                                            </tr>
                                        @endforeach
                                    </tbody>
                                </table>
                                <div style="margin-top: 10px;">
                                    <a href="{{ route('admin.student-fees.installments.index', $studentFee) }}" class="btn">View Details</a>
                                    <a href="{{ route('admin.student-fees.installments.index', ['studentFee' => $studentFee->id]) }}" class="btn btn-sm btn-primary">Manage Installments</a>
                                </div>
                            @else
                                <p>No installments found.</p>
                                <div style="margin-top: 10px;">
                                    <a href="{{ route('admin.student-fees.installments.index', ['studentFee' => $studentFee->id]) }}" class="btn">Manage Installments</a>
                                </div>
                            @endif
                        @else
                            <p style="margin-bottom: 10px; color: #856404;">Fee not assigned yet. Assign fee to manage installments.</p>
                            <form method="POST" action="{{ route('admin.students.fees.assign', [$student, $enrollment->course]) }}" style="display: inline;">
                                @csrf
                                <button type="submit" class="btn">Assign Fee to Student</button>
                            </form>
                        @endif

                        @if(!$isApproved)
                            <p style="color: #721c24;">Course fee is not approved yet.</p>
                        @endif
                    @else
                        <p style="color: #721c24;">Course fee is not approved yet.</p>
                    @endif
                @else
                    <p>No fee set for this course.</p>
                @endif
            </div>
            @endforeach
        @else
            <div class="card">
                <p>Student is not enrolled in any courses.</p>
            </div>
        @endif
    </div>
</body>
</html>
