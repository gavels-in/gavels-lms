<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Dashboard</title>
    <script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.1/dist/chart.umd.min.js"></script>
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body { font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, Oxygen, Ubuntu, sans-serif; display: flex; min-height: 100vh; color: #1e293b; }
        .sidebar { width: 260px; background: #1e293b; color: #e2e8f0; padding: 1rem 0; flex-shrink: 0; }
        .sidebar a { color: #e2e8f0; text-decoration: none; display: block; padding: 0.5rem 1.25rem; font-size: 0.9rem; }
        .sidebar a:hover { background: #334155; }
        .sidebar .menu-label { padding: 0.6rem 1.25rem; font-size: 0.75rem; font-weight: 600; text-transform: uppercase; letter-spacing: 0.05em; color: #94a3b8; }
        .sidebar .menu-item { padding-left: 1.75rem; }
        .sidebar .active { background: #334155; }
        .sidebar .menu-group { border: none; }
        .sidebar .menu-group summary { padding: 0.5rem 1.25rem; font-size: 0.9rem; cursor: pointer; list-style: none; color: #e2e8f0; display: flex; align-items: center; justify-content: space-between; }
        .sidebar .menu-group summary:hover { background: #334155; }
        .sidebar .menu-group summary::-webkit-details-marker { display: none; }
        .sidebar .menu-group summary::after { content: '\25BC'; font-size: 0.65rem; transition: transform 0.2s; }
        .sidebar .menu-group[open] summary::after { transform: rotate(-90deg); }
        .sidebar .menu-group .menu-group-inner { padding: 0; }
        .sidebar .logout-form { margin: 0.5rem 1.25rem 0; }
        .sidebar .btn-logout { width: 100%; text-align: left; background: transparent; color: #e2e8f0; border: none; cursor: pointer; padding: 0.5rem 0; font-size: 0.9rem; }
        .sidebar .btn-logout:hover { color: #fff; }

        .main { flex: 1; padding: 1.5rem 2rem; background: #f1f5f9; min-width: 0; overflow-x: hidden; }
        .dashboard-header { margin-bottom: 1.5rem; }
        .dashboard-header h1 { font-size: 1.5rem; font-weight: 700; color: #0f172a; }
        .dashboard-header p { font-size: 0.875rem; color: #64748b; margin-top: 0.25rem; }

        .stats-grid { display: grid; grid-template-columns: repeat(auto-fit, minmax(220px, 1fr)); gap: 1.25rem; margin-bottom: 1.5rem; }
        .stat-card { background: #fff; border-radius: 10px; padding: 1.25rem; box-shadow: 0 1px 3px rgba(0,0,0,0.08); border: 1px solid #e2e8f0; }
        .stat-card .stat-label { font-size: 0.8125rem; font-weight: 500; color: #64748b; text-transform: uppercase; letter-spacing: 0.03em; margin-bottom: 0.5rem; }
        .stat-card .stat-value { font-size: 1.75rem; font-weight: 700; color: #0f172a; }

        .charts-row { display: grid; grid-template-columns: 2fr 1fr; gap: 1.25rem; margin-bottom: 1.5rem; }
        @media (max-width: 900px) { .charts-row { grid-template-columns: 1fr; } }
        .chart-card { background: #fff; border-radius: 10px; padding: 1.25rem; box-shadow: 0 1px 3px rgba(0,0,0,0.08); border: 1px solid #e2e8f0; }
        .chart-card h3 { font-size: 0.9375rem; font-weight: 600; color: #334155; margin-bottom: 1rem; }
        .chart-wrap { position: relative; height: 260px; }

        .tables-row { display: grid; grid-template-columns: repeat(3, 1fr); gap: 1.25rem; margin-bottom: 1.5rem; }
        @media (max-width: 1100px) { .tables-row { grid-template-columns: 1fr; } }
        .table-card { background: #fff; border-radius: 10px; padding: 1.25rem; box-shadow: 0 1px 3px rgba(0,0,0,0.08); border: 1px solid #e2e8f0; overflow: hidden; }
        .table-card h3 { font-size: 0.9375rem; font-weight: 600; color: #334155; margin-bottom: 1rem; }
        .dashboard-table { width: 100%; border-collapse: collapse; font-size: 0.8125rem; }
        .dashboard-table th { text-align: left; padding: 0.5rem 0; color: #64748b; font-weight: 500; border-bottom: 1px solid #e2e8f0; }
        .dashboard-table td { padding: 0.6rem 0; border-bottom: 1px solid #f1f5f9; color: #334155; }
        .dashboard-table tr:last-child td { border-bottom: none; }
    </style>
</head>
<body>
    <nav class="sidebar">
        @if(auth()->user()->role === 'admin')
        <a href="{{ route('admin.dashboard') }}" class="{{ request()->routeIs('admin.dashboard') ? 'active' : '' }}">Dashboard</a>
        <details class="menu-group" {{ request()->routeIs('admin.panchayats.*') ? 'open' : '' }} data-accordion-group>
            <summary>Panchayat</summary>
            <div class="menu-group-inner">
                <a href="{{ route('admin.panchayats.index') }}" class="menu-item {{ request()->routeIs('admin.panchayats.*') ? 'active' : '' }}">Panchayat List</a>
            </div>
        </details>
        <details class="menu-group" {{ request()->routeIs('admin.students.*') ? 'open' : '' }} data-accordion-group>
            <summary>Students</summary>
            <div class="menu-group-inner">
                <a href="{{ route('admin.students.index') }}" class="menu-item {{ request()->routeIs('admin.students.*') ? 'active' : '' }}">All Students</a>
                <a href="{{ route('admin.students.create') }}" class="menu-item">Add Student</a>
                <a href="{{ route('admin.students.index') }}" class="menu-item">Assign Course</a>
            </div>
        </details>
        <details class="menu-group" {{ request()->routeIs('admin.courses.*') ? 'open' : '' }} data-accordion-group>
            <summary>Courses</summary>
            <div class="menu-group-inner">
                <a href="{{ route('admin.courses.index') }}" class="menu-item {{ request()->routeIs('admin.courses.*') ? 'active' : '' }}">All Courses</a>
                <a href="{{ route('admin.courses.index') }}" class="menu-item">Lessons</a>
            </div>
        </details>
        <details class="menu-group" {{ request()->routeIs('admin.enrollments.*') ? 'open' : '' }} data-accordion-group>
            <summary>Enrollments</summary>
            <div class="menu-group-inner">
                <a href="{{ route('admin.enrollments.index') }}" class="menu-item {{ request()->routeIs('admin.enrollments.*') ? 'active' : '' }}">Enrollments</a>
            </div>
        </details>
        <details class="menu-group" {{ request()->routeIs('admin.fees.*') || request()->routeIs('admin.student-fees.*') || request()->routeIs('admin.late-fee-rules.*') ? 'open' : '' }} data-accordion-group>
            <summary>Fees &amp; Payments</summary>
            <div class="menu-group-inner">
                <a href="{{ route('admin.fees.index') }}" class="menu-item {{ request()->routeIs('admin.fees.*') ? 'active' : '' }}">Fee Structure</a>
                <a href="{{ route('admin.student-fees.index') }}" class="menu-item {{ request()->routeIs('admin.student-fees.*') ? 'active' : '' }}">Student Fees / Installments</a>
                <a href="{{ route('admin.late-fee-rules.index') }}" class="menu-item {{ request()->routeIs('admin.late-fee-rules.*') ? 'active' : '' }}">Late Fee Rules</a>
                <a href="{{ route('admin.student-fees.index') }}" class="menu-item">Payments</a>
            </div>
        </details>
        <details class="menu-group" data-accordion-group>
            <summary>Reports</summary>
            <div class="menu-group-inner">
                <a href="#" class="menu-item">Student Report</a>
                <a href="#" class="menu-item">Fee Collection Report</a>
                <a href="#" class="menu-item">Pending Fee Report</a>
            </div>
        </details>
        <details class="menu-group" data-accordion-group>
            <summary>Content</summary>
            <div class="menu-group-inner">
                <a href="#" class="menu-item">Live Classes</a>
                <a href="#" class="menu-item">Notes</a>
                <a href="#" class="menu-item">Tests</a>
            </div>
        </details>
        <div class="menu-label">Settings</div>
        <a href="#" class="menu-item">Admin Profile</a>
        <a href="{{ route('admin.users.index') }}" class="menu-item {{ request()->routeIs('admin.users.*') ? 'active' : '' }}">Users</a>
        <a href="{{ route('admin.razorpay.settings') }}" class="menu-item {{ request()->routeIs('admin.razorpay.*') ? 'active' : '' }}">Razorpay</a>
        @elseif(auth()->user()->role === 'super_admin')
        <a href="{{ route('super-admin.dashboard') }}" class="{{ request()->routeIs('super-admin.dashboard') ? 'active' : '' }}">Dashboard</a>
        <div class="menu-label">Admin Management</div>
        <a href="{{ route('super-admin.admins.index') }}" class="menu-item {{ request()->routeIs('super-admin.admins.*') ? 'active' : '' }}">Admin Management</a>
        <a href="#" class="menu-item">Admin Lock / Unlock</a>
        <a href="{{ route('admin.dashboard') }}" class="menu-item">View Admin Dashboard</a>
        <a href="#" class="menu-item">Audit Logs</a>
        @endif
        <form method="POST" action="{{ route('logout') }}" class="logout-form">
            @csrf
            <button type="submit" class="btn-logout">Logout</button>
        </form>
    </nav>

    <main class="main">
        <div class="dashboard-header">
            <h1>Admin Dashboard</h1>
            <p>Welcome, {{ auth()->user()->name }}</p>
        </div>

        <div class="stats-grid">
            <div class="stat-card">
                <div class="stat-label">Total Students</div>
                <div class="stat-value">{{ number_format($totalStudents ?? 0) }}</div>
            </div>
            <div class="stat-card">
                <div class="stat-label">Active Courses</div>
                <div class="stat-value">{{ number_format($activeCourses ?? 0) }}</div>
            </div>
            <div class="stat-card">
                <div class="stat-label">Total Fee Collected</div>
                <div class="stat-value">₹{{ number_format($totalFeeCollected ?? 0) }}</div>
            </div>
            <div class="stat-card">
                <div class="stat-label">Pending Fee</div>
                <div class="stat-value">₹{{ number_format($pendingFee ?? 0) }}</div>
            </div>
        </div>

        <div class="charts-row">
            <div class="chart-card">
                <h3>Fee &amp; Student Trend</h3>
                <div class="chart-wrap">
                    <canvas id="trendChart"></canvas>
                </div>
            </div>
            <div class="chart-card">
                <h3>Course Enrollments</h3>
                <div class="chart-wrap">
                    <canvas id="categoryChart"></canvas>
                </div>
            </div>
        </div>

        <div class="tables-row">
            <div class="table-card">
                <h3>Top Courses</h3>
                <table class="dashboard-table">
                    <thead>
                        <tr><th>Course</th><th>Enrolled</th></tr>
                    </thead>
                    <tbody>
                        @forelse(($topCourses ?? []) as $row)
                        <tr><td>{{ $row['course_title'] ?? '—' }}</td><td>{{ $row['total'] ?? 0 }}</td></tr>
                        @empty
                        <tr><td colspan="2">No data</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            <div class="table-card">
                <h3>Recent Payments</h3>
                <table class="dashboard-table">
                    <thead>
                        <tr><th>Student</th><th>Amount</th><th>Date</th></tr>
                    </thead>
                    <tbody>
                        @forelse(($recentPayments ?? []) as $p)
                        <tr><td>{{ $p->user_name ?? '—' }}</td><td>₹{{ number_format($p->amount ?? 0, 2) }}</td><td>{{ $p->paid_at ? \Carbon\Carbon::parse($p->paid_at)->format('d M') : '—' }}</td></tr>
                        @empty
                        <tr><td colspan="3">No data</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            <div class="table-card">
                <h3>Recent Students</h3>
                <table class="dashboard-table">
                    <thead>
                        <tr><th>Name</th><th>Joined</th></tr>
                    </thead>
                    <tbody>
                        @forelse(($recentStudents ?? []) as $s)
                        <tr><td>{{ $s->name ?? '—' }}</td><td>{{ $s->created_at ? \Carbon\Carbon::parse($s->created_at)->format('d M Y') : '—' }}</td></tr>
                        @empty
                        <tr><td colspan="2">No data</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </main>

    <script>
    (function() {
        var groups = document.querySelectorAll('.sidebar [data-accordion-group]');
        groups.forEach(function(group) {
            group.addEventListener('toggle', function() {
                if (group.open) {
                    groups.forEach(function(g) { if (g !== group) g.open = false; });
                }
            });
        });
    })();
    </script>
    <script>
    (function() {
        if (typeof Chart === 'undefined') return;
        var chartsData = @json($chartsData ?? []);
        var monthLabels = chartsData.month_labels || [];
        var studentsData = chartsData.students_per_month || [0,0,0,0,0,0];
        var paymentsData = chartsData.payments_per_month || [0,0,0,0,0,0];
        var enrollments = chartsData.enrollments_per_course || { labels: [], data: [] };
        var catLabels = enrollments.labels || [];
        var catData = enrollments.data || [];

        var trendCtx = document.getElementById('trendChart');
        if (trendCtx) {
            new Chart(trendCtx, {
                type: 'line',
                data: {
                    labels: monthLabels,
                    datasets: [
                        { label: 'Students', data: studentsData, borderColor: '#3b82f6', backgroundColor: 'rgba(59,130,246,0.1)', fill: true, tension: 0.3 },
                        { label: 'Fee (₹)', data: paymentsData, borderColor: '#10b981', backgroundColor: 'rgba(16,185,129,0.1)', fill: true, tension: 0.3 }
                    ]
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    plugins: { legend: { position: 'bottom' } },
                    scales: { x: { grid: { display: false } }, y: { beginAtZero: true } }
                }
            });
        }
        var categoryCtx = document.getElementById('categoryChart');
        if (categoryCtx) {
            new Chart(categoryCtx, {
                type: 'bar',
                data: {
                    labels: catLabels.length ? catLabels : ['—'],
                    datasets: [{ label: 'Enrolled', data: catData.length ? catData : [0], backgroundColor: ['#3b82f6', '#8b5cf6', '#ec4899', '#f59e0b', '#10b981', '#6366f1', '#14b8a6', '#f97316'] }]
                },
                options: {
                    indexAxis: 'y',
                    responsive: true,
                    maintainAspectRatio: false,
                    plugins: { legend: { display: false } },
                    scales: { x: { beginAtZero: true }, y: { grid: { display: false } } }
                }
            });
        }
    })();
    </script>
</body>
</html>
