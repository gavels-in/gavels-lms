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

    {{-- Header --}}
    <div class="d-flex justify-content-between align-items-center mb-4">
        <h3 class="mb-0">Manage Installments</h3>
        <a href="{{ url()->previous() }}" class="btn btn-outline-secondary btn-sm">Back</a>
    </div>

    {{-- Alerts --}}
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

    {{-- Late Fee Mode (Admin Only) --}}
    <div class="card mb-4 border-info">
        <div class="card-header bg-light">
            <strong>Late Fee Collection Mode (Admin Only)</strong>
        </div>
        <div class="card-body">
            <form id="late-fee-mode-form" method="POST" action="{{ route('admin.settings.late-fee-mode') }}"
                  class="d-flex flex-wrap gap-3 align-items-center">
                @csrf

                <div class="form-check">
                    <input class="form-check-input" type="radio" name="late_fee_mode"
                           value="per_installment"
                           {{ $lateFeeMode === 'per_installment' ? 'checked' : '' }}>
                    <label class="form-check-label {{ $lateFeeMode === 'per_installment' ? 'fw-bold text-primary' : '' }}">
                        Mode A: Apply late fee on each installment
                    </label>
                </div>

                <div class="form-check">
                    <input class="form-check-input" type="radio" name="late_fee_mode"
                           value="last_installment"
                           {{ $lateFeeMode === 'last_installment' ? 'checked' : '' }}>
                    <label class="form-check-label {{ $lateFeeMode === 'last_installment' ? 'fw-bold text-primary' : '' }}">
                        Mode B: Collect total late fee in last installment only
                    </label>
                </div>

                <button class="btn btn-primary btn-sm">Save</button>
            </form>
        </div>
    </div>

    {{-- Student / Course Info --}}
    <div class="card mb-4">
        <div class="card-body">
            <strong>Student:</strong> {{ $studentFee->enrollment?->user?->name ?? '-' }} |
            <strong>Course:</strong> {{ $studentFee->enrollment?->course?->title ?? '-' }} |
            <strong>Total Fee:</strong> ₹{{ number_format($studentFee->total_fee, 2) }} |
            <strong>Allocated Fee:</strong> ₹{{ number_format($allocatedFee ?? 0, 2) }}
            @php
                $totalFeeVal = round((float) $studentFee->total_fee, 2);
                $allocatedVal = round((float) ($allocatedFee ?? 0), 2);
            @endphp
            @if($allocatedVal < $totalFeeVal)
                <span class="text-warning">Remaining: ₹{{ number_format($totalFeeVal - $allocatedVal, 2) }}</span>
            @elseif($allocatedVal === $totalFeeVal)
                <span class="text-success">(Fully Allocated)</span>
            @else
                <span class="text-danger fw-bold">(Over Allocated)</span>
            @endif
        </div>
    </div>

    {{-- Add Installment --}}
    <div class="card mb-4">
        <div class="card-header">Add Installment</div>
        <div class="card-body">
            <form method="POST"
                  action="{{ route('admin.student-fees.installments.store', $studentFee) }}"
                  class="row g-3">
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

    {{-- Installments Table --}}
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
                        <th>Late Fee (Info)</th>
                        <th>Paid Amount</th>
                        <th>Paid Date</th>
                        <th>Action</th>
                    </tr>
                    </thead>

                    <tbody>
                    @foreach($installments as $inst)
                        @php
                            $infoLateFee = \App\Services\LateFeeService::computeLateFeeForInstallment($inst);
                        @endphp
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

                            {{-- Late Fee (info only: each row shows its own late fee; no total, no last-unpaid logic) --}}
                            <td>
                                @if($infoLateFee > 0)
                                    ₹{{ number_format($infoLateFee, 2) }}
                                    @if($lateFeeMode === 'last_installment')
                                        <span class="text-muted"><small>(will be added at final installment)</small></span>
                                    @endif
                                @else
                                    —
                                @endif
                            </td>

                            {{-- Paid Amount --}}
                            <td>
                                @if($inst->status === 'paid')
                                    ₹{{ number_format($inst->paid_amount,2) }}
                                @else
                                    —
                                @endif
                            </td>

                            <td>{{ $inst->paid_at ? $inst->paid_at->format('d M Y') : '—' }}</td>

                            {{-- Actions --}}
                            <td>
                                @if($inst->status === 'pending')
                                    <form method="POST"
                                          action="{{ route('admin.student-installments.mark-paid', $inst) }}"
                                          class="d-inline">
                                        @csrf
                                        <button class="btn btn-sm btn-success">Mark Paid</button>
                                    </form>

                                    <a href="{{ route('admin.student-installments.edit', $inst) }}"
                                       class="btn btn-sm btn-outline-primary">Edit</a>

                                    <form method="POST"
                                          action="{{ route('admin.installments.destroy', $inst) }}"
                                          class="d-inline"
                                          onsubmit="return confirm('Delete installment?')">
                                        @csrf
                                        @method('DELETE')
                                        <button class="btn btn-sm btn-outline-danger">Delete</button>
                                    </form>
                                @else
                                    <form method="POST"
                                          action="{{ route('admin.student-installments.mark-unpaid', $inst) }}"
                                          class="d-inline"
                                          onsubmit="return confirm('Mark unpaid?')">
                                        @csrf
                                        <button class="btn btn-sm btn-outline-warning">Mark Unpaid</button>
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