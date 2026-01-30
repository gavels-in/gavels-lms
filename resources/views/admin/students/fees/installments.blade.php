<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manage Installments</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
</head>

<body class="bg-light">
<div class="container py-4">

    <div class="d-flex justify-content-between align-items-center mb-4">
        <h3 class="mb-0">Manage Installments</h3>
        <a href="{{ url()->previous() }}" class="btn btn-outline-secondary btn-sm">Back</a>
    </div>

    @if(session('success'))
        <div class="alert alert-success alert-dismissible fade show">
            {{ session('success') }}
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    @endif
    @if(session('error'))
        <div class="alert alert-danger alert-dismissible fade show">
            {{ session('error') }}
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    @endif

    {{-- Student + Course --}}
    <div class="card mb-4">
        <div class="card-body">
            <strong>Student:</strong> {{ $studentFee->enrollment?->user?->name ?? '-' }} |
            <strong>Course:</strong> {{ $studentFee->enrollment?->course?->title ?? '-' }} |
            <strong>Total Fee:</strong> ₹{{ number_format($studentFee->total_fee,2) }}
        </div>
    </div>

    @php
    $user = auth()->user();
    $isStudent = $user && $user->role === 'student';
@endphp

    {{-- ADD INSTALLMENT (ADMIN ONLY) --}}
    @if(!$isStudent)
    <div class="card mb-4">
        <div class="card-header">Add Installment</div>
        <div class="card-body">
            <form method="POST" action="{{ route('admin.student-fees.installments.store', $studentFee) }}" class="row g-3">
                @csrf
                <div class="col-md-3">
                    <label>Amount (₹)</label>
                    <input type="number" step="0.01" name="amount" class="form-control" required>
                </div>
                <div class="col-md-3">
                    <label>Due Date</label>
                    <input type="date" name="due_date" class="form-control" required>
                </div>
                <div class="col-md-2 d-flex align-items-end">
                    <button class="btn btn-primary">Add</button>
                </div>
            </form>
        </div>
    </div>
    @endif

    {{-- INSTALLMENTS TABLE --}}
    <div class="card">
        <div class="card-header"><strong>Installments</strong></div>
        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="table table-hover mb-0">
                    <thead class="table-light">
                        <tr>
                            <th>No</th>
                            <th>Amount</th>
                            <th>Due Date</th>
                            <th>Status</th>
                            <th>Days Late</th>
                            <th>Late Fee</th>
                            <th>Paid Amount</th>
                            <th>Paid Date</th>
                            <th>Action</th>
                        </tr>
                    </thead>
                    <tbody>
                    @foreach($installments as $inst)
                        <tr>
                            <td>{{ $inst->installment_no }}</td>
                            <td>₹{{ number_format($inst->amount,2) }}</td>
                            <td>{{ optional($inst->due_date)->format('d M Y') }}</td>
                            <td>
                                @if($inst->status === 'paid')
                                    <span class="badge bg-success">Paid</span>
                                @else
                                    <span class="badge bg-warning text-dark">Pending</span>
                                @endif
                            </td>
                            <td>{{ $inst->days_late }}</td>
                            <td>{{ $inst->applied_late_fee ? '₹'.number_format($inst->applied_late_fee,2) : '—' }}</td>
                            <td>{{ $inst->paid_amount ? '₹'.number_format($inst->paid_amount,2) : '—' }}</td>
                            <td>{{ $inst->paid_at ? $inst->paid_at->format('d M Y') : '—' }}</td>

                            <td>
                                @if($isStudent)
                                    —
                                @elseif($inst->status === 'pending')
                                    <form method="POST" action="{{ route('admin.student-installments.mark-paid', $inst) }}" class="d-inline">
                                        @csrf
                                        <button class="btn btn-sm btn-success">Mark Paid</button>
                                    </form>
                                    <a href="{{ route('admin.student-installments.edit', $inst) }}" class="btn btn-sm btn-outline-primary">Edit</a>
                                    <form method="POST" action="{{ route('admin.installments.destroy', $inst) }}" class="d-inline" onsubmit="return confirm('Delete installment?');">
                                        @csrf
                                        @method('DELETE')
                                        <button class="btn btn-sm btn-outline-danger">Delete</button>
                                    </form>
                                @else
                                    <form method="POST" action="{{ route('admin.student-installments.mark-unpaid', $inst) }}" class="d-inline" onsubmit="return confirm('Mark this installment as unpaid?');">
                                        @csrf
                                        <button type="submit" class="btn btn-sm btn-outline-warning">Mark Unpaid</button>
                                    </form>
                                @endif
                            </td>
                        </tr>
                    @endforeach
                    </tbody>
                </table>
            </div>
        </div>
    </div>

</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
