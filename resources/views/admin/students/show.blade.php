<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Student Financial Audit Dashboard - Admin</title>
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body { font-family: sans-serif; background: #f1f5f9; color: #0f172a; }
        .header { background: #ffffff; padding: 18px 20px; border-bottom: 1px solid #e2e8f0; }
        .header-row { max-width: 1280px; margin: 0 auto; display: flex; align-items: center; justify-content: space-between; gap: 12px; }
        .container { max-width: 1280px; margin: 0 auto; padding: 20px; }
        .card { background: #ffffff; border: 1px solid #e2e8f0; border-radius: 10px; padding: 18px; margin-bottom: 16px; }
        .title { font-size: 1.02rem; font-weight: 700; margin-bottom: 12px; color: #0f172a; }
        .muted { color: #64748b; font-size: 0.85rem; }
        .detail-grid { display: grid; grid-template-columns: repeat(auto-fit, minmax(240px, 1fr)); gap: 10px 14px; }
        .detail-item { padding: 8px 10px; border: 1px solid #e2e8f0; border-radius: 8px; background: #f8fafc; }
        .detail-item .label { font-size: 0.76rem; color: #64748b; margin-bottom: 3px; display: block; }
        .detail-item .value { font-size: 0.95rem; font-weight: 600; color: #0f172a; word-break: break-word; }
        .split { display: grid; grid-template-columns: minmax(260px, 1fr) minmax(180px, 240px); gap: 16px; align-items: start; }
        .photo-box { border: 1px solid #e2e8f0; border-radius: 10px; background: #f8fafc; padding: 10px; text-align: center; }
        .photo-box img { width: 100%; max-width: 180px; height: 220px; object-fit: contain; border: 1px solid #cbd5e1; border-radius: 8px; background: #ffffff; }
        .summary-grid { display: grid; grid-template-columns: repeat(auto-fit, minmax(210px, 1fr)); gap: 10px; }
        .summary-item { border: 1px solid #e2e8f0; border-radius: 8px; background: #f8fafc; padding: 10px 12px; }
        .summary-item .label { font-size: 0.76rem; color: #64748b; display: block; }
        .summary-item .value { font-size: 1.02rem; font-weight: 700; color: #0f172a; }
        table { width: 100%; border-collapse: collapse; }
        th, td { padding: 10px; border-bottom: 1px solid #e2e8f0; font-size: 0.9rem; vertical-align: middle; }
        th { background: #f8fafc; font-weight: 700; color: #334155; text-align: left; }
        .table-wrap { overflow: auto; border: 1px solid #e2e8f0; border-radius: 8px; }
        .text-right { text-align: right; }
        .text-center { text-align: center; }
        .text-left { text-align: left; }
        .pill { display: inline-block; padding: 3px 9px; border-radius: 999px; font-size: 0.76rem; border: 1px solid #cbd5e1; background: #ffffff; }
        .pill-paid { color: #166534; border-color: #86efac; background: #f0fdf4; }
        .pill-pending { color: #92400e; border-color: #fcd34d; background: #fffbeb; }
        .pill-overdue { color: #991b1b; border-color: #fca5a5; background: #fef2f2; }
        @media (max-width: 900px) {
            .split { grid-template-columns: 1fr; }
        }
    </style>
</head>
<body>
    @php
        $photoPath = (string) ($basicDetails['photo_path'] ?? '');
        $photoUrl = '';
        if ($photoPath !== '') {
            $candidate = trim(str_replace('\\', '/', $photoPath));
            $candidate = ltrim($candidate, '/');
            if (str_starts_with($candidate, 'storage/')) {
                $candidate = substr($candidate, 8);
            }
            if (str_starts_with($candidate, 'public/')) {
                $candidate = substr($candidate, 7);
            }
            if ($candidate !== '' && \Illuminate\Support\Facades\Storage::disk('public')->exists($candidate)) {
                $photoUrl = \Illuminate\Support\Facades\Storage::url($candidate);
            }
        }
    @endphp

    <div class="header">
        <div class="header-row">
            <h1>Student Financial Audit Dashboard</h1>
            @include('admin.partials.back-button', ['back' => route('admin.students.index')])
        </div>
    </div>

    <div class="container">
        <div class="card">
            <h2 class="title">Section 1 - Student Basic Details</h2>
            <div class="split">
                <div class="detail-grid">
                    <div class="detail-item"><span class="label">Student ID</span><span class="value">{{ (int) ($basicDetails['student_id'] ?? 0) }}</span></div>
                    <div class="detail-item"><span class="label">Student Name</span><span class="value">{{ $basicDetails['student_name'] ?? 'N/A' }}</span></div>
                    <div class="detail-item"><span class="label">Course</span><span class="value">{{ $basicDetails['course'] ?? 'N/A' }}</span></div>
                    <div class="detail-item"><span class="label">Admission Session</span><span class="value">{{ $basicDetails['admission_session'] ?? 'N/A' }}</span></div>
                    <div class="detail-item"><span class="label">Joined Date</span><span class="value">{{ !empty($basicDetails['joined_date']) ? \Carbon\Carbon::parse($basicDetails['joined_date'])->format('d M Y') : 'N/A' }}</span></div>
                    <div class="detail-item"><span class="label">Father / Husband Name</span><span class="value">{{ $basicDetails['father_or_husband_name'] ?? 'N/A' }}</span></div>
                    <div class="detail-item"><span class="label">Mother Name</span><span class="value">{{ $basicDetails['mother_name'] ?? 'N/A' }}</span></div>
                    <div class="detail-item"><span class="label">Mobile</span><span class="value">{{ $basicDetails['mobile'] ?? 'N/A' }}</span></div>
                    <div class="detail-item"><span class="label">Email</span><span class="value">{{ $basicDetails['email'] ?? 'N/A' }}</span></div>
                    <div class="detail-item" style="grid-column: 1 / -1;"><span class="label">Address</span><span class="value">{{ $basicDetails['address'] ?? 'N/A' }}</span></div>
                </div>

                <div class="photo-box">
                    <div class="muted" style="margin-bottom:8px;">Photo</div>
                    @if($photoUrl !== '')
                        <img src="{{ $photoUrl }}" alt="Student Photo">
                    @else
                        <div style="height:220px; display:flex; align-items:center; justify-content:center; border:1px dashed #cbd5e1; border-radius:8px; color:#64748b; font-size:0.85rem;">Photo Not Available</div>
                    @endif
                </div>
            </div>
        </div>

        <div class="card">
            <h2 class="title">Section 2 - Overall Financial Summary</h2>
            <div class="summary-grid" style="margin-bottom:12px;">
                <div class="summary-item"><span class="label">Total Payable</span><span class="value">₹{{ number_format((float) ($grandTotalPayable ?? 0), 2) }}</span></div>
                <div class="summary-item"><span class="label">Total Paid</span><span class="value">₹{{ number_format((float) ($grandTotalPaid ?? 0), 2) }}</span></div>
                <div class="summary-item"><span class="label">Total Refunded</span><span class="value">₹{{ number_format((float) ($grandTotalRefunded ?? 0), 2) }}</span></div>
                <div class="summary-item"><span class="label">Total Revenue</span><span class="value">₹{{ number_format((float) ($grandTotalRevenue ?? 0), 2) }}</span></div>
                <div class="summary-item"><span class="label">Total Pending</span><span class="value">₹{{ number_format((float) ($grandTotalPending ?? 0), 2) }}</span></div>
            </div>

            <div class="table-wrap">
                <table>
                    <thead>
                        <tr>
                            <th class="text-left">Category</th>
                            <th class="text-right">Expected</th>
                            <th class="text-right">Paid</th>
                            <th class="text-right">Pending</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach(($financialBreakdown ?? []) as $row)
                            <tr>
                                <td>{{ $row['category'] ?? '-' }}</td>
                                <td class="text-right">₹{{ number_format((float) ($row['expected'] ?? 0), 2) }}</td>
                                <td class="text-right">₹{{ number_format((float) ($row['paid'] ?? 0), 2) }}</td>
                                <td class="text-right">₹{{ number_format((float) ($row['pending'] ?? 0), 2) }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>

        <div class="card">
            <h2 class="title">Section 3 - Admission Details</h2>
            <div class="detail-grid">
                <div class="detail-item"><span class="label">Admission Fee</span><span class="value">₹{{ number_format((float) ($admissionDetails['admission_fee'] ?? 0), 2) }}</span></div>
                <div class="detail-item"><span class="label">Admission Late Fee</span><span class="value">₹{{ number_format((float) ($admissionDetails['admission_late_fee'] ?? 0), 2) }}</span></div>
                <div class="detail-item"><span class="label">Status</span><span class="value">{{ $admissionDetails['status'] ?? 'Pending' }}</span></div>
                <div class="detail-item"><span class="label">Due Date</span><span class="value">{{ !empty($admissionDetails['due_date']) ? \Carbon\Carbon::parse($admissionDetails['due_date'])->format('d M Y') : 'N/A' }}</span></div>
                <div class="detail-item"><span class="label">Paid Date</span><span class="value">{{ !empty($admissionDetails['paid_date']) ? \Carbon\Carbon::parse($admissionDetails['paid_date'])->format('d M Y h:i A') : 'N/A' }}</span></div>
                <div class="detail-item"><span class="label">Admission Form Status</span><span class="value">{{ $admissionDetails['form_status'] ?? 'Not Submitted' }}</span></div>
            </div>
        </div>

        <div class="card">
            <h2 class="title">Section 4 - Installment Breakdown</h2>
            @if(($installmentRows ?? collect())->isEmpty())
                <p class="muted">No Installments Created</p>
            @else
                <div class="table-wrap">
                    <table>
                        <thead>
                            <tr>
                                <th class="text-center">Installment No</th>
                                <th class="text-right">Amount</th>
                                <th class="text-right">Late Fee</th>
                                <th class="text-right">Total Payable</th>
                                <th class="text-right">Paid</th>
                                <th class="text-right">Pending</th>
                                <th class="text-center">Status</th>
                                <th class="text-center">Due Date</th>
                                <th class="text-center">Paid Date</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach($installmentRows as $row)
                                @php
                                    $status = (string) ($row->status_label ?? 'Pending');
                                    $pillClass = $status === 'Paid' ? 'pill-paid' : ($status === 'Overdue' ? 'pill-overdue' : 'pill-pending');
                                @endphp
                                <tr>
                                    <td class="text-center">{{ (int) ($row->installment_no ?? 0) }}</td>
                                    <td class="text-right">₹{{ number_format((float) ($row->installment_amount ?? 0), 2) }}</td>
                                    <td class="text-right">₹{{ number_format((float) ($row->late_fee_applied ?? 0), 2) }}</td>
                                    <td class="text-right">₹{{ number_format((float) ($row->total_installment_payable ?? 0), 2) }}</td>
                                    <td class="text-right">₹{{ number_format((float) ($row->paid_amount ?? 0), 2) }}</td>
                                    <td class="text-right">₹{{ number_format((float) ($row->pending_amount ?? 0), 2) }}</td>
                                    <td class="text-center"><span class="pill {{ $pillClass }}">{{ $status }}</span></td>
                                    <td class="text-center">{{ !empty($row->due_date) ? \Carbon\Carbon::parse($row->due_date)->format('d M Y') : 'N/A' }}</td>
                                    <td class="text-center">{{ !empty($row->paid_at) ? \Carbon\Carbon::parse($row->paid_at)->format('d M Y h:i A') : 'N/A' }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </div>

        <div class="card">
            <h2 class="title">Section 5 - Exam Details</h2>
            @if(($examDetails['status'] ?? '') === 'Exam Not Assigned')
                <p class="muted">Exam Not Assigned</p>
            @else
                <div class="detail-grid">
                    <div class="detail-item"><span class="label">Exam Fee</span><span class="value">₹{{ number_format((float) ($examDetails['fee'] ?? 0), 2) }}</span></div>
                    <div class="detail-item"><span class="label">Paid / Pending Status</span><span class="value">{{ $examDetails['status'] ?? 'Pending' }}</span></div>
                    <div class="detail-item"><span class="label">Exam Mode</span><span class="value">{{ $examDetails['mode'] ?: 'N/A' }}</span></div>
                    <div class="detail-item"><span class="label">Exam Form Status</span><span class="value">{{ $examDetails['form_status'] ?: 'N/A' }}</span></div>
                    <div class="detail-item"><span class="label">Paid Date</span><span class="value">{{ !empty($examDetails['paid_date']) ? \Carbon\Carbon::parse($examDetails['paid_date'])->format('d M Y h:i A') : 'N/A' }}</span></div>
                </div>
            @endif
        </div>

        <div class="card">
            <h2 class="title">Section 6 - Computer Details</h2>

            @if(($computerRequests ?? collect())->isEmpty())
                <p class="muted">No computer request found for this student.</p>
            @else
                <div class="summary-grid" style="margin-bottom:12px;">
                    <div class="summary-item"><span class="label">Total Requests</span><span class="value">{{ (int) ($computerSummary['request_count'] ?? 0) }}</span></div>
                    <div class="summary-item"><span class="label">Active ID</span><span class="value">{{ (int) ($computerSummary['active_request_id'] ?? 0) > 0 ? '#' . (int) ($computerSummary['active_request_id'] ?? 0) : 'N/A' }}</span></div>
                    <div class="summary-item"><span class="label">Status</span><span class="value">{{ ucfirst(str_replace('_', ' ', (string) ($computerSummary['active_status'] ?? 'N/A'))) }}</span></div>
                    <div class="summary-item"><span class="label">Delivery</span><span class="value">{{ ucfirst((string) ($computerSummary['delivery_mode'] ?? 'N/A')) }}</span></div>
                    <div class="summary-item"><span class="label">Expected</span><span class="value">₹{{ number_format((float) ($computerSummary['total_expected'] ?? 0), 2) }}</span></div>
                    <div class="summary-item"><span class="label">Paid</span><span class="value">₹{{ number_format((float) ($computerSummary['total_paid'] ?? 0), 2) }}</span></div>
                    <div class="summary-item"><span class="label">Refunded</span><span class="value">₹{{ number_format((float) ($computerSummary['total_refunded'] ?? 0), 2) }}</span></div>
                    <div class="summary-item"><span class="label">Pending</span><span class="value">₹{{ number_format((float) ($computerSummary['total_pending'] ?? 0), 2) }}</span></div>
                </div>

                <div class="detail-grid" style="margin-bottom:12px;">
                    <div class="detail-item"><span class="label">Expected Delivery Date</span><span class="value">{{ !empty($computerSummary['expected_delivery_date']) ? \Carbon\Carbon::parse($computerSummary['expected_delivery_date'])->format('d M Y') : 'N/A' }}</span></div>
                    <div class="detail-item"><span class="label">Issue Date</span><span class="value">{{ !empty($computerSummary['issue_date']) ? \Carbon\Carbon::parse($computerSummary['issue_date'])->format('d M Y') : 'N/A' }}</span></div>
                    <div class="detail-item"><span class="label">Tracking ID</span><span class="value">{{ (string) ($computerSummary['courier_tracking_id'] ?? '') !== '' ? (string) $computerSummary['courier_tracking_id'] : 'N/A' }}</span></div>
                    <div class="detail-item" style="grid-column: 1 / -1;"><span class="label">Delivery Address</span><span class="value">{{ (string) ($computerSummary['delivery_address'] ?? '') !== '' ? (string) $computerSummary['delivery_address'] : 'N/A' }}</span></div>
                </div>

                <div class="table-wrap">
                    <table>
                        <thead>
                            <tr>
                                <th class="text-center">Request ID</th>
                                <th class="text-left">Course</th>
                                <th class="text-center">Status</th>
                                <th class="text-center">Mode</th>
                                <th class="text-right">Deposit</th>
                                <th class="text-right">Inst. Paid</th>
                                <th class="text-right">Pending</th>
                                <th class="text-right">Refund</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach(($computerRequests ?? collect()) as $request)
                                @php
                                    $requestInstallments = collect($request->installments ?? []);
                                    $installmentExpectedAmount = (float) $requestInstallments->sum('amount');
                                    $installmentPaidAmount = (float) $requestInstallments
                                        ->filter(function ($row) use ($paidComputerInstallmentIds) {
                                            $installmentId = (int) ($row->id ?? 0);
                                            $statusRaw = strtolower(trim((string) ($row->status ?? '')));
                                            $paidViaLedger = in_array($installmentId, (array) ($paidComputerInstallmentIds ?? []), true);

                                            return $statusRaw === 'paid' || !empty($row->paid_at) || $paidViaLedger;
                                        })
                                        ->sum('amount');
                                    $refundAmount = (float) ($request->refund_amount ?? 0);
                                    $requestStatusRaw = (string) ($request->status ?? '');
                                    if ((bool) ($request->deposit_forfeited ?? false) && $requestStatusRaw !== 'forfeited') {
                                        $requestStatusRaw = 'forfeited';
                                    }
                                    $requestStatusLabel = $requestStatusRaw !== ''
                                        ? ucfirst(str_replace('_', ' ', $requestStatusRaw))
                                        : 'N/A';
                                    $depositExpectedAmount = (float) ($request->product?->deposit_amount ?? 0);
                                    $depositAmount = (bool) ($request->deposit_paid ?? false)
                                        ? $depositExpectedAmount
                                        : 0.0;
                                    $requestExpectedTotal = $depositExpectedAmount + $installmentExpectedAmount;
                                    $requestPaidTotal = $depositAmount + $installmentPaidAmount;
                                    $requestPendingBalance = max(0, $requestExpectedTotal - $requestPaidTotal - $refundAmount);
                                @endphp
                                <tr>
                                    <td class="text-center">#{{ (int) ($request->id ?? 0) }}</td>
                                    <td class="text-left">{{ (string) ($request->product?->course?->title ?? 'N/A') }}</td>
                                    <td class="text-center">{{ $requestStatusLabel }}</td>
                                    <td class="text-center">{{ ucfirst((string) ($request->delivery_mode ?? 'courier')) }}</td>
                                    <td class="text-right">₹{{ number_format($depositAmount, 2) }}</td>
                                    <td class="text-right">₹{{ number_format($installmentPaidAmount, 2) }}</td>
                                    <td class="text-right">₹{{ number_format($requestPendingBalance, 2) }}</td>
                                    <td class="text-right">₹{{ number_format($refundAmount, 2) }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>

                <h3 class="title" style="margin-top:14px;">Computer Installment Breakdown</h3>
                <div class="table-wrap">
                    <table>
                        <thead>
                            <tr>
                                <th class="text-center">Request ID</th>
                                <th class="text-center">Installment No</th>
                                <th class="text-right">Amount</th>
                                <th class="text-center">Status</th>
                                <th class="text-center">Due Date</th>
                                <th class="text-center">Paid Date</th>
                            </tr>
                        </thead>
                        <tbody>
                            @php
                                $hasComputerInstallments = false;
                            @endphp
                            @foreach(($computerRequests ?? collect()) as $request)
                                @foreach(collect($request->installments ?? [])->sortBy('installment_number') as $installment)
                                    @php
                                        $hasComputerInstallments = true;
                                        $installmentId = (int) ($installment->id ?? 0);
                                        $installmentStatus = strtolower(trim((string) ($installment->status ?? 'pending')));
                                        $installmentPaidViaLedger = in_array($installmentId, (array) ($paidComputerInstallmentIds ?? []), true);
                                        $installmentIsPaid = $installmentStatus === 'paid' || !empty($installment->paid_at) || $installmentPaidViaLedger;
                                        $installmentDueState = method_exists($installment, 'dueState')
                                            ? (string) $installment->dueState()
                                            : 'unknown';
                                        $installmentStatusLabel = $installmentIsPaid
                                            ? 'Paid'
                                            : ($installmentDueState === 'overdue'
                                                ? 'Overdue'
                                                : ($installmentDueState === 'due_today' ? 'Due Today' : 'Pending'));
                                        $installmentPill = $installmentStatusLabel === 'Paid'
                                            ? 'pill-paid'
                                            : ($installmentStatusLabel === 'Overdue' ? 'pill-overdue' : 'pill-pending');
                                    @endphp
                                    <tr>
                                        <td class="text-center">#{{ (int) ($request->id ?? 0) }}</td>
                                        <td class="text-center">{{ (int) ($installment->installment_number ?? 0) }}</td>
                                        <td class="text-right">₹{{ number_format((float) ($installment->amount ?? 0), 2) }}</td>
                                        <td class="text-center"><span class="pill {{ $installmentPill }}">{{ $installmentStatusLabel }}</span></td>
                                        <td class="text-center">{{ !empty($installment->due_date) ? \Carbon\Carbon::parse($installment->due_date)->format('d M Y') : 'N/A' }}</td>
                                        <td class="text-center">{{ !empty($installment->paid_at) ? \Carbon\Carbon::parse($installment->paid_at)->format('d M Y h:i A') : 'N/A' }}</td>
                                    </tr>
                                @endforeach
                            @endforeach
                            @if(!$hasComputerInstallments)
                                <tr>
                                    <td colspan="6" class="muted">No computer installments created.</td>
                                </tr>
                            @endif
                        </tbody>
                    </table>
                </div>
            @endif
        </div>

    </div>
</body>
</html>
