@extends('admin.layouts.app')

@section('title', 'Manage Installments')
@section('topbar_title', 'Manage Installments')
@section('topbar_subtitle', 'Student fee installment management')

@section('styles')
<style>
    .installment-shell { display: grid; gap: 1rem; }
    .page-head { display: flex; align-items: flex-start; justify-content: space-between; gap: 0.75rem; flex-wrap: wrap; }
    .muted { color: var(--lms-muted); font-size: 0.82rem; }
    .summary-grid { display: grid; grid-template-columns: repeat(4, minmax(0, 1fr)); gap: 0.75rem; }
    .summary-card { border: 1px solid var(--lms-gray-200); border-radius: 12px; padding: 0.75rem; background: #fff; display: grid; gap: 0.35rem; min-height: 92px; align-content: center; }
    .summary-label { font-size: 0.74rem; color: var(--lms-muted); text-transform: uppercase; letter-spacing: 0.04em; }
    .summary-value { font-size: 1.06rem; font-weight: 700; color: #0f172a; }
    .inline-meta { display: flex; flex-wrap: wrap; gap: 0.45rem 0.75rem; }
    .meta-pill { border: 1px solid var(--lms-gray-200); background: #f8fafc; color: #334155; border-radius: 999px; padding: 0.2rem 0.6rem; font-size: 0.78rem; }
    .panel { border: 1px solid var(--lms-gray-200); border-radius: 12px; background: #fff; box-shadow: 0 1px 2px rgba(15, 23, 42, 0.04); }
    .panel-head { padding: 0.8rem 0.95rem; border-bottom: 1px solid var(--lms-gray-200); display: flex; align-items: center; justify-content: space-between; gap: 0.5rem; flex-wrap: wrap; }
    .panel-title { font-size: 0.95rem; font-weight: 700; color: #0f172a; }
    .panel-body { padding: 0.95rem; }
    .table-wrap { overflow-x: auto; }
    .form-label { margin-bottom: 0.35rem; font-weight: 600; color: #334155; font-size: 0.82rem; }
    .installment-form .form-control { height: 44px; border-radius: 10px; }
    .installment-form .btn { min-width: 92px; border-radius: 10px; font-weight: 600; }
    .installment-table thead th { font-size: 0.72rem; letter-spacing: 0.04em; text-transform: uppercase; color: #64748b; white-space: nowrap; }
    .installment-table tbody td { vertical-align: middle; white-space: nowrap; font-size: 0.88rem; }
    .actions-stack { display: flex; flex-wrap: wrap; gap: 0.4rem; justify-content: flex-end; }
    .actions-stack form { margin: 0; }
    .actions-stack .btn { min-width: 98px; border-radius: 10px; font-size: 0.78rem; font-weight: 600; }
    .alert { margin-bottom: 0; }
    .info-strip { padding: 10px 12px; border: 1px dashed #cbd5e1; border-radius: 8px; background: #f8fafc; display: grid; gap: 0.35rem; line-height: 1.35; }
    @media (max-width: 900px) { .actions-stack { justify-content: flex-start; } }
    @media (max-width: 1024px) { .summary-grid { grid-template-columns: repeat(2, minmax(0, 1fr)); } }
    @media (max-width: 680px) { .summary-grid { grid-template-columns: 1fr; } }
</style>
@endsection

@section('content')
<div class="installment-shell">

    {{-- Header --}}

    <div class="page-head">
        <div>
            <h1 style="font-size:1.2rem; margin:0;">Manage Installments</h1>
            <p class="muted" style="margin:0.25rem 0 0;">Track due dates, mark payments, and maintain installment schedule.</p>
        </div>
        @include('admin.partials.back-button', ['back' => route('admin.student-fees.show', $studentFee)])
    </div>

    {{-- Alerts --}}
    @if(session('success'))
        <div class="alert alert-success">
            {{ session('success') }}
        </div>
    @endif
    @if(session('error'))
        <div class="alert alert-danger">
            {{ session('error') }}
        </div>
    @endif

    {{-- Student / Course Info --}}
    <section class="panel">
        <div class="panel-body" style="display:grid; gap:0.85rem;">
            @php
                $baseTotalFeeVal = round((float) ($studentFee->total_fee ?? 0), 2);
                $additionalTotalFeeVal = round((float) ($lateAdmissionFeeApplied ?? 0), 2);
                $finalTotalFeeVal = round($baseTotalFeeVal + $additionalTotalFeeVal, 2);
                $allocatedVal = round((float) ($allocatedFee ?? 0), 2);
                $finalRemainingVal = round(max(0, $finalTotalFeeVal - $allocatedVal), 2);
            @endphp
            <div class="inline-meta">
                <span class="meta-pill"><strong>Student:</strong> {{ $studentFee->enrollment?->user?->name ?? '-' }}</span>
                <span class="meta-pill"><strong>Course:</strong> {{ $studentFee->enrollment?->course?->title ?? '-' }}</span>
            </div>

            <div class="summary-grid">
                <article class="summary-card">
                    <span class="summary-label">Base Fee</span>
                    <span class="summary-value">₹{{ number_format($baseTotalFeeVal, 2) }}</span>
                </article>
                <article class="summary-card">
                    <span class="summary-label">Final Payable</span>
                    <span class="summary-value">₹{{ number_format($finalTotalFeeVal, 2) }}</span>
                </article>
                <article class="summary-card">
                    <span class="summary-label">Allocated Base Fee</span>
                    <span class="summary-value">₹{{ number_format($allocatedVal, 2) }}</span>
                </article>
                <article class="summary-card">
                    <span class="summary-label">Final Remaining</span>
                    <span class="summary-value">₹{{ number_format($finalRemainingVal, 2) }}</span>
                </article>
            </div>

            <div class="info-strip">
                <div><strong>Base First Installment:</strong> ₹{{ number_format((float) ($baseFirstInstallment ?? 0), 2) }}</div>
                <div><strong>Late Admission Fee:</strong> ₹{{ number_format((float) ($lateAdmissionFeeApplied ?? 0), 2) }}</div>
                <div><strong>Final First Installment Payable:</strong> ₹{{ number_format((float) ($finalFirstInstallment ?? 0), 2) }}</div>

                @if($allocatedVal < $baseTotalFeeVal)
                    <span class="text-warning">Base Remaining: ₹{{ number_format($baseTotalFeeVal - $allocatedVal, 2) }}</span>
                @elseif($allocatedVal === $baseTotalFeeVal)
                    <span class="text-success">(Base Fully Allocated)</span>
                @else
                    <span class="text-danger fw-bold">(Over Allocated)</span>
                @endif
            </div>
        </div>
    </section>

    {{-- Add Installment --}}
    <section class="panel">
        <div class="panel-head">
            <span class="panel-title">Add Installment</span>
        </div>
        <div class="panel-body">
            <form method="POST"
                  action="{{ route('admin.student-fees.installments.store', $studentFee) }}"
                  class="row g-3 installment-form align-items-end">
                @csrf
                <div class="col-md-3">
                    <label class="form-label">Amount (₹)</label>
                    <input type="number" step="0.01" name="amount" class="form-control" required>
                </div>
                <div class="col-md-3">
                    <label class="form-label">Due Date</label>
                    <input type="date" name="due_date" class="form-control" required>
                </div>
                <div class="col-md-2 d-flex align-items-end">
                    <button class="btn btn-primary">Add</button>
                </div>
            </form>
        </div>
    </section>

    {{-- Installments Table (Action area) --}}
    <section class="panel">
        <div class="panel-head">
            <span class="panel-title">Installments</span>
        </div>
        <div class="panel-body" style="padding:0;">
            <div class="table-wrap">
                <table class="table table-hover mb-0 installment-table">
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
                                    @php
                                        $dueDate = $inst->due_date ? $inst->due_date->copy()->startOfDay() : null;
                                        $today = now()->startOfDay();
                                        $isOverdue = $dueDate ? $dueDate->lt($today) : false;
                                        $isToday = $dueDate ? $dueDate->eq($today) : false;
                                    @endphp
                                    @if($isOverdue)
                                        <span class="badge bg-danger">Overdue</span>
                                    @elseif($isToday)
                                        <span class="badge bg-warning text-dark">Due Today</span>
                                    @else
                                        <span class="badge bg-secondary">Upcoming</span>
                                    @endif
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
                                <div class="actions-stack">
                                @if($inst->status === 'pending')
                                    <form method="POST"
                                          action="{{ route('admin.student-installments.mark-paid', $inst) }}"
                                          onsubmit="return confirm('Mark as paid: ₹{{ number_format($inst->expected_payable ?? $inst->amount, 2) }} (includes late fee if applicable)?');">
                                        @csrf
                                        <input type="hidden" name="paid_amount" value="{{ $inst->expected_payable ?? $inst->amount }}">
                                        <button class="btn btn-sm btn-success">Mark Paid</button>
                                    </form>

                                    <a href="{{ route('admin.student-installments.edit', $inst) }}"
                                       class="btn btn-sm btn-outline-primary">Edit</a>

                                    <form method="POST"
                                          action="{{ route('admin.installments.destroy', $inst) }}"
                                          onsubmit="return confirm('Delete installment?')">
                                        @csrf
                                        @method('DELETE')
                                        <button class="btn btn-sm btn-outline-danger">Delete</button>
                                    </form>
                                @else
                                    <form method="POST"
                                          action="{{ route('admin.student-installments.mark-unpaid', $inst) }}"
                                          onsubmit="return confirm('Mark unpaid?')">
                                        @csrf
                                        <button class="btn btn-sm btn-outline-warning">Mark Unpaid</button>
                                    </form>
                                @endif
                                </div>
                            </td>
                        </tr>
                    @endforeach
                    </tbody>

                </table>
            </div>
        </div>
    </section>
    


    {{-- Late Fee Breakdown (Plan A ) --}}
    @if(strtoupper(trim((string) ($studentFee->enrollment?->course?->late_fee_plan))) === 'A') 
    <div class="mt-5 pt-4" style="border-top: 2px solid #dee2e6;">
    <div class="panel mt-4 border" style="background-color: #f8f9fa; border-color: #dee2e6;">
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
        <div class="panel-body py-3 px-3">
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
    <div class="panel mt-4 border" style="background-color: #f8f9fa; border-color: #dee2e6;">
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
        <div class="panel-body py-3 px-3">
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
@endsection