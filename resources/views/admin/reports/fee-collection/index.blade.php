@extends('admin.layouts.app')

@section('title', 'Fee Collection Report')

@section('content')
    <div class="container">
        <div class="card" style="margin-bottom: 1rem;">
            <div class="card-body">
                <div style="display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 1rem;">
                    <h2 style="margin: 0;">Fee Collection Report</h2>

                    <form method="GET" action="{{ route('admin.reports.fee-collection.index') }}" style="display:flex; flex-wrap: wrap; gap:0.75rem; align-items:end;">
                        <div>
                            <label style="display:block; font-size:0.82rem; margin-bottom:0.3rem; color:#475569;">Filter by Admission Session</label>
                            <select class="form-control" name="admission_session_id" style="min-width: 180px;">
                                <option value="">All sessions</option>
                                @foreach(($admissionSessions ?? collect()) as $session)
                                    <option value="{{ (int) $session->id }}" @selected((int) ($selectedSessionId ?? 0) === (int) $session->id)>
                                        {{ $session->session_name }}{{ $session->is_active ? '' : ' (Inactive)' }}
                                    </option>
                                @endforeach
                            </select>
                        </div>
                        <div style="display:flex; gap:0.5rem;">
                            <button type="submit" class="btn btn-primary">Apply</button>
                            <a href="{{ route('admin.reports.fee-collection.index') }}" class="btn" style="background:#475569; color: white;">Reset</a>
                        </div>
                    </form>
                </div>
            </div>
        </div>

        <div class="card" style="margin-bottom: 1rem;">
            <div class="card-body" style="display:grid; grid-template-columns:repeat(auto-fit,minmax(230px,1fr)); gap:0.75rem;">
                <div class="text-center" style="padding:0.75rem; border:1px solid #e2e8f0; border-radius:10px; background:#f8fafc;">
                    <div style="font-size:0.76rem; color:#64748b;">Total Collection</div>
                    <div style="font-size:1rem; font-weight:700; color:#0f172a;">₹{{ number_format((float) ($collectionSummary['total'] ?? 0), 2) }}</div>
                </div>
                <div class="text-center" style="padding:0.75rem; border:1px solid #e2e8f0; border-radius:10px; background:#f8fafc;">
                    <div style="font-size:0.76rem; color:#64748b;">Razorpay Collection</div>
                    <div style="font-size:1rem; font-weight:700; color:#0f172a;">₹{{ number_format((float) ($collectionSummary['razorpay'] ?? 0), 2) }}</div>
                </div>
                <div class="text-center" style="padding:0.75rem; border:1px solid #e2e8f0; border-radius:10px; background:#f8fafc;">
                    <div style="font-size:0.76rem; color:#64748b;">Manual Collection</div>
                    <div style="font-size:1rem; font-weight:700; color:#0f172a;">₹{{ number_format((float) ($collectionSummary['manual'] ?? 0), 2) }}</div>
                </div>
                <div class="text-center" style="padding:0.75rem; border:1px solid #e2e8f0; border-radius:10px; background:#f8fafc;">
                    <div style="font-size:0.76rem; color:#64748b;">Exam Collection</div>
                    <div style="font-size:1rem; font-weight:700; color:#0f172a;">₹{{ number_format((float) ($collectionSummary['exam'] ?? 0), 2) }}</div>
                </div>
            </div>
        </div>

        <div class="card">
            <div class="card-body">
                <div style="overflow:auto;">
                    <table class="table">
                        <thead>
                            <tr>
                                <th class="text-center">Txn ID</th>
                                <th class="text-center">Student ID</th>
                                <th class="text-center">Module</th>
                                <th class="text-center">Source</th>
                                <th class="text-center">Direction</th>
                                <th class="text-center">Amount</th>
                                <th class="text-center">Paid At</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse($transactions as $txn)
                                <tr class="text-center">
                                    <td>{{ (string) ($txn->txn_id ?? '-') }}</td>
                                    <td>{{ (int) ($txn->student_id ?? 0) ?: '-' }}</td>
                                    <td>{{ ucfirst((string) ($txn->module ?? '-')) }}</td>
                                    <td>{{ ucfirst((string) ($txn->source ?? '-')) }}</td>
                                    <td>{{ ucfirst((string) ($txn->direction ?? '-')) }}</td>
                                    <td>₹{{ number_format((float) ($txn->amount ?? 0), 2) }}</td>
                                    <td>{{ $txn->paid_at ? \Carbon\Carbon::parse($txn->paid_at)->format('d M Y h:i A') : '-' }}</td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="7" class="text-center">No successful transactions found for selected filter.</td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>

                <div class="text-center" style="margin-top:0.85rem; display: flex; justify-content: center;">
                    {{ $transactions->links() }}
                </div>
            </div>
        </div>
    </div>
@endsection
