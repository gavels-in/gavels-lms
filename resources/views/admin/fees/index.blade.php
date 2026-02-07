<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Fees</title>
</head>
<body>
    <h1>Fees Management</h1>

    <p>
        @include('admin.partials.back-button', ['back' => route('admin.courses.index')])
        <a href="{{ route('admin.courses.late-fee-rules.index', ['course_id' => $course->id]) }}" style="margin-left: 10px;">Late Fee Rules</a>
    </p>

    <table border="1" cellpadding="8" cellspacing="0">
        <thead>
            <tr>
                <th>ID</th>
                <th>Course</th>
                <th>Amount</th>
                <th>Status</th>
                <th>Actions</th>
            </tr>
        </thead>
        <tbody>
            @if($fee)
                <tr>
                    <td>{{ $fee->id }}</td>
                    <td>{{ $course->title }}</td>
                    <td>{{ $fee->total_fee ?? '-' }}</td>
                    <td>{{ isset($fee->status) ? ucfirst($fee->status) : 'Pending' }}</td>
                    <td>
                        @if(!isset($fee->status) || strtolower($fee->status) === 'pending')
                            <form method="POST" action="{{ route('admin.courses.fees.approve', $course) }}" style="display: inline;">
                                @csrf
                                <button type="submit">Approve</button>
                            </form>
                        @elseif(isset($fee->status) && strtolower($fee->status) === 'approved')
                            <form method="POST" action="{{ route('admin.courses.fees.reject', $course) }}" style="display: inline;">
                                @csrf
                                <button type="submit">Reject</button>
                            </form>
                        @elseif(isset($fee->status) && strtolower($fee->status) === 'rejected')
                            <form method="POST" action="{{ route('admin.courses.fees.approve', $course) }}" style="display: inline;">
                                @csrf
                                <button type="submit">Approve</button>
                            </form>
                        @endif
                    </td>
                </tr>
            @else
                <tr>
                    <td colspan="5">No fee set for this course.</td>
                </tr>
                <tr>
                    <td colspan="5">
                        <form method="POST" action="{{ route('admin.courses.fees.store', $course) }}">
                            @csrf
                            <label>Total Fee: <input type="number" name="total_fee" step="0.01" min="0" required></label>
                            <button type="submit">Create Fee</button>
                        </form>
                    </td>
                </tr>
            @endif
        </tbody>
    </table>

    @if($fee && $installments->count() > 0)
        <h2>Installments</h2>
        <table border="1" cellpadding="8" cellspacing="0">
            <thead>
                <tr>
                    <th>Installment No</th>
                    <th>Amount</th>
                    <th>Due Date</th>
                    <th>Status</th>
                    <th>Payment Action</th>
                </tr>
            </thead>
            <tbody>
                @foreach($installments as $installment)
                    <tr>
                        <td>{{ $installment->installment_no }}</td>
                        <td>{{ number_format($installment->amount, 2) }}</td>
                        <td>{{ $installment->due_date ? $installment->due_date->format('M d, Y') : '-' }}</td>
                        <td>{{ ucfirst($installment->status ?? 'pending') }}</td>
                        <td>
                            @if($installment->status === 'pending')
                                <form method="POST" action="{{ route('admin.installments.mark_paid', $installment) }}" style="display: inline;">
                                    @csrf
                                    <input type="number" name="paid_amount" step="0.01" min="1" max="{{ $installment->amount }}" required style="width: 100px; margin-right: 5px;" placeholder="Amount">
                                    <button type="submit">Mark Paid</button>
                                </form>
                            @else
                                <span>Paid</span>
                                <form method="POST" action="{{ route('admin.installments.mark_unpaid', $installment) }}" style="display: inline; margin-left: 5px;">
                                    @csrf
                                    <button type="submit">Mark Unpaid</button>
                                </form>
                            @endif
                        </td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    @elseif($fee)
        <p>No installments found for this fee.</p>
    @endif
</body>
</html>
