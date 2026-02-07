<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Student Dashboard</title>
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body { font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, Oxygen, Ubuntu, sans-serif; display: flex; min-height: 100vh; color: #1e293b; }
        :root {
            --bg: #f1f5f9;
            --surface: #ffffff;
            --border: #e2e8f0;
            --text: #0f172a;
            --muted: #64748b;
            --primary: #334155;
            --primary-2: #1e293b;
            --shadow: 0 1px 3px rgba(0,0,0,0.08);
            --radius: 10px;
        }
        .sidebar { width: 260px; background: #1e293b; color: #e2e8f0; padding: 1rem 0; flex-shrink: 0; }
        .sidebar a { color: #e2e8f0; text-decoration: none; display: block; padding: 0.5rem 1.25rem; font-size: 0.9rem; }
        .sidebar a:hover { background: #334155; }
        .sidebar .active { background: #334155; }
        .sidebar .logout-form { margin: 0.5rem 1.25rem 0; }
        .sidebar .btn-logout { width: 100%; text-align: left; background: transparent; color: #e2e8f0; border: none; cursor: pointer; padding: 0.5rem 0; font-size: 0.9rem; }
        .sidebar .btn-logout:hover { color: #fff; }

        .main { flex: 1; padding: 1.5rem 2rem; background: var(--bg); min-width: 0; overflow-x: hidden; }
        .dashboard-header { margin-bottom: 1.5rem; }
        .dashboard-header h1 { font-size: 1.5rem; font-weight: 800; color: var(--text); letter-spacing: -0.02em; }
        .dashboard-header p { font-size: 0.875rem; color: var(--muted); margin-top: 0.25rem; }

        .fee-alert-banner { display: flex; align-items: center; justify-content: space-between; flex-wrap: wrap; gap: 0.75rem; padding: 1rem 1.25rem; margin-bottom: 1.25rem; border-radius: 10px; font-size: 0.9375rem; font-weight: 600; background: #fef3c7; border: 1px solid #f59e0b; color: #92400e; }
        .fee-alert-banner.fee-alert-overdue { background: #fee2e2; border-color: #dc2626; color: #991b1b; }
        .fee-alert-banner.fee-alert-overdue .fee-alert-link { color: #b91c1c; }
        .fee-alert-banner.fee-alert-overdue .fee-alert-link:hover { color: #991b1b; }
        .fee-alert-banner .fee-alert-link { font-weight: 500; color: #b45309; text-decoration: underline; }
        .fee-alert-banner .fee-alert-link:hover { color: #92400e; }

        .stats-grid { display: grid; grid-template-columns: repeat(auto-fit, minmax(220px, 1fr)); gap: 1.25rem; margin-bottom: 1.5rem; }
        .stat-card { background: var(--surface); border-radius: var(--radius); padding: 1.25rem; box-shadow: var(--shadow); border: 1px solid var(--border); position: relative; overflow: hidden; transition: transform 0.2s, box-shadow 0.2s, border-color 0.2s; animation: fadeUp 0.35s ease both; }
        .stat-card::before { content: ""; position: absolute; inset: 0; background: linear-gradient(135deg, rgba(51,65,85,0.08), rgba(51,65,85,0)); opacity: 0; transition: opacity 0.2s; pointer-events: none; }
        .stat-card:hover { transform: translateY(-2px); box-shadow: 0 8px 24px rgba(15,23,42,0.08); border-color: #cbd5e1; }
        .stat-card:hover::before { opacity: 1; }
        .stat-head { display: flex; align-items: flex-start; justify-content: space-between; gap: 1rem; }
        .stat-icon { width: 38px; height: 38px; border-radius: 10px; display: grid; place-items: center; border: 1px solid rgba(226,232,240,1); background: rgba(241,245,249,0.9); color: var(--primary); flex-shrink: 0; }
        .stat-icon svg { width: 18px; height: 18px; }
        .stat-card .stat-label { font-size: 0.8125rem; font-weight: 500; color: #64748b; text-transform: uppercase; letter-spacing: 0.03em; margin-bottom: 0.5rem; }
        .stat-card .stat-value { font-size: 1.75rem; font-weight: 800; color: var(--text); letter-spacing: -0.02em; }
        .stat-card .stat-sub { margin-top: 0.35rem; font-size: 0.8125rem; color: var(--muted); }

        .table-card { background: var(--surface); border-radius: var(--radius); padding: 1.25rem; box-shadow: var(--shadow); border: 1px solid var(--border); overflow: hidden; margin-bottom: 1.25rem; transition: transform 0.2s, box-shadow 0.2s, border-color 0.2s; animation: fadeUp 0.35s ease both; }
        .table-card:hover { transform: translateY(-1px); box-shadow: 0 8px 24px rgba(15,23,42,0.06); border-color: #cbd5e1; }
        .table-card h3 { font-size: 0.9375rem; font-weight: 600; color: #334155; margin-bottom: 1rem; }

        .dashboard-section { margin-bottom: 1.25rem; }
        .dashboard-section .section-header { font-size: 0.9375rem; font-weight: 600; color: #334155; margin-bottom: 0.75rem; }
        .dashboard-section .section-content-inner { padding: 0; }

        .quick-nav-grid { display: grid; grid-template-columns: repeat(auto-fill, minmax(140px, 1fr)); gap: 0.75rem; }
        .quick-nav-card { background: #f8fafc; border: 1px solid #e2e8f0; border-radius: 10px; padding: 1rem; text-align: center; text-decoration: none; color: #1e293b; transition: transform 0.2s, border-color 0.2s, box-shadow 0.2s, background 0.2s; display: block; }
        .quick-nav-card:hover { transform: translateY(-2px); border-color: #cbd5e1; box-shadow: 0 8px 24px rgba(15,23,42,0.06); background: #fff; color: #1e293b; }
        .quick-nav-card .nav-icon { font-size: 1.5rem; margin-bottom: 0.35rem; opacity: 0.9; }
        .quick-nav-card .nav-label { font-size: 0.8125rem; font-weight: 500; }

        .learning-grid { display: grid; grid-template-columns: repeat(auto-fill, minmax(280px, 1fr)); gap: 1rem; }
        .learning-card { background: #fff; border: 1px solid #e2e8f0; border-radius: 12px; padding: 1.25rem; box-shadow: 0 1px 3px rgba(0,0,0,0.08); transition: transform 0.2s, box-shadow 0.2s, border-color 0.2s; }
        .learning-card:hover { transform: translateY(-2px); box-shadow: 0 12px 30px rgba(15,23,42,0.08); border-color: #cbd5e1; }
        .learning-card .course-name { font-weight: 600; color: #1e293b; margin-bottom: 0.5rem; }
        .learning-card .progress-wrap { margin-bottom: 0.5rem; }
        .learning-card .progress-bar { height: 6px; background: #e2e8f0; border-radius: 3px; overflow: hidden; }
        .learning-card .progress-fill { height: 100%; background: #334155; border-radius: 3px; transition: width 0.3s; width: 0%; position: relative; overflow: hidden; }
        .learning-card .progress-fill::after { content: ""; position: absolute; inset: 0; background: linear-gradient(90deg, rgba(255,255,255,0), rgba(255,255,255,0.25), rgba(255,255,255,0)); transform: translateX(-100%); animation: shimmer 1.8s ease-in-out infinite; opacity: 0.6; }
        @keyframes shimmer { 0% { transform: translateX(-100%); } 100% { transform: translateX(120%); } }
        .learning-card .progress-text { font-size: 0.75rem; color: #64748b; margin-top: 0.25rem; }
        .learning-card .meta { font-size: 0.8125rem; color: #64748b; margin-bottom: 0.75rem; }
        .learning-card .badge { display: inline-block; padding: 0.2rem 0.5rem; border-radius: 6px; font-size: 0.7rem; font-weight: 500; }
        .badge-active { background: #d1fae5; color: #065f46; }
        .badge-completed { background: #e0e7ff; color: #3730a3; }
        .badge-pending { background: #fef3c7; color: #92400e; }
        .btn { padding: 0.5rem 1rem; border-radius: 8px; font-size: 0.875rem; font-weight: 500; text-decoration: none; display: inline-block; border: none; cursor: pointer; transition: background 0.2s, color 0.2s; }
        .btn-sm { padding: 0.4rem 0.75rem; font-size: 0.8125rem; }
        .btn-primary { background: #334155; color: #fff; border: 1px solid #334155; }
        .btn-primary:hover { background: #1e293b; color: #fff; }
        .btn-outline { background: #fff; color: #334155; border: 1px solid #e2e8f0; }
        .btn-outline:hover { background: #f1f5f9; color: #1e293b; }

        @keyframes fadeUp {
            from { opacity: 0; transform: translateY(8px); }
            to { opacity: 1; transform: translateY(0); }
        }

        .fee-alert-card { background: #f8fafc; border: 1px solid #e2e8f0; border-radius: 8px; padding: 1.25rem; }
        .fee-alert-card .fee-row { display: flex; justify-content: space-between; align-items: center; margin-bottom: 0.5rem; font-size: 0.9375rem; }
        .fee-alert-card .fee-row .label { color: #64748b; }
        .fee-alert-card .fee-row .value { font-weight: 600; color: #1e293b; }
        .fee-alert-card .due-badge { display: inline-block; margin-top: 0.5rem; padding: 0.35rem 0.65rem; border-radius: 6px; font-size: 0.75rem; font-weight: 600; }
        .due-badge.overdue { background: #fee2e2; color: #991b1b; }
        .due-badge.today { background: #fed7aa; color: #9a3412; }
        .due-badge.warning { background: #fef3c7; color: #92400e; }
        .fee-alert-card .btn-wrap { margin-top: 1rem; }

        .alerts-wrap { display: flex; flex-wrap: wrap; gap: 0.5rem; }
        .alert-badge { display: inline-block; padding: 0.4rem 0.75rem; border-radius: 8px; font-size: 0.8125rem; font-weight: 500; background: #f1f5f9; color: #64748b; }

        .perf-grid { display: grid; grid-template-columns: repeat(2, 1fr); gap: 0.75rem; }
        @media (min-width: 480px) { .perf-grid { grid-template-columns: repeat(3, 1fr); } }
        .perf-item { background: #f8fafc; border-radius: 8px; padding: 1rem; text-align: center; border: 1px solid #e2e8f0; }
        .perf-item .perf-value { font-size: 1.5rem; font-weight: 700; color: #334155; }
        .perf-item .perf-label { font-size: 0.75rem; color: #64748b; margin-top: 0.25rem; }

        .activity-list { list-style: none; }
        .activity-list li { display: flex; align-items: flex-start; gap: 0.75rem; padding: 0.65rem 0; border-bottom: 1px solid #f1f5f9; font-size: 0.875rem; }
        .activity-list li:last-child { border-bottom: none; }
        .activity-list .dot { width: 8px; height: 8px; border-radius: 50%; background: #334155; flex-shrink: 0; margin-top: 0.4rem; }
        .activity-list .text { color: #1e293b; }
        .activity-list .date { color: #64748b; font-size: 0.75rem; margin-top: 0.15rem; }
        .empty-state { color: #64748b; font-size: 0.875rem; padding: 1rem 0; text-align: center; }
        .mt-1 { margin-top: 0.5rem; }
    </style>
</head>
<body>
    <nav class="sidebar">
        <a href="{{ route('student.dashboard') }}" class="{{ request()->routeIs('student.dashboard') ? 'active' : '' }}">Dashboard</a>
        <a href="{{ route('student.courses.index') }}" class="{{ request()->routeIs('student.courses.*') ? 'active' : '' }}">My Courses</a>
        <a href="{{ route('student.fees.index') }}" class="{{ request()->routeIs('student.fees.*') ? 'active' : '' }}">My Fees</a>
        <form method="POST" action="{{ route('logout') }}" class="logout-form">
            @csrf
            <button type="submit" class="btn-logout">Logout</button>
        </form>
    </nav>

    <main class="main">
        <div class="dashboard-header">
            <h1>Student Dashboard</h1>
            <p>Welcome, {{ auth()->user()->name ?? 'Student' }}</p>
        </div>

        @if(!empty($feeAlert))
        <div class="fee-alert-banner {{ str_contains($feeAlert, 'overdue') ? 'fee-alert-overdue' : '' }}" role="alert">
            {{ $feeAlert }}
            <a href="{{ route('student.fees.index') }}" class="fee-alert-link">My Fees</a>
        </div>
        @endif

        <div class="stats-grid">
            <div class="stat-card">
                <div class="stat-head">
                    <div>
                        <div class="stat-label">Enrolled Courses</div>
                        <div class="stat-value">{{ number_format($enrolledCoursesCount ?? 0) }}</div>
                    </div>
                    <div class="stat-icon" aria-hidden="true">
                        <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M4 19.5A2.5 2.5 0 0 1 6.5 17H20"/><path d="M6.5 2H20v20H6.5A2.5 2.5 0 0 1 4 19.5v-15A2.5 2.5 0 0 1 6.5 2Z"/></svg>
                    </div>
                </div>
                <div class="stat-sub">Active enrollments</div>
            </div>
            <div class="stat-card">
                <div class="stat-head">
                    <div>
                        <div class="stat-label">Total Fee</div>
                        <div class="stat-value">₹{{ number_format($totalFee ?? 0, 2) }}</div>
                    </div>
                    <div class="stat-icon" aria-hidden="true">
                        <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M12 1v22"/><path d="M17 5H9.5a3.5 3.5 0 0 0 0 7H14a3.5 3.5 0 0 1 0 7H6"/></svg>
                    </div>
                </div>
                <div class="stat-sub">Across all courses</div>
            </div>
            <div class="stat-card">
                <div class="stat-head">
                    <div>
                        <div class="stat-label">Paid</div>
                        <div class="stat-value">₹{{ number_format($paidAmount ?? 0, 2) }}</div>
                    </div>
                    <div class="stat-icon" aria-hidden="true">
                        <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M20 7 10 17l-5-5"/></svg>
                    </div>
                </div>
                <div class="stat-sub">Installments paid</div>
            </div>
            <div class="stat-card">
                <div class="stat-head">
                    <div>
                        <div class="stat-label">Pending</div>
                        <div class="stat-value">₹{{ number_format($dueAmount ?? 0, 2) }}</div>
                    </div>
                    <div class="stat-icon" aria-hidden="true">
                        <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="10"/><path d="M12 6v6l4 2"/></svg>
                    </div>
                </div>
                <div class="stat-sub">Remaining balance</div>
            </div>
        </div>

        <div class="table-card">
            <h3>Quick access</h3>
            <div class="quick-nav-grid">
                <a href="{{ route('student.courses.index') }}" class="quick-nav-card"><span class="nav-icon">📚</span><span class="nav-label">My Courses</span></a>
                <a href="{{ route('student.fees.index') }}" class="quick-nav-card"><span class="nav-icon">💰</span><span class="nav-label">My Fees</span></a>
            </div>
        </div>

        <div class="table-card">
            <h3>My Learning</h3>
            @if($courses && $courses->count() > 0)
                <div class="learning-grid">
                    @foreach($courses as $enrollment)
                        <div class="learning-card">
                            <div class="course-name">{{ $enrollment->course?->title ?? '—' }}</div>
                            <div class="progress-wrap">
                                <div class="progress-bar"><div class="progress-fill" style="width: 0%;"></div></div>
                                <div class="progress-text">Progress: —</div>
                            </div>
                            <div class="meta">
                                Status: <span class="badge badge-{{ ($enrollment->status ?? 'active') === 'active' ? 'active' : (($enrollment->status ?? '') === 'completed' ? 'completed' : 'pending') }}">{{ ucfirst($enrollment->status ?? 'Active') }}</span><br>
                                Next class / activity: —
                            </div>
                            <a href="{{ route('student.courses.show', $enrollment->course_id) }}" class="btn btn-primary btn-sm">Go to Course</a>
                            <div class="fee-details-toggle mt-1" data-fee-accordion>
                                <button type="button" class="btn btn-outline btn-sm fee-toggle-btn" data-fee-toggle aria-expanded="false">View Fee Details</button>
                                <div class="fee-details-content" hidden>
                                    @php $fee = $enrollment->studentFee; @endphp
                                    @if($fee)
                                        <div class="fee-alert-card mt-1">
                                            <div class="fee-row"><span class="label">Total</span><span class="value">₹{{ number_format($fee->total_fee ?? 0, 2) }}</span></div>
                                            @php $paid = (float) $fee->installments->where('status', 'paid')->sum('amount'); $pending = max(0, ($fee->total_fee ?? 0) - $paid); @endphp
                                            <div class="fee-row"><span class="label">Paid</span><span class="value">₹{{ number_format($paid, 2) }}</span></div>
                                            <div class="fee-row"><span class="label">Pending</span><span class="value">₹{{ number_format($pending, 2) }}</span></div>
                                            @if($fee->installments->isNotEmpty())
                                                <div style="margin-top: 0.5rem; font-size: 0.8125rem; color: #64748b;">Installments:</div>
                                                <ul style="list-style: none; padding: 0; margin: 0.25rem 0 0; font-size: 0.8125rem;">
                                                    @foreach($fee->installments->sortBy('due_date') as $inst)
                                                        <li>{{ $inst->due_date ? $inst->due_date->format('d M Y') : '—' }} — ₹{{ number_format($inst->amount ?? 0, 2) }} ({{ $inst->status ?? 'pending' }})</li>
                                                    @endforeach
                                                </ul>
                                            @endif
                                            <div class="btn-wrap mt-1"><a href="{{ route('student.fees.index') }}" class="btn btn-primary btn-sm">Pay on My Fees</a></div>
                                        </div>
                                    @else
                                        <p class="empty-state mt-1">No fee assigned for this course.</p>
                                    @endif
                                </div>
                            </div>
                        </div>
                    @endforeach
                </div>
            @else
                <p class="empty-state">No courses enrolled. <a href="{{ route('student.courses.index') }}">Browse courses</a></p>
            @endif
        </div>

        <div class="table-card">
            <h3>Upcoming alerts</h3>
            <div class="alerts-wrap">
                <span class="alert-badge">Next exam: —</span>
                <span class="alert-badge">Assignment due: —</span>
                <span class="alert-badge">Live class: —</span>
            </div>
        </div>

        <div class="table-card">
            <h3>Fee summary</h3>
            <div class="fee-alert-card">
                <div class="fee-row"><span class="label">Total pending</span><span class="value">₹{{ number_format($dueAmount ?? 0, 2) }}</span></div>
                @php
                    $nextPayableAmount = null;
                    $nextDueDays = null;
                    $nextDueLabel = null;
                    $earliest = null;
                    foreach ($courses ?? [] as $enrollment) {
                        $fee = $enrollment->studentFee;
                        if (!$fee) continue;
                        $next = $fee->installments->where('status', 'pending')->sortBy('due_date')->first();
                        if ($next && $next->due_date && ($earliest === null || $next->due_date->lt($earliest->due_date))) {
                            $earliest = $next;
                        }
                    }
                    if ($earliest) {
                        $nextPayableAmount = (float)($earliest->amount ?? 0);
                        $nextDueDays = \Carbon\Carbon::today()->startOfDay()->diffInDays($earliest->due_date->startOfDay(), false);
                        if ($nextDueDays < 0) $nextDueLabel = 'Overdue';
                        elseif ($nextDueDays == 0) $nextDueLabel = 'Due today';
                        else $nextDueLabel = 'Next due in ' . $nextDueDays . ' ' . ($nextDueDays === 1 ? 'day' : 'days');
                    }
                @endphp
                <div class="fee-row"><span class="label">Next payable</span><span class="value">@if($nextPayableAmount !== null)₹{{ number_format($nextPayableAmount, 2) }}@else—@endif</span></div>
                @if($nextDueLabel)
                    <span class="due-badge {{ $nextDueDays < 0 ? 'overdue' : ($nextDueDays == 0 ? 'today' : 'warning') }}">{{ $nextDueLabel }}</span>
                @endif
                <div class="btn-wrap"><a href="{{ route('student.fees.index') }}" class="btn btn-primary">My Fees (payments)</a></div>
            </div>
        </div>

        <div class="table-card">
            <h3>Performance snapshot</h3>
            <div class="perf-grid">
                <div class="perf-item"><div class="perf-value">—</div><div class="perf-label">Average score</div></div>
                <div class="perf-item"><div class="perf-value">—</div><div class="perf-label">Tests taken</div></div>
                <div class="perf-item"><div class="perf-value">—</div><div class="perf-label">Assignments pending</div></div>
            </div>
        </div>

        <div class="table-card">
            <h3>Recent activity</h3>
            <ul class="activity-list">
                @forelse($recentPayments ?? [] as $item)
                    <li>
                        <span class="dot"></span>
                        <div>
                            <div class="text">Payment done — ₹{{ number_format($item->amount ?? 0, 2) }}</div>
                            <div class="date">{{ $item->paid_at ? $item->paid_at->format('d M Y') : '—' }}</div>
                        </div>
                    </li>
                @empty
                    <li><span class="dot"></span><div class="text empty-state">No recent activity</div></li>
                @endforelse
            </ul>
        </div>
    </main>

    <script>
    (function() {
        document.addEventListener('click', function(e) {
            var feeBtn = e.target.closest('[data-fee-toggle]');
            if (feeBtn) {
                var wrap = feeBtn.closest('[data-fee-accordion]');
                var content = wrap && wrap.querySelector('.fee-details-content');
                if (content) {
                    var open = content.hidden;
                    content.hidden = !open;
                    feeBtn.setAttribute('aria-expanded', open);
                    feeBtn.textContent = open ? 'Hide Fee Details' : 'View Fee Details';
                }
            }
        });
    })();
    </script>
</body>
</html>
