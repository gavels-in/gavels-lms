@extends('student.layouts.app')

@section('title', 'Computer Module')

@section('content')
    <div class="container" style="max-width: 1100px; margin: 0 auto;">
        <div style="display:flex; justify-content:space-between; align-items:center; gap:12px; margin-bottom:14px; flex-wrap:wrap;">
            <div>
                <h2 style="margin:0;">Computer Module</h2>
                <p style="margin:6px 0 0; color:#64748b;">Apply, track status, pay installments, and request return.</p>
            </div>
            <a href="{{ route('student.dashboard') }}" class="btn btn-outline">Back to Dashboard</a>
        </div>

        @if(session('success'))
            <div class="alert alert-success">{{ session('success') }}</div>
        @endif
        @if(session('error'))
            <div class="alert alert-danger">{{ session('error') }}</div>
        @endif
        @if($errors->any())
            <div class="alert alert-danger">
                <ul style="margin:0; padding-left:18px;">
                    @foreach($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        @if($activeRequest)
            @php
                $totalInstallments = (int) ($activeRequest->installments?->count() ?? 0);
                $paidInstallments = (int) ($activeRequest->installments?->where('status', 'paid')->count() ?? 0);
                $pendingInstallment = $activeRequest->installments?->where('status', 'pending')->sortBy('installment_number')->first();
                $returnDeadline = $activeRequest->return_deadline;
                $deliveryMode = strtolower(trim((string) ($activeRequest->delivery_mode ?? 'courier')));
                $deliveryDateMessage = null;
                $requestStatus = (string) ($activeRequest->status ?? 'pending');
                $isRefundCompleted = $requestStatus === 'refund_completed';
                $refundStatusLog = $activeRequest->statusLogs?->first();
                $refundDate = $refundStatusLog?->created_at;
                if ($deliveryMode === 'pickup') {
                    if ($requestStatus === 'approved' && $activeRequest->expected_delivery_date) {
                        $deliveryDateMessage = 'Please collect on ' . $activeRequest->expected_delivery_date->format('d M Y');
                    } elseif ($requestStatus === 'issued' && $activeRequest->issue_date) {
                        $deliveryDateMessage = 'Collected on ' . $activeRequest->issue_date->format('d M Y');
                    }
                } elseif ($activeRequest->expected_delivery_date && in_array($requestStatus, ['approved', 'issued', 'delivered', 'return_requested', 'return_approved', 'returned'], true)) {
                    $deliveryDateMessage = 'Expected delivery date: ' . $activeRequest->expected_delivery_date->format('d M Y');
                }
            @endphp
            <div class="card" style="margin-bottom:14px;">
                <div style="display:flex; justify-content:space-between; gap:12px; flex-wrap:wrap; align-items:flex-start;">
                    <div>
                        <h3 style="margin:0 0 8px;">{{ $isRefundCompleted ? 'Completed Request' : 'Active Request' }} #{{ (int) $activeRequest->id }}</h3>
                        <div style="color:#334155;">Course: <strong>{{ $activeRequest->product?->course?->title ?? '—' }}</strong></div>
                        <div style="color:#334155;">Status: <span class="badge bg-info">{{ ucfirst(str_replace('_', ' ', (string) $activeRequest->status)) }}</span></div>
                        <div style="color:#334155;">Deposit: <strong>{{ (bool) ($activeRequest->deposit_paid ?? false) ? 'Paid' : 'Pending' }}</strong></div>
                        <div style="color:#334155;">Installment Progress: <strong>{{ $paidInstallments }}/{{ $totalInstallments }}</strong></div>
                        @if($isRefundCompleted)
                            <div style="margin-top:8px; padding:8px 10px; border-radius:8px; background:#ecfdf5; border:1px solid #bbf7d0; color:#166534; font-size:13px; max-width:560px;">
                                <strong>Status: Refund completed</strong><br>
                                Refund ₹{{ number_format((float) ($activeRequest->refund_amount ?? 0), 2) }} processed successfully.
                            </div>
                            <div style="color:#334155; margin-top:8px;">Refund Amount: <strong>₹{{ number_format((float) ($activeRequest->refund_amount ?? 0), 2) }}</strong></div>
                            <div style="color:#334155;">Refund Transaction Ref: <strong>{{ trim((string) ($activeRequest->refund_transaction_ref ?? '')) !== '' ? (string) $activeRequest->refund_transaction_ref : '—' }}</strong></div>
                            <div style="color:#334155;">Return Date: <strong>{{ $activeRequest->return_completed_at ? $activeRequest->return_completed_at->format('d M Y') : '—' }}</strong></div>
                            <div style="color:#334155;">Refund Date: <strong>{{ $refundDate ? $refundDate->format('d M Y') : '—' }}</strong></div>
                        @endif
                        @if(!empty($deliveryDateMessage))
                            <div style="color:#334155;">Delivery: <strong>{{ $deliveryDateMessage }}</strong></div>
                        @endif
                        @if($deliveryMode === 'courier' && !empty($activeRequest->courier_tracking_id))
                            <div style="color:#334155;">Tracking ID: <strong>{{ (string) $activeRequest->courier_tracking_id }}</strong></div>
                        @endif
                    </div>
                    <div style="min-width:220px;">
                        @if($isRefundCompleted)
                            <div style="font-size:13px; color:#166534;">All return and refund actions are completed for this request.</div>
                        @elseif($canRequestReturn)
                            <form method="POST" action="{{ route('student.computer-module.requests.return', $activeRequest) }}">
                                @csrf
                                <button class="btn btn-warning" type="submit">Apply Return</button>
                            </form>
                            @if($returnApplyCountdownDays !== null && in_array((string) ($activeRequest->status ?? ''), ['issued', 'delivered'], true))
                                <div style="margin-top:8px; font-size:13px; color:#92400e;">Apply window countdown: {{ (int) $returnApplyCountdownDays }} day(s) remaining</div>
                            @endif
                        @else
                            <div style="font-size:13px; color:#64748b;">{{ $returnEligibilityReason ?: 'Return is not available right now.' }}</div>
                            @if((string) ($activeRequest->status ?? '') === 'return_approved' && $returnSubmissionCountdownDays !== null)
                                <div style="margin-top:8px; font-size:13px; color:#92400e;">Submission countdown: {{ (int) $returnSubmissionCountdownDays }} day(s) remaining</div>
                            @endif
                        @endif
                    </div>
                </div>

                @if($pendingInstallment && (string) ($activeRequest->status ?? '') !== 'refund_completed')
                    <div style="margin-top:12px; border-top:1px solid #e2e8f0; padding-top:12px;">
                        <div style="font-size:14px; color:#334155; margin-bottom:6px;">Next Installment</div>
                        <div style="display:flex; gap:10px; align-items:center; flex-wrap:wrap;">
                            <div>#{{ (int) ($pendingInstallment->installment_number ?? 0) }}</div>
                            <div>Due: {{ $pendingInstallment->due_date ? $pendingInstallment->due_date->format('d M Y') : '—' }}</div>
                            <div>Amount: ₹{{ number_format((float) ($pendingInstallment->amount ?? 0), 2) }}</div>
                            <a href="{{ route('student.computer-module.installments.pay', $pendingInstallment) }}" class="btn btn-success">Pay Installment</a>
                        </div>
                    </div>
                @endif
            </div>
        @endif

        <div class="card">
            <h3 style="margin-top:0;">Available Products</h3>
            @if(!$canApply)
                <div style="color:#64748b; margin-bottom:10px;">Apply button is shown only when second course installment is paid, no active request exists, and product is active.</div>
            @endif

            <div style="display:grid; grid-template-columns:repeat(auto-fit, minmax(260px, 1fr)); gap:12px;">
                @forelse($products as $product)
                    <div style="border:1px solid #e2e8f0; border-radius:10px; padding:12px; background:#f8fafc;">
                        <div style="font-weight:700; margin-bottom:6px;">{{ $product->course?->title ?? '—' }}</div>
                        <div style="font-size:14px; margin-bottom:4px;">Product Price: ₹{{ number_format((float) ($product->price ?? 0), 2) }}</div>
                        <div style="font-size:14px; margin-bottom:4px;">Student Payable: ₹{{ number_format((float) ($product->student_price ?? $product->price ?? 0), 2) }}</div>
                        <div style="font-size:14px; margin-bottom:4px;">Deposit: ₹{{ number_format((float) ($product->deposit_amount ?? 0), 2) }}</div>
                        <div style="font-size:14px; margin-bottom:4px;">Installment Months: {{ (int) ($product->installment_months ?? $product->total_installments ?? 0) }}</div>
                        <div style="font-size:14px; margin-bottom:8px;">Installment/Month (equal split): ₹{{ number_format((float) ($product->installment_amount ?? 0), 2) }}</div>
                        <details style="margin-bottom:10px;">
                            <summary style="cursor:pointer;">Terms</summary>
                            <div style="margin-top:6px; font-size:13px; color:#334155; white-space:pre-wrap;">{{ $product->terms_text }}</div>
                        </details>

                        @if($canApply)
                            <form method="POST" action="{{ route('student.computer-module.apply') }}">
                                @csrf
                                <input type="hidden" name="computer_product_id" value="{{ (int) $product->id }}">
                                <label style="display:flex; gap:8px; align-items:flex-start; margin-bottom:10px; font-size:13px;">
                                    <input type="checkbox" name="accept_terms" value="1" required style="margin-top:2px;">
                                    <span>I accept all computer module terms and conditions.</span>
                                </label>
                                <button class="btn" type="submit">Apply Now</button>
                            </form>
                        @else
                            <button class="btn btn-secondary" type="button" disabled>Apply Not Available</button>
                        @endif
                    </div>
                @empty
                    <div style="color:#64748b;">No active computer products available for your eligibility.</div>
                @endforelse
            </div>
        </div>
    </div>
@endsection
