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
        @include('admin.partials.back-button', ['back' => route('admin.students.fees.index', $studentFee->enrollment->user)])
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

    {{-- Installments Table (Action area) --}}
    <div class="card">
        <div class="card-header"><strong>Installments</strong></div>
        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="table table-hover mb-0">
                    <thead class="table-light">
                    <tr>
                        <th>Installment No</th>
                        <th>Due Date</th>
                        <th>Paid Date</th>
                        <th>Paid Amount</th>
                        <th>Status</th>
                        <th>Payable Amount</th>
                        <th>Action</th>
                    </tr>
                    </thead>

                    <tbody>
                    @foreach($installments as $inst)
                        <tr>
                            <td>{{ $inst->installment_no }}</td>
                            <td>{{ optional($inst->due_date)->format('d M Y') }}</td>
                            <td>{{ $inst->paid_at ? $inst->paid_at->format('d M Y') : '—' }}</td>
                            <td>{{ $inst->status === 'paid' ? '₹' . number_format($inst->paid_amount ?? 0, 2) : '—' }}</td>
                            <td>
                                @if($inst->status === 'paid')
                                    <span class="badge bg-success">Paid</span>
                                @else
                                    <span class="badge bg-warning text-dark">Pending</span>
                                @endif
                            </td>
                            <td>
                                @if($inst->status === 'paid')
                                    ₹{{ number_format($inst->paid_amount ?? 0, 2) }}
                                @else
                                    ₹{{ number_format($inst->expected_payable ?? $inst->amount, 2) }}
                                @endif
                            </td>

                            {{-- Actions --}}
                            <td>
                                @if($inst->status === 'pending')
                                    <form method="POST"
                                          action="{{ route('admin.student-installments.mark-paid', $inst) }}"
                                          class="d-inline"
                                          onsubmit="return confirm('Mark as paid: ₹{{ number_format($inst->expected_payable ?? $inst->amount, 2) }} (includes late fee if applicable)?');">
                                        @csrf
                                        <input type="hidden" name="paid_amount" value="{{ $inst->expected_payable ?? $inst->amount }}">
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
    


    {{-- Late Fee Breakdown (Plan A ) --}}
    @if(strtoupper(trim((string) ($studentFee->enrollment?->course?->late_fee_plan))) === 'A') 
    <div class="mt-5 pt-4" style="border-top: 2px solid #dee2e6;">
    <div class="card mt-4 border" style="background-color: #f8f9fa; border-color: #dee2e6;">
        <div class="card-header d-flex align-items-center justify-content-between py-2 px-3" style="background-color: #e9ecef; border-bottom: 1px solid #dee2e6;">
            <span class="text-muted small">
                <svg xmlns="http://www.w3.org/2000/svg" width="14" height="14" fill="currentColor" class="bi bi-info-circle me-1" viewBox="0 0 16 16">
                    <path d="M8 15A7 7 0 1 1 8 1a7 7 0 0 1 0 14zm0 1A8 8 0 1 0 8 0a8 8 0 0 0 0 16z"/>
                    <path d="m8.93 6.588-2.29.287-.082.38.45.083c.294.07.352.176.288.469l-.738 3.468c-.194.897.105 1.319.808 1.319.545 0 1.178-.252 1.465-.598l.088-.416c-.2.176-.492.246-.686.246-.275 0-.375-.193-.304-.533L8.93 6.588zM9 4.5a1 1 0 1 1-2 0 1 1 0 0 1 2 0z"/>
                </svg>
                Late Fee Breakdown (Plan A)
            </span>
            <span class="badge bg-secondary">Read-only</span>
        </div>
        <div class="card-body py-3 px-3">
            <h6 class="mt-3">Late Fee Preview</h6>
            
            @if(is_array($lateFeeBreakdown ?? null) && !empty($lateFeeBreakdown['rows'] ?? []))
                @include('admin.partials.late_fee_breakdown', ['lateFeeColumnLabel' => 'Late Fee Amount'])
                <p class="mb-2 fw-semibold small">
                    Total Late Fee: ₹{{ number_format((float) ($lateFeeBreakdown['total_late_fee'] ?? collect($lateFeeBreakdown['rows'] ?? [])->sum('late_fee')), 2) }}
                </p>
            @else
                <div class="table-responsive">
                    <table class="table table-sm table-bordered mb-3" style="background: #fff;">
                        <thead class="table-light">
                            <tr>
                                <th>Installment No</th>
                                <th>Due Date</th>
                                <th>Days Late</th>
                                <th>Slab Label</th>
                                <th>Late Fee Amount</th>
                            </tr>
                        </thead>
                        <tbody>
                            @php $planATotalLateFee = 0; @endphp
                            @foreach($installments as $inst)
                            <tr>
                                @php
                                    $displayDaysLate = (int) ($inst->days_late ?? 0);
                                    if ((($inst->status ?? null) === 'paid') && $displayDaysLate <= 0 && !empty($inst->due_date) && !empty($inst->paid_at)) {
                                        $displayDaysLate = max(0, (int) $inst->due_date->copy()->startOfDay()->diffInDays($inst->paid_at->copy()->startOfDay(), false));
                                    }

                                    $rowLateFee = max(0, (float) ((($inst->status ?? null) === 'paid') ? (($inst->paid_amount ?? 0) - $inst->amount) : (($inst->expected_payable ?? $inst->amount) - $inst->amount)));
                                    $planATotalLateFee += $rowLateFee;
                                @endphp
                                <td>{{ $inst->installment_no }}</td>
                                <td>{{ optional($inst->due_date)->format('d M Y') }}</td>
                                <td>{{ $displayDaysLate }}</td>
                                <td>{{ $inst->slab_label ?? (((int) $displayDaysLate >= 8) ? '8+ days' : (((int) $displayDaysLate >= 4) ? '4–7 days' : '1–3 days')) }}</td>
                                <td>₹{{ number_format($rowLateFee, 2) }}</td>
                            </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
                <p class="mb-2 fw-semibold small">
                    Total Late Fee: ₹{{ number_format((float) ($planATotalLateFee ?? 0), 2) }}
                </p>
            @endif
        </div>
    </div>
    </div>
    @endif

    {{-- Late Fee Breakdown (Plan B) – Explanation area --}}
    @if(($lateFeeBreakdown ?? null) && (($lateFeeBreakdown['total_late_fee'] ?? 0) > 0))
    <div class="mt-5 pt-4" style="border-top: 2px solid #dee2e6;">
    <div class="card mt-4 border" style="background-color: #f8f9fa; border-color: #dee2e6;">
        <div class="card-header d-flex align-items-center justify-content-between py-2 px-3" style="background-color: #e9ecef; border-bottom: 1px solid #dee2e6;">
            <span class="text-muted small">
                <svg xmlns="http://www.w3.org/2000/svg" width="14" height="14" fill="currentColor" class="bi bi-info-circle me-1" viewBox="0 0 16 16">
                    <path d="M8 15A7 7 0 1 1 8 1a7 7 0 0 1 0 14zm0 1A8 8 0 1 0 8 0a8 8 0 0 0 0 16z"/>
                    <path d="m8.93 6.588-2.29.287-.082.38.45.083c.294.07.352.176.288.469l-.738 3.468c-.194.897.105 1.319.808 1.319.545 0 1.178-.252 1.465-.598l.088-.416c-.2.176-.492.246-.686.246-.275 0-.375-.193-.304-.533L8.93 6.588zM9 4.5a1 1 0 1 1-2 0 1 1 0 0 1 2 0z"/>
                </svg>
                Late Fee Breakdown (Plan B)
            </span>
            <span class="badge bg-secondary">Read-only</span>
        </div>
        <div class="card-body py-3 px-3">
            @include('admin.partials.late_fee_breakdown')
            <p class="mb-2 fw-semibold small">
                Total Late Fee (Applied on Installment #{{ $lateFeeBreakdown['last_installment_no'] }}): ₹{{ number_format($lateFeeBreakdown['total_late_fee'], 2) }}
            </p>
            <p class="text-muted small mb-0" style="font-size: 0.8rem;">
                Late fee is charged only once, last pending installment.
            </p>
        </div>
    </div>
    </div>
    @endif

</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>