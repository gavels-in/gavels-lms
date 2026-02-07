<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>My Fees - Student Dashboard</title>
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        :root {
            --bg: #f1f5f9;
            --surface: #ffffff;
            --border: #e2e8f0;
            --text: #0f172a;
            --muted: #64748b;
            --primary: #334155;
            --primary-2: #1e293b;
            --shadow: 0 1px 3px rgba(0,0,0,0.08);
            --radius: 12px;
        }
        body { font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, Oxygen, Ubuntu, sans-serif; background: var(--bg); color: #1e293b; }
        .header { background: rgba(255,255,255,0.8); backdrop-filter: blur(10px); padding: 1rem 2rem; border-bottom: 1px solid var(--border); position: sticky; top: 0; z-index: 10; }
        .header-inner { max-width: 1200px; margin: 0 auto; display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 0.75rem; }
        .title-wrap { display: flex; flex-direction: column; gap: 0.1rem; }
        .header h1 { font-size: 1.15rem; font-weight: 800; color: var(--text); letter-spacing: -0.02em; }
        .header .subtitle { font-size: 0.8125rem; color: var(--muted); }

        .btn { padding: 0.55rem 1rem; border-radius: 10px; font-size: 0.875rem; font-weight: 600; text-decoration: none; display: inline-flex; align-items: center; gap: 0.5rem; border: none; cursor: pointer; transition: transform 0.2s, box-shadow 0.2s, background 0.2s, border-color 0.2s, color 0.2s; }
        .btn:active { transform: translateY(0); }
        .btn-primary { background: var(--primary); color: #fff; border: 1px solid var(--primary); box-shadow: 0 6px 18px rgba(51,65,85,0.18); }
        .btn-primary:hover { background: var(--primary-2); border-color: var(--primary-2); box-shadow: 0 10px 26px rgba(15,23,42,0.18); transform: translateY(-1px); }
        .btn-outline { background: #fff; color: #475569; border: 1px solid var(--border); }
        .btn-outline:hover { background: #f8fafc; border-color: #cbd5e1; transform: translateY(-1px); }

        .main { max-width: 1200px; margin: 0 auto; padding: 1.5rem 2rem 2.25rem; }
        .page-intro { font-size: 0.875rem; color: var(--muted); margin-bottom: 1rem; }

        .alert { padding: 0.85rem 1rem; border-radius: 12px; margin-bottom: 1rem; font-size: 0.875rem; border: 1px solid transparent; box-shadow: var(--shadow); background: #fff; }
        .alert-success { border-color: #86efac; background: #ecfdf5; color: #065f46; }
        .alert-error { border-color: #fca5a5; background: #fef2f2; color: #991b1b; }

        .card { background: var(--surface); border-radius: var(--radius); padding: 1.25rem; box-shadow: var(--shadow); border: 1px solid var(--border); margin-bottom: 1.25rem; overflow: hidden; transition: transform 0.2s, box-shadow 0.2s, border-color 0.2s; animation: fadeUp 0.35s ease both; }
        .card:hover { transform: translateY(-1px); box-shadow: 0 10px 26px rgba(15,23,42,0.06); border-color: #cbd5e1; }
        .card h2 { font-size: 1rem; font-weight: 800; color: var(--text); margin-bottom: 0.75rem; letter-spacing: -0.01em; }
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

        .empty-state { color: var(--muted); font-size: 0.875rem; padding: 1.5rem; text-align: center; }

        @keyframes fadeUp {
            from { opacity: 0; transform: translateY(8px); }
            to { opacity: 1; transform: translateY(0); }
        }

        @media (max-width: 640px) {
            .header { padding: 0.85rem 1rem; }
            .main { padding: 1rem 1rem 1.75rem; }
            .btn { width: 100%; justify-content: center; }
        }
    </style>
</head>
<body>
    <header class="header">
        <div class="header-inner">
            <div class="title-wrap">
                <h1>My Fees</h1>
                <div class="subtitle">View course-wise fee and installments</div>
            </div>
            <a href="{{ route('student.dashboard') }}" class="btn btn-outline">Back to Dashboard</a>
        </div>
    </header>

    <main class="main">
        <p class="page-intro">Fees for each enrolled course are listed below. Late fee (if applicable) applies at payment time only.</p>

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
                </div>
                @if($fee)
                @php
                    $paid = (float) $fee->installments->where('status', 'paid')->sum('amount');
                    $total = (float) $fee->total_fee;
                    $pending = max(0, $total - $paid);
                    if ($pending <= 0.00001) {
                        $statusLabel = 'completed';
                    } elseif ($paid > 0 && $pending > 0) {
                        $statusLabel = 'active';
                    } else {
                        $statusLabel = 'pending';
                    }
                @endphp
                <div class="card-summary">
                    <div class="summary-item"><span>Total course fee</span><strong>₹{{ number_format($total, 2) }}</strong></div>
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
                            @foreach($fee->installments as $inst)
                            <tr>
                                <td>{{ $inst->installment_no }}</td>
                                <td>{{ $inst->due_date ? $inst->due_date->format('d M Y') : '—' }}</td>
                                <td>₹{{ number_format($inst->amount ?? 0, 2) }}</td>
                                <td>
                                    <span class="badge badge-{{ $inst->status === 'paid' ? 'paid' : 'pending' }}">{{ ucfirst($inst->status) }}</span>
                                </td>
                                <td>
                                    @if($inst->status === 'pending')
                                    <a href="{{ route('student.pay', $inst) }}" class="btn btn-primary">Pay Now</a>
                                    @else
                                    —
                                    @endif
                                </td>
                            </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
                @else
                <p style="color: #64748b; font-size: 0.875rem;">Fee not assigned for this course yet.</p>
                @endif
            </section>
            @endforeach
        @else
            <div class="card">
                <p class="empty-state">No courses enrolled.</p>
            </div>
        @endif
    </main>
</body>
</html>
