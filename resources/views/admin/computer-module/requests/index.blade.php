<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Computer Module - Requests</title>
    <style>
        * { box-sizing: border-box; }
        body { margin: 0; font-family: "Segoe UI", Tahoma, Geneva, Verdana, sans-serif; background: #f1f5f9; color: #0f172a; }
        .header { background: #fff; border-bottom: 1px solid #dbe4ef; padding: 16px 20px; position: sticky; top: 0; z-index: 10; }
        .container { max-width: 1300px; margin: 0 auto; padding: 20px; }
        .card { background: #fff; border: 1px solid #dde6f2; border-radius: 12px; padding: 16px; margin-bottom: 14px; box-shadow: 0 4px 14px rgba(15, 23, 42, 0.04); }
        .row { display:flex; flex-wrap:wrap; gap:8px; align-items:center; }
        .btn { border:0; border-radius:8px; padding:8px 12px; background:#0f766e; color:#fff; cursor:pointer; text-decoration:none; display:inline-block; font-weight: 600; }
        .btn:hover { filter: brightness(0.95); }
        .btn-secondary { background:#334155; }
        .btn-dark { background:#0f172a; }
        .btn-warning { background:#b45309; }
        .btn-danger { background:#b91c1c; }
        .btn-sm { padding:6px 10px; font-size: 12px; }
        .pill { border-radius: 999px; padding: 4px 10px; font-size: 12px; font-weight: 600; background: #f1f5f9; border:1px solid #cbd5e1; }
        .pill-paid { background:#ecfdf5; border-color:#86efac; color:#166534; }
        .pill-pending { background:#eff6ff; border-color:#93c5fd; color:#1d4ed8; }
        .pill-overdue, .pill-rejected { background:#fef2f2; border-color:#fca5a5; color:#b91c1c; }
        .pill-refund_completed, .pill-returned { background:#f0fdf4; border-color:#86efac; color:#166534; }
        .pill-forfeited { background:#fef2f2; border-color:#fda4af; color:#9f1239; }
        .table-wrap { width: 100%; overflow-x: auto; }
        .requests-table { width:100%; border-collapse:collapse; min-width: 1080px; }
        .requests-table th, .requests-table td { border-bottom:1px solid #e2e8f0; padding:10px 8px; text-align:left; font-size:14px; vertical-align: top; }
        .requests-table th { background:#f8fafc; white-space: nowrap; font-weight: 700; color: #334155; }
        .actions-col { min-width: 360px; }
        .installment-panel { margin-top: 8px; border: 1px dashed #cbd5e1; border-radius: 10px; background: #f8fafc; }
        .installment-panel summary { cursor: pointer; padding: 8px 10px; font-size: 12px; font-weight: 700; color: #334155; }
        .installment-list { padding: 2px 8px 8px; }
        .installment-item { margin-bottom:8px; padding:8px; border:1px solid #e2e8f0; border-radius:8px; background:#fff; }
        .installment-item:last-child { margin-bottom: 0; }
        .installment-meta { font-size:12px; color:#475569; margin-bottom:6px; display: flex; flex-wrap: wrap; gap: 6px; }
        .status-note { font-size:12px; color:#64748b; margin-bottom:6px; }
        .action-row { display:flex; flex-wrap:wrap; gap:6px; align-items:flex-end; }
        select, input, textarea { width:100%; border:1px solid #cbd5e1; border-radius:6px; padding:8px; }
        .modal { position:fixed; inset:0; background:rgba(2,6,23,0.5); display:none; align-items:center; justify-content:center; padding:16px; }
        .modal.open { display:flex; }
        .modal-box { background:#fff; width:min(520px, 96vw); border-radius:10px; padding:16px; }
        @media (max-width: 768px) {
            .container { padding: 12px; }
            .card { padding: 12px; }
            .actions-col { min-width: 300px; }
        }
    </style>
</head>
<body>
<div class="header">
    <div class="row" style="justify-content:space-between;">
        <h1 style="margin:0;">Computer Module - Requests</h1>
        <a href="{{ route('admin.dashboard') }}" class="btn btn-secondary">Back</a>
    </div>
</div>
<div class="container">
    @if(session('success'))
        <div class="card" style="border-color:#86efac; background:#f0fdf4; color:#14532d;">
            {{ (string) session('success') }}
        </div>
    @endif

    @if(session('error'))
        <div class="card" style="border-color:#fca5a5; background:#fef2f2; color:#991b1b;">
            {{ (string) session('error') }}
        </div>
    @endif

    @if($errors->any())
        <div class="card" style="border-color:#fbbf24; background:#fffbeb; color:#92400e;">
            <div style="font-weight:600; margin-bottom:4px;">Please fix the following:</div>
            <ul style="margin:0; padding-left:18px;">
                @foreach($errors->all() as $err)
                    <li>{{ (string) $err }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <div class="card">
        <form method="GET" action="{{ route('admin.computer-module.requests.index') }}" class="row" style="justify-content:space-between;">
            <div class="row">
                <label style="font-size:13px;">Filter Status</label>
                <select name="status" style="width:220px;">
                    <option value="">All</option>
                    @foreach($filterStatuses as $st)
                        <option value="{{ $st }}" @selected($status === $st)>{{ ucfirst(str_replace('_', ' ', $st)) }}</option>
                    @endforeach
                </select>
                <button type="submit" class="btn btn-secondary">Apply</button>
            </div>
            <div>
                <a href="{{ route('admin.computer-module.requests.export', ['status' => $status]) }}" class="btn btn-dark">Export CSV</a>
            </div>
        </form>
    </div>

    <div class="card">
        <div class="table-wrap">
        <table class="requests-table">
            <thead>
                <tr>
                    <th>ID</th>
                    <th>Student</th>
                    <th>Course</th>
                    <th>Status</th>
                    <th>Delivery Mode</th>
                    <th>Expected Delivery</th>
                    <th>Installment Progress</th>
                    <th>Deposit</th>
                    <th>Refund</th>
                    <th>Actions</th>
                </tr>
            </thead>
            <tbody>
                @forelse($requests as $row)
                    @php
                        $paidInstallments = (int) ($row->installments?->where('status', 'paid')->count() ?? 0);
                        $totalInstallments = (int) ($row->installments?->count() ?? 0);
                        $requestStatus = (string) ($row->status ?? 'pending');
                        $requestLocked = in_array($requestStatus, ['forfeited', 'refund_completed'], true);
                        $allInstallments = collect($row->installments ?? [])
                            ->sortBy(function ($inst) {
                                return str_pad((string) ((int) ($inst->installment_number ?? 0)), 6, '0', STR_PAD_LEFT)
                                    . '_'
                                    . str_pad((string) ((int) ($inst->id ?? 0)), 10, '0', STR_PAD_LEFT);
                            })
                            ->values();
                    @endphp
                    <tr>
                        <td>#{{ (int) $row->id }}</td>
                        <td>
                            <div>{{ $row->student?->name ?? '—' }}</div>
                            <div style="font-size:12px;color:#64748b;">{{ $row->student?->email ?? '—' }}</div>
                        </td>
                        <td>{{ $row->product?->course?->title ?? '—' }}</td>
                        @php
                            $requestPillClass = 'pill-' . strtolower((string) ($row->status ?? 'pending'));
                        @endphp
                        <td><span class="pill {{ $requestPillClass }}">{{ ucfirst(str_replace('_', ' ', (string) $row->status)) }}</span></td>
                        <td>{{ ucfirst((string) ($row->delivery_mode ?? 'courier')) }}</td>
                        <td>{{ $row->expected_delivery_date ? $row->expected_delivery_date->format('d M Y') : '—' }}</td>
                        <td>{{ $paidInstallments }}/{{ $totalInstallments }}</td>
                        <td>{{ (bool) ($row->deposit_paid ?? false) ? 'Paid' : 'Pending' }}</td>
                        <td>₹{{ number_format((float) ($row->refund_amount ?? 0), 2) }}</td>
                        <td class="actions-col">
                            <button
                                type="button"
                                class="btn"
                                data-open-status-modal="1"
                                data-id="{{ (int) $row->id }}"
                                data-status="{{ $row->status }}"
                                data-delivery-mode="{{ (string) ($row->delivery_mode ?? 'courier') }}"
                                data-delivery-address="{{ (string) ($row->delivery_address ?? '') }}"
                                data-courier-tracking-id="{{ (string) ($row->courier_tracking_id ?? '') }}"
                            >Change Status</button>

                            <details class="installment-panel">
                                <summary>Manage Installments ({{ $allInstallments->count() }})</summary>
                                <div class="installment-list">
                                @if($allInstallments->isEmpty())
                                    <div class="status-note">No installments.</div>
                                @else
                                    @foreach($allInstallments as $inst)
                                        @php
                                            $instId = (int) ($inst->id ?? 0);
                                            $instStatus = (string) ($inst->status ?? 'pending');
                                            $isLinked = in_array($instId, ($linkedComputerInstallmentIds ?? []), true);
                                            $canEdit = !$requestLocked && $instStatus === 'pending' && !$isLinked;
                                            $canUnpaid = !$requestLocked && $instStatus === 'paid';
                                            $canDelete = !$requestLocked;
                                            $installmentPillClass = 'pill-' . strtolower($instStatus);
                                        @endphp
                                        <div class="installment-item">
                                            <div class="installment-meta">
                                                <span>#{{ (int) ($inst->installment_number ?? 0) }}</span>
                                                <span>Amount ₹{{ number_format((float) ($inst->amount ?? 0), 2) }}</span>
                                                <span>Due {{ !empty($inst->due_date) ? \Carbon\Carbon::parse($inst->due_date)->format('d M Y') : 'N/A' }}</span>
                                                <span class="pill {{ $installmentPillClass }}">{{ ucfirst($instStatus) }}</span>
                                            </div>

                                            @if($canEdit)
                                                <form method="POST" action="{{ route('admin.computer-module.requests.installments.update', ['computerRequest' => (int) $row->id, 'computerInstallment' => $instId]) }}" class="action-row">
                                                    @csrf
                                                    @method('PUT')
                                                    <div style="flex:1 1 90px; min-width:90px;">
                                                        <label style="font-size:11px; color:#64748b;">Amount</label>
                                                        <input type="number" step="0.01" min="0.01" name="amount" value="{{ number_format((float) ($inst->amount ?? 0), 2, '.', '') }}" required>
                                                    </div>
                                                    <div style="flex:1 1 130px; min-width:130px;">
                                                        <label style="font-size:11px; color:#64748b;">Due Date</label>
                                                        <input type="date" name="due_date" value="{{ !empty($inst->due_date) ? \Carbon\Carbon::parse($inst->due_date)->format('Y-m-d') : '' }}" required>
                                                    </div>
                                                    <div style="margin-left:auto;">
                                                        <button type="submit" class="btn btn-sm">Save</button>
                                                    </div>
                                                </form>
                                            @else
                                                <div class="status-note">
                                                    @if($requestLocked)
                                                        Locked: request status is {{ ucfirst(str_replace('_', ' ', $requestStatus)) }}.
                                                    @elseif($instStatus === 'paid')
                                                        Paid installment. Use Unpaid button first if needed.
                                                    @elseif($isLinked)
                                                        Linked with payment records.
                                                    @else
                                                        Pending installment (direct edit not available).
                                                    @endif
                                                </div>
                                            @endif

                                            @if($canUnpaid)
                                                <form method="POST" action="{{ route('admin.computer-module.requests.installments.unpaid', ['computerRequest' => (int) $row->id, 'computerInstallment' => $instId]) }}" onsubmit="return confirm('Mark this installment unpaid? Related payment links will be removed.');" style="display:inline-block; margin-right:6px;">
                                                    @csrf
                                                    <button type="submit" class="btn btn-warning btn-sm">Unpaid</button>
                                                </form>
                                            @endif

                                            <form method="POST" action="{{ route('admin.computer-module.requests.installments.destroy', ['computerRequest' => (int) $row->id, 'computerInstallment' => $instId]) }}" onsubmit="return confirm('Delete this installment from DB? Related payment links will also be removed.');" style="display:inline-block; margin-top:6px;">
                                                    @csrf
                                                    @method('DELETE')
                                                    <button type="submit" class="btn btn-danger btn-sm" @disabled(!$canDelete)>Delete</button>
                                                </form>
                                        </div>
                                    @endforeach
                                @endif
                                </div>
                            </details>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="10">No requests found.</td></tr>
                @endforelse
            </tbody>
        </table>
        </div>
        <div style="margin-top:10px;">{{ $requests->links() }}</div>
    </div>
</div>

<div class="modal" id="statusModal">
    <div class="modal-box">
        <h3 style="margin-top:0;">Update Request Status</h3>
        <div style="margin:-2px 0 12px; font-size:12px; color:#92400e; background:#fffbeb; border:1px solid #fde68a; border-radius:6px; padding:8px 10px;">
            {{ $correctionWarningMessage ?? 'Correction allowed within 10 minutes only.' }}
        </div>
        <form method="POST" id="statusForm">
            @csrf
            <div style="margin-bottom:10px;">
                <label>Status</label>
                <select name="status" required>
                    @foreach($statusOptions as $st)
                        <option value="{{ $st }}">{{ ucfirst(str_replace('_', ' ', $st)) }}</option>
                    @endforeach
                </select>
            </div>
            <div style="margin-bottom:10px;">
                <label>Delivery Mode</label>
                <select name="delivery_mode" id="deliveryModeInput" required>
                    <option value="courier">Courier</option>
                    <option value="pickup">Pickup</option>
                </select>
            </div>
            <div style="margin-bottom:10px;" id="deliveryAddressWrap">
                <label>Delivery Address</label>
                <textarea name="delivery_address" id="deliveryAddressInput" rows="3"></textarea>
            </div>
            <div style="margin-bottom:10px;" id="courierTrackingWrap">
                <label>Courier Tracking ID</label>
                <input type="text" name="courier_tracking_id" id="courierTrackingInput" maxlength="120">
            </div>
            <div style="margin-bottom:10px;">
                <label>Issue Date</label>
                <input type="date" name="issue_date">
            </div>
            <div style="margin-bottom:10px;">
                <label>Expected Delivery Date</label>
                <input type="date" name="expected_delivery_date">
            </div>
            <div style="margin-bottom:10px;">
                <label>Refund Amount</label>
                <input type="number" step="0.01" min="0" name="refund_amount">
            </div>
            <div style="margin-bottom:10px;">
                <label>Refund Transaction Ref</label>
                <input type="text" name="refund_transaction_ref" maxlength="120">
            </div>
            <div style="margin-bottom:10px;">
                <label>Notes</label>
                <textarea name="notes" rows="3"></textarea>
            </div>
            <div style="margin-bottom:10px; border:1px dashed #f59e0b; border-radius:8px; padding:10px; background:#fffbeb;">
                <label style="display:flex; gap:8px; align-items:flex-start; margin-bottom:8px;">
                    <input type="checkbox" name="force_correction" id="forceCorrectionInput" value="1" style="margin-top:2px;">
                    <span style="font-size:13px; color:#92400e;">Force correction (admin emergency override)</span>
                </label>
                <div id="forceReasonWrap" style="display:none;">
                    <label>Force Correction Reason</label>
                    <textarea name="force_reason" id="forceReasonInput" rows="2" maxlength="1000" placeholder="Why correction is required after time window?"></textarea>
                </div>
            </div>
            <div class="row" style="justify-content:flex-end;">
                <div id="forfeitedLockMessage" style="display:none; margin-right:auto; font-size:12px; color:#991b1b;">This request is forfeited and locked for manual changes.</div>
                <button type="button" class="btn btn-secondary" id="closeModalBtn">Cancel</button>
                <button type="submit" class="btn" id="updateStatusBtn">Update</button>
            </div>
        </form>
    </div>
</div>

<script>
(function () {
    var modal = document.getElementById('statusModal');
    var closeBtn = document.getElementById('closeModalBtn');
    var form = document.getElementById('statusForm');
    var deliveryModeInput = document.getElementById('deliveryModeInput');
    var deliveryAddressWrap = document.getElementById('deliveryAddressWrap');
    var deliveryAddressInput = document.getElementById('deliveryAddressInput');
    var courierTrackingWrap = document.getElementById('courierTrackingWrap');
    var refundAmountInput = form.querySelector('input[name="refund_amount"]');
    var refundRefInput = form.querySelector('input[name="refund_transaction_ref"]');
    var statusSelect = form.querySelector('select[name="status"]');
    var updateStatusBtn = document.getElementById('updateStatusBtn');
    var forfeitedLockMessage = document.getElementById('forfeitedLockMessage');
    var forceCorrectionInput = document.getElementById('forceCorrectionInput');
    var forceReasonWrap = document.getElementById('forceReasonWrap');
    var forceReasonInput = document.getElementById('forceReasonInput');

    function syncDeliveryFields() {
        var mode = deliveryModeInput.value || 'courier';
        var isCourier = mode === 'courier';

        deliveryAddressWrap.style.display = isCourier ? 'block' : 'none';
        courierTrackingWrap.style.display = isCourier ? 'block' : 'none';
        deliveryAddressInput.required = isCourier;

        if (!isCourier) {
            deliveryAddressInput.value = '';
            var trackingInput = document.getElementById('courierTrackingInput');
            if (trackingInput) {
                trackingInput.value = '';
            }
        }
    }

    function syncForfeitedState(status) {
        var isForfeited = (status || '') === 'forfeited';

        statusSelect.disabled = isForfeited;
        deliveryModeInput.disabled = isForfeited;
        deliveryAddressInput.disabled = isForfeited;
        var trackingInput = document.getElementById('courierTrackingInput');
        if (trackingInput) {
            trackingInput.disabled = isForfeited;
        }

        var issueDateInput = form.querySelector('input[name="issue_date"]');
        var expectedDateInput = form.querySelector('input[name="expected_delivery_date"]');
        var notesInput = form.querySelector('textarea[name="notes"]');
        if (issueDateInput) issueDateInput.disabled = isForfeited;
        if (expectedDateInput) expectedDateInput.disabled = isForfeited;
        if (notesInput) notesInput.disabled = isForfeited;
        if (refundAmountInput) refundAmountInput.disabled = isForfeited;
        if (refundRefInput) refundRefInput.disabled = isForfeited;
        if (forceCorrectionInput) forceCorrectionInput.disabled = isForfeited;
        if (forceReasonInput) forceReasonInput.disabled = isForfeited;
        if (updateStatusBtn) updateStatusBtn.disabled = isForfeited;
        if (forfeitedLockMessage) forfeitedLockMessage.style.display = isForfeited ? 'block' : 'none';
    }

    function syncForceCorrectionFields() {
        var enabled = forceCorrectionInput && forceCorrectionInput.checked;
        if (forceReasonWrap) {
            forceReasonWrap.style.display = enabled ? 'block' : 'none';
        }
        if (forceReasonInput) {
            forceReasonInput.required = !!enabled;
            if (!enabled) {
                forceReasonInput.value = '';
            }
        }
    }

    deliveryModeInput.addEventListener('change', syncDeliveryFields);
    if (forceCorrectionInput) {
        forceCorrectionInput.addEventListener('change', syncForceCorrectionFields);
    }

    document.querySelectorAll('[data-open-status-modal="1"]').forEach(function (btn) {
        btn.addEventListener('click', function () {
            var id = btn.getAttribute('data-id');
            var status = btn.getAttribute('data-status') || 'pending';
            var deliveryMode = btn.getAttribute('data-delivery-mode') || 'courier';
            var deliveryAddress = btn.getAttribute('data-delivery-address') || '';
            var courierTrackingId = btn.getAttribute('data-courier-tracking-id') || '';
            form.action = '{{ route('admin.computer-module.requests.status', ['computerRequest' => 0]) }}'.replace('/0/status', '/' + id + '/status');
            form.querySelector('select[name="status"]').value = status;
            deliveryModeInput.value = deliveryMode;
            deliveryAddressInput.value = deliveryAddress;
            var trackingInput = document.getElementById('courierTrackingInput');
            if (trackingInput) {
                trackingInput.value = courierTrackingId;
            }
            if (forceCorrectionInput) {
                forceCorrectionInput.checked = false;
            }
            if (forceReasonInput) {
                forceReasonInput.value = '';
            }
            syncDeliveryFields();
            syncForceCorrectionFields();
            syncForfeitedState(status);
            modal.classList.add('open');
        });
    });

    closeBtn.addEventListener('click', function () {
        modal.classList.remove('open');
    });

    modal.addEventListener('click', function (e) {
        if (e.target === modal) {
            modal.classList.remove('open');
        }
    });

    syncDeliveryFields();
    syncForceCorrectionFields();
    syncForfeitedState('');
})();
</script>
</body>
</html>
