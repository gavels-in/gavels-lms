@extends('student.layouts.app')

@section('title', 'My Fees - Student Dashboard')

@section('styles')
        .page-intro { font-size: 0.875rem; color: var(--muted); margin-bottom: 1rem; }

        .alert { padding: 0.85rem 1rem; border-radius: 12px; margin-bottom: 1rem; font-size: 0.875rem; border: 1px solid transparent; box-shadow: var(--shadow); background: #fff; }
        .alert-success { border-color: #86efac; background: #ecfdf5; color: #065f46; }
        .alert-error { border-color: #fca5a5; background: #fef2f2; color: #991b1b; }

        .card { margin-bottom: 1.25rem; }
        .card .card-heading { display: flex; align-items: center; justify-content: space-between; flex-wrap: wrap; gap: 0.75rem; margin-bottom: 0.85rem; }
        .card .card-heading h2 { margin-bottom: 0; }
        .card-divider { height: 1px; background: #f1f5f9; margin: 0.75rem -1.25rem 1rem; }

        .card-summary { display: grid; grid-template-columns: repeat(auto-fit, minmax(180px, 1fr)); gap: 0.75rem; margin-bottom: 0.75rem; font-size: 0.875rem; color: var(--muted); }
        .summary-item { background: #f8fafc; border: 1px solid #e2e8f0; border-radius: 12px; padding: 0.75rem 0.85rem; display: flex; align-items: center; justify-content: space-between; gap: 0.75rem; }
        .summary-item strong { color: var(--primary); font-weight: 800; }

        .badge { display: inline-flex; align-items: center; padding: 0.22rem 0.55rem; border-radius: 999px; font-size: 0.75rem; font-weight: 700; border: 1px solid transparent; }
        .badge-pending { background: #fef3c7; color: #92400e; border-color: #f59e0b; }
        .badge-paid { background: #dcfce7; color: #065f46; border-color: #86efac; }
        .badge-active { background: #dbeafe; color: #1e40af; }

        .table-wrap { overflow-x: auto; margin-top: 0.75rem; border: 1px solid #e2e8f0; border-radius: 12px; }
        table { width: 100%; border-collapse: collapse; font-size: 0.85rem; background: #fff; }
        th { text-align: left; padding: 0.75rem 0.9rem; color: #64748b; font-weight: 700; border-bottom: 1px solid #e2e8f0; background: #f8fafc; white-space: nowrap; }
        td { padding: 0.85rem 0.9rem; border-bottom: 1px solid #f1f5f9; color: #334155; vertical-align: middle; }
        tr:last-child td { border-bottom: none; }
        tbody tr:hover td { background: #fafafa; }
@endsection

@section('sidebar_dynamic')
@endsection

@section('content')
        <p class="page-intro">Fees for each enrolled course.</p>

        @if(session('success'))
            <div class="alert alert-success">{{ session('success') }}</div>
        @endif
        @if(session('error'))
            <div class="alert alert-error">{{ session('error') }}</div>
        @endif

        @if($enrollments && $enrollments->count() > 0)
            @foreach($enrollments as $enrollment)
            @php $fee = $enrollment->studentFee; @endphp
            <section class="card" id="student-fee-{{ $fee?->id ?? $loop->index }}" aria-labelledby="course-heading-{{ $fee?->id ?? $loop->index }}">
                <div class="card-heading">
                    <h2 id="course-heading-{{ $fee?->id ?? $loop->index }}">{{ $enrollment->course?->title ?? '—' }}</h2>
                    @if((string) ($enrollment->status ?? '') === 'pending')
                        <form method="POST" action="{{ route('student.fees.unenrolled.remove', $enrollment) }}" onsubmit="return confirm('Are you sure you want to remove this fee card?');">
                            @csrf
                            @method('DELETE')
                            <button type="submit" class="btn btn-outline btn-sm">Remove</button>
                        </form>
                    @endif
                </div>
                @if($fee)
                @php
                    $paid = (float) $fee->installments->where('status', 'paid')->sum(function($i) {
                        return (float) ($i->paid_amount ?? $i->amount ?? 0);
                    });
                    $additional = (float) ($fee->additionalFees->sum('amount') ?? 0);
                    $total = (float) ($fee->total_fee ?? 0) + $additional;
                    $installmentCount = (int) ($fee->installments?->count() ?? 0);
                    $pending = max(0, $total - $paid);
                    if ($installmentCount <= 0 && $paid <= 0.00001) {
                        $statusLabel = 'pending';
                    } elseif ($total <= 0.00001 && $paid <= 0.00001) {
                        $statusLabel = 'pending';
                    } elseif ($total > 0.00001 && $paid >= $total - 0.01) {
                        $statusLabel = 'completed';
                    } elseif ($paid > 0.00001) {
                        $statusLabel = 'active';
                    } else {
                        $statusLabel = 'pending';
                    }
                @endphp
                <div class="card-summary">
                    <div class="summary-item"><span>Base course fee</span><strong>₹{{ number_format((float) ($fee->total_fee ?? 0), 2) }}</strong></div>
                    <div class="summary-item"><span>Paid</span><strong>₹{{ number_format($paid, 2) }}</strong></div>
                    <div class="summary-item"><span>Pending</span><strong>₹{{ number_format($pending, 2) }}</strong></div>
                    <div class="summary-item"><span>Status</span><span class="badge badge-{{ $statusLabel === 'pending' ? 'pending' : 'paid' }}">{{ ucfirst($statusLabel) }}</span></div>
                </div>

                <div class="card-divider"></div>

                <div class="table-wrap">
                    <table>
                        <thead>
                            <tr>
                                <th>#</th>
                                <th>Due Date</th>
                                <th>Amount</th>
                                <th>Status</th>
                                <th></th>
                            </tr>
                        </thead>
                        <tbody>
                            @php
                                $sortedInstallments = $fee && $fee->installments
                                    ? $fee->installments
                                        ->sortBy(function ($i) {
                                            return ($i->due_date ? $i->due_date->format('Y-m-d') : '9999-12-31')
                                                . '_'
                                                . str_pad((string) ((int) ($i->installment_no ?? 0)), 6, '0', STR_PAD_LEFT)
                                                . '_'
                                                . str_pad((string) ((int) ($i->id ?? 0)), 10, '0', STR_PAD_LEFT);
                                        })
                                        ->values()
                                    : collect();
                                $earliestPendingInstallmentId = (int) ($sortedInstallments
                                    ->first(function ($row) {
                                        return (string) ($row->status ?? '') === 'pending';
                                    })->id ?? 0);
                            @endphp
                            @if($sortedInstallments->isEmpty())
                                <tr>
                                    <td colspan="5" style="color:#64748b;">—</td>
                                </tr>
                            @else
                                @foreach($sortedInstallments as $installment)
                                    @php
                                        $statusRaw = (string) ($installment->status ?? 'pending');
                                        $dueState = method_exists($installment, 'dueState') ? $installment->dueState() : 'upcoming';
                                        $isPaid = $statusRaw === 'paid';
                                        $label = $isPaid
                                            ? 'Paid'
                                            : ($dueState === 'overdue' ? 'Overdue' : ($dueState === 'due_today' ? 'Due Today' : 'Upcoming'));
                                        $badgeClass = $isPaid ? 'paid' : 'pending';
                                        $displayAmount = $isPaid
                                            ? (float) ($installment->paid_amount ?? $installment->amount ?? 0)
                                            : (float) ($installment->amount ?? 0);
                                    @endphp
                                    <tr>
                                        <td>{{ (int) ($installment->installment_no ?? 0) }}</td>
                                        <td>{{ $installment->due_date ? $installment->due_date->format('d M Y') : '—' }}</td>
                                        <td>₹{{ number_format($displayAmount, 2) }}</td>
                                        <td><span class="badge badge-{{ $badgeClass }}">{{ $label }}</span></td>
                                        <td>
                                            @if(!$isPaid && (int) ($installment->id ?? 0) === $earliestPendingInstallmentId)
                                                <a class="btn btn-primary" href="{{ route('student.pay', $installment) }}">Pay Now</a>
                                            @elseif(!$isPaid)
                                                <span style="color:#64748b; font-size:0.8125rem;">Pay previous first</span>
                                            @else
                                                —
                                            @endif
                                        </td>
                                    </tr>
                                @endforeach
                            @endif
                        </tbody>
                    </table>
                </div>
                @else
                <p style="color: #64748b; font-size: 0.875rem;">Fee not assigned for this course yet.</p>
                @endif
            </section>
            @endforeach

            <section class="card" id="student-computer-fee" aria-labelledby="computer-fee-heading">
                <div class="card-heading">
                    <h2 id="computer-fee-heading">Computer Installment Details</h2>
                </div>

                @if(!empty($computerFeeCard))
                    <div class="card-summary">
                        <div class="summary-item"><span>Request ID</span><strong>#{{ (int) ($computerFeeCard->request_id ?? 0) }}</strong></div>
                        <div class="summary-item"><span>Course</span><strong>{{ (string) ($computerFeeCard->course_title ?? 'N/A') }}</strong></div>
                        <div class="summary-item"><span>Status</span><span class="badge badge-{{ in_array((string) ($computerFeeCard->status ?? ''), ['pending', 'approved'], true) ? 'pending' : 'active' }}">{{ ucfirst(str_replace('_', ' ', (string) ($computerFeeCard->status ?? 'pending'))) }}</span></div>
                        <div class="summary-item"><span>Pending Installments</span><strong>{{ (int) ($computerFeeCard->pending_installments ?? 0) }}</strong></div>
                        <div class="summary-item"><span>Pending Amount</span><strong>₹{{ number_format((float) ($computerFeeCard->pending_amount ?? 0), 2) }}</strong></div>
                        @php $nextComputerPending = $computerFeeCard->next_pending_installment ?? null; @endphp
                        <div class="summary-item"><span>Next EMI</span><strong>{{ $nextComputerPending ? ('#' . (int) ($nextComputerPending->installment_number ?? 0) . ' - ₹' . number_format((float) ($nextComputerPending->amount ?? 0), 2)) : '—' }}</strong></div>
                    </div>

                    <div class="table-wrap">
                        <table>
                            <thead>
                                <tr>
                                    <th>#</th>
                                    <th>Due Date</th>
                                    <th>Amount</th>
                                    <th>Status</th>
                                    <th>Paid Date</th>
                                    <th></th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse(($computerFeeCard->installments ?? []) as $emi)
                                    @php
                                        $emiStatusLabel = (string) ($emi->status_label ?? 'Pending');
                                        $emiBadge = $emiStatusLabel === 'Paid' ? 'paid' : 'pending';
                                    @endphp
                                    <tr>
                                        <td>{{ (int) ($emi->installment_number ?? 0) }}</td>
                                        <td>{{ !empty($emi->due_date) ? $emi->due_date->format('d M Y') : '—' }}</td>
                                        <td>₹{{ number_format((float) ($emi->amount ?? 0), 2) }}</td>
                                        <td><span class="badge badge-{{ $emiBadge }}">{{ $emiStatusLabel }}</span></td>
                                        <td>{{ !empty($emi->paid_at) ? $emi->paid_at->format('d M Y h:i A') : '—' }}</td>
                                        <td>
                                            @if((string) ($emi->status ?? '') === 'pending')
                                                <a class="btn btn-primary" href="{{ route('student.computer-module.installments.pay', (int) ($emi->id ?? 0)) }}">Pay Now</a>
                                            @else
                                                —
                                            @endif
                                        </td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="6" style="color:#64748b;">No computer installments found.</td>
                                    </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                @else
                    <p style="color: #64748b; font-size: 0.875rem;">No active computer request found.</p>
                @endif
            </section>
        @else
            <div class="card">
                <p class="empty-state">No courses enrolled.</p>
            </div>
        @endif
@endsection
