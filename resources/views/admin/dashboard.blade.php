@extends('admin.layouts.app')

@section('title', 'Hybrid Analytics Dashboard')
@section('topbar_title', 'Hybrid Analytics Dashboard')
@section('topbar_subtitle', 'Financial + operational intelligence in one view')

@section('styles')
<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.1/dist/chart.umd.min.js"></script>
<style>
    .dashboard-shell { display: grid; gap: 1rem; }
    .header-row { display: flex; align-items: flex-start; justify-content: space-between; gap: 1rem; flex-wrap: wrap; }
    .filter-bar { display: flex; align-items: end; gap: 0.65rem; flex-wrap: wrap; }
    .filter-item { display: grid; gap: 0.3rem; min-width: 160px; }
    .kpi-grid-6 { display: grid; grid-template-columns: repeat(6, minmax(0, 1fr)); gap: 0.75rem; }
    .kpi-grid-4 { display: grid; grid-template-columns: repeat(4, minmax(0, 1fr)); gap: 0.75rem; }
    .kpi-card { border: 1px solid var(--lms-gray-200); border-radius: 12px; padding: 0.8rem; background: #fff; display: grid; gap: 0.55rem; min-height: 130px; }
    .kpi-head { display: flex; align-items: center; justify-content: space-between; gap: 0.5rem; }
    .kpi-icon { width: 1.85rem; height: 1.85rem; border-radius: 999px; display: inline-flex; align-items: center; justify-content: center; font-size: 0.72rem; font-weight: 700; color: #1d4ed8; background: #eff6ff; border: 1px solid #bfdbfe; }
    .kpi-trend { font-size: 0.72rem; font-weight: 700; }
    .trend-up { color: #15803d; }
    .trend-down { color: #b91c1c; }
    .metric-card { border: 1px solid var(--lms-gray-200); border-radius: 12px; padding: 0.8rem; background: #fff; display: grid; gap: 0.3rem; }
    .analytics-grid { display: grid; grid-template-columns: 7fr 3fr; gap: 0.85rem; }
    .ops-grid, .activity-grid { display: grid; grid-template-columns: 1fr 1fr; gap: 0.85rem; }
    .chart-wrap { min-height: 280px; position: relative; }
    .panel-head { display: flex; align-items: center; justify-content: space-between; gap: 0.65rem; margin-bottom: 0.55rem; flex-wrap: wrap; }
    .chip { display: inline-flex; align-items: center; border-radius: 999px; padding: 0.16rem 0.5rem; font-size: 0.68rem; font-weight: 700; }
    .chip-course { background: #e0f2fe; color: #075985; }
    .chip-computer { background: #ecfccb; color: #3f6212; }
    .table-scroll { overflow-x: auto; }
    .muted { color: var(--lms-muted); font-size: 0.8rem; }
    .chat-shell { display: grid; grid-template-columns: 280px 1fr; gap: 0.8rem; min-height: 380px; }
    .chat-students { border: 1px solid var(--lms-gray-200); border-radius: 10px; overflow: hidden; background: #fff; }
    .chat-student-list { max-height: 330px; overflow: auto; }
    .chat-student-item { width: 100%; border: 0; border-bottom: 1px solid #eef2f7; background: #fff; padding: 0.65rem 0.75rem; text-align: left; display: flex; justify-content: space-between; align-items: center; gap: 0.5rem; }
    .chat-student-item:hover { background: #f8fafc; }
    .chat-student-item.active { background: #eff6ff; }
    .chat-badge { min-width: 1.3rem; height: 1.3rem; border-radius: 999px; padding: 0 0.35rem; display: inline-flex; align-items: center; justify-content: center; font-size: 0.68rem; font-weight: 700; background: #dc2626; color: #fff; }
    .chat-main { border: 1px solid var(--lms-gray-200); border-radius: 10px; background: #fff; display: grid; grid-template-rows: auto 1fr auto auto; min-height: 380px; }
    .chat-header { padding: 0.7rem 0.85rem; border-bottom: 1px solid #eef2f7; font-weight: 600; }
    .chat-log { padding: 0.75rem; overflow: auto; max-height: 250px; display: grid; gap: 0.45rem; align-content: start; }
    .chat-empty { color: #64748b; font-size: 0.82rem; }
    .chat-bubble { max-width: 78%; padding: 0.5rem 0.6rem; border-radius: 10px; font-size: 0.82rem; line-height: 1.35; border: 1px solid #e2e8f0; }
    .chat-bubble.meta { background: #f8fafc; color: #334155; justify-self: center; max-width: 90%; }
    .chat-bubble.admin { background: #eff6ff; border-color: #bfdbfe; justify-self: end; }
    .chat-bubble.student { background: #f8fafc; justify-self: start; }
    .chat-bubble .small { display: block; margin-top: 0.2rem; color: #64748b; font-size: 0.7rem; }
    .chat-compose { border-top: 1px solid #eef2f7; padding: 0.6rem 0.75rem; display: grid; gap: 0.45rem; }
    .chat-compose-row { display: flex; gap: 0.45rem; }
    .chat-input { flex: 1; border: 1px solid #cbd5e1; border-radius: 8px; padding: 0.45rem 0.6rem; font-size: 0.82rem; }
    @media (max-width: 1024px) { .chat-shell { grid-template-columns: 1fr; } }
    @media (max-width: 1280px) { .kpi-grid-6 { grid-template-columns: repeat(3, minmax(0, 1fr)); } }
    @media (max-width: 1024px) {
        .kpi-grid-4 { grid-template-columns: repeat(2, minmax(0, 1fr)); }
        .analytics-grid, .ops-grid, .activity-grid { grid-template-columns: 1fr; }
    }
    @media (max-width: 680px) {
        .kpi-grid-6, .kpi-grid-4 { grid-template-columns: 1fr; }
        .filter-item { min-width: 100%; }
    }
</style>
@endsection

@section('content')
@php
    $queryBase = request()->except('view_mode', 'export');
    $monthUrl = request()->url() . '?' . http_build_query(array_merge($queryBase, ['view_mode' => 'month']));
    $yearUrl = request()->url() . '?' . http_build_query(array_merge($queryBase, ['view_mode' => 'year']));
    $exportUrl = request()->url() . '?' . http_build_query(array_merge(request()->query(), ['export' => 'csv']));
@endphp

<div class="dashboard-shell">
    <section class="card" style="display:grid; gap:0.9rem;">
        <div class="header-row">
            <div>
                <h1 style="font-size:1.25rem;">Hybrid Analytics Dashboard</h1>
                <p class="muted">Fast analytics with existing financial logic preserved.</p>
            </div>
            <form method="GET" class="filter-bar">
                <div class="filter-item">
                    <label class="label-text">From</label>
                    <input type="date" class="form-control" name="start_date" value="{{ $filters['start_date'] ?? '' }}">
                </div>
                <div class="filter-item">
                    <label class="label-text">To</label>
                    <input type="date" class="form-control" name="end_date" value="{{ $filters['end_date'] ?? '' }}">
                </div>
                <div class="filter-item">
                    <label class="label-text">Course</label>
                    <select name="course_id" class="form-control">
                        <option value="">All Courses</option>
                        @foreach(($courseOptions ?? []) as $course)
                            <option value="{{ $course->id }}" {{ (int) ($filters['course_id'] ?? 0) === (int) $course->id ? 'selected' : '' }}>{{ $course->title }}</option>
                        @endforeach
                    </select>
                </div>
                <input type="hidden" name="view_mode" value="{{ $filters['view_mode'] ?? 'month' }}">
                <button class="btn btn-primary" type="submit">Apply</button>
                <a class="btn btn-outline" href="{{ $exportUrl }}">Export CSV</a>
            </form>
        </div>

        <div class="kpi-grid-6">
            <article class="kpi-card"><div class="kpi-head"><span class="label-text">Total Revenue</span><span class="kpi-icon">TR</span></div><div class="amount-text">₹{{ number_format($analyticsTotalRevenue ?? 0, 2) }}</div><div class="kpi-trend {{ (($cardTrends['totalRevenue'] ?? 0) >= 0) ? 'trend-up' : 'trend-down' }}">{{ ($cardTrends['totalRevenue'] ?? 0) >= 0 ? '+' : '' }}{{ number_format($cardTrends['totalRevenue'] ?? 0, 2) }}%</div></article>
            <article class="kpi-card"><div class="kpi-head"><span class="label-text">Total Pending</span><span class="kpi-icon">TP</span></div><div class="amount-text">₹{{ number_format($analyticsTotalPending ?? 0, 2) }}</div><div class="kpi-trend {{ (($cardTrends['totalPending'] ?? 0) >= 0) ? 'trend-up' : 'trend-down' }}">{{ ($cardTrends['totalPending'] ?? 0) >= 0 ? '+' : '' }}{{ number_format($cardTrends['totalPending'] ?? 0, 2) }}%</div></article>
            <article class="kpi-card"><div class="kpi-head"><span class="label-text">Course Revenue</span><span class="kpi-icon">CR</span></div><div class="amount-text">₹{{ number_format($analyticsCourseRevenue ?? 0, 2) }}</div><div class="kpi-trend {{ (($cardTrends['courseRevenue'] ?? 0) >= 0) ? 'trend-up' : 'trend-down' }}">{{ ($cardTrends['courseRevenue'] ?? 0) >= 0 ? '+' : '' }}{{ number_format($cardTrends['courseRevenue'] ?? 0, 2) }}%</div></article>
            <article class="kpi-card"><div class="kpi-head"><span class="label-text">Computer Revenue</span><span class="kpi-icon">CM</span></div><div class="amount-text">₹{{ number_format($analyticsComputerRevenue ?? 0, 2) }}</div><div class="kpi-trend {{ (($cardTrends['computerRevenue'] ?? 0) >= 0) ? 'trend-up' : 'trend-down' }}">{{ ($cardTrends['computerRevenue'] ?? 0) >= 0 ? '+' : '' }}{{ number_format($cardTrends['computerRevenue'] ?? 0, 2) }}%</div></article>
            <article class="kpi-card"><div class="kpi-head"><span class="label-text">Course Pending</span><span class="kpi-icon">CP</span></div><div class="amount-text">₹{{ number_format($analyticsCoursePending ?? 0, 2) }}</div><div class="kpi-trend {{ (($cardTrends['coursePending'] ?? 0) >= 0) ? 'trend-up' : 'trend-down' }}">{{ ($cardTrends['coursePending'] ?? 0) >= 0 ? '+' : '' }}{{ number_format($cardTrends['coursePending'] ?? 0, 2) }}%</div></article>
            <article class="kpi-card"><div class="kpi-head"><span class="label-text">Computer Pending</span><span class="kpi-icon">PM</span></div><div class="amount-text">₹{{ number_format($analyticsComputerPending ?? 0, 2) }}</div><div class="kpi-trend {{ (($cardTrends['computerPending'] ?? 0) >= 0) ? 'trend-up' : 'trend-down' }}">{{ ($cardTrends['computerPending'] ?? 0) >= 0 ? '+' : '' }}{{ number_format($cardTrends['computerPending'] ?? 0, 2) }}%</div></article>
        </div>
    </section>

    <section class="kpi-grid-4">
        <article class="metric-card"><span class="label-text">Active Students</span><div class="amount-text">{{ number_format($activeStudents ?? 0) }}</div></article>
        <article class="metric-card"><span class="label-text">Fully Paid Students</span><div class="amount-text">{{ number_format($fullyPaidStudents ?? 0) }}</div></article>
        <article class="metric-card"><span class="label-text">Partial Fee Students</span><div class="amount-text">{{ number_format($partialFeeStudents ?? 0) }}</div></article>
        <article class="metric-card"><span class="label-text">Overdue Installments</span><div class="amount-text">{{ number_format($overdueInstallmentsCount ?? 0) }}</div></article>
    </section>

    @if(auth()->check() && method_exists(auth()->user(), 'isAdmin') && auth()->user()->isAdmin())
    <section class="panel-card" id="adminLiveChatRoot">
        <div class="panel-head">
            <h3>Live Student Chat</h3>
            <div style="display:flex; align-items:center; gap:0.5rem;">
                <span class="muted">Personal + group messaging (isolated chat module)</span>
                <button type="button" class="btn btn-sm btn-outline" id="adminChatToggleBtn" aria-expanded="false">Open Chat ▼</button>
            </div>
        </div>
        <div id="adminChatBody" style="display:none;">
        <div class="chat-shell">
            <aside class="chat-students">
                <div class="panel-head" style="margin:0; padding:0.6rem 0.7rem; border-bottom:1px solid #eef2f7;">
                    <strong style="font-size:0.83rem;">Students</strong>
                </div>
                <div class="chat-student-list" id="adminChatStudentList">
                    <div class="chat-empty" style="padding:0.7rem;">Loading students...</div>
                </div>
            </aside>
            <div class="chat-main">
                <div class="chat-header" id="adminChatHeader">Select a student</div>
                <div class="chat-log" id="adminChatLog">
                    <div class="chat-empty">Select a student to open conversation.</div>
                </div>
                <form class="chat-compose" id="adminPersonalChatForm">
                    <label class="label-text" for="adminPersonalMessage">Personal message</label>
                    <div class="chat-compose-row">
                        <input id="adminPersonalMessage" class="chat-input" type="text" maxlength="2000" placeholder="Type personal message..." disabled>
                        <button class="btn btn-primary" type="submit" disabled id="adminPersonalSendBtn">Send</button>
                    </div>
                </form>
                <form class="chat-compose" id="adminGroupChatForm" style="border-top:1px dashed #e2e8f0;">
                    <label class="label-text" for="adminGroupMessage">Group message to all your students</label>
                    <div class="chat-compose-row">
                        <input id="adminGroupMessage" class="chat-input" type="text" maxlength="2000" placeholder="Type group announcement...">
                        <button class="btn btn-outline" type="submit">Broadcast</button>
                    </div>
                </form>
            </div>
        </div>
        </div>
    </section>
    @endif

    <section class="analytics-grid" id="analytics-charts">
        <div class="panel-card">
            <div class="panel-head">
                <h3>Revenue Trend (Course vs Computer)</h3>
                <div style="display:flex; gap:0.4rem;">
                    <a href="{{ $monthUrl }}" class="btn btn-sm {{ ($filters['view_mode'] ?? 'month') === 'month' ? 'btn-primary' : 'btn-outline' }}">Month</a>
                    <a href="{{ $yearUrl }}" class="btn btn-sm {{ ($filters['view_mode'] ?? 'month') === 'year' ? 'btn-primary' : 'btn-outline' }}">Year</a>
                </div>
            </div>
            <div class="chart-wrap"><canvas id="revenueTrendChart"></canvas></div>
        </div>
        <div class="panel-card">
            <div class="panel-head"><h3>Collection Ratio</h3></div>
            <div class="chart-wrap"><canvas id="collectionRatioChart"></canvas></div>
            <div class="muted" style="margin-top:0.5rem;">Collected: {{ number_format($collectedPercent ?? 0, 2) }}% | Pending: {{ number_format($pendingPercent ?? 0, 2) }}%</div>
        </div>
    </section>

    <section class="ops-grid">
        <div class="panel-card">
            <div class="panel-head"><h3>Top 5 Courses by Revenue</h3></div>
            <div class="chart-wrap"><canvas id="topCoursesChart"></canvas></div>
        </div>
        <div class="panel-card">
            <div class="panel-head"><h3>Overdue Installments</h3></div>
            <div class="table-scroll">
                <table class="table">
                    <thead><tr><th>Student</th><th>Amount</th><th>Days Late</th><th>Type</th></tr></thead>
                    <tbody>
                        @forelse(($overdueInstallments ?? []) as $item)
                            <tr>
                                <td>{{ $item->student_name ?? '—' }}</td>
                                <td>₹{{ number_format($item->amount ?? 0, 2) }}</td>
                                <td>{{ number_format($item->days_late ?? 0) }}</td>
                                <td><span class="chip {{ strtolower((string) ($item->fee_type ?? '')) === 'computer' ? 'chip-computer' : 'chip-course' }}">{{ $item->fee_type ?? 'Course' }}</span></td>
                            </tr>
                        @empty
                            <tr><td colspan="4">No overdue installments found.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </section>

    <section class="activity-grid">
        <div class="panel-card">
            <div class="panel-head"><h3>Recent Payments</h3></div>
            <div class="table-scroll">
                <table class="table">
                    <thead><tr><th>Student</th><th>Tag</th><th>Amount</th><th>Date</th></tr></thead>
                    <tbody>
                        @forelse(($recentPayments ?? []) as $payment)
                            <tr>
                                <td>{{ $payment->user_name ?? '—' }}</td>
                                <td><span class="chip {{ strtolower((string) ($payment->type ?? '')) === 'computer' ? 'chip-computer' : 'chip-course' }}">{{ $payment->type ?? 'Course' }}</span></td>
                                <td>₹{{ number_format($payment->amount ?? 0, 2) }}</td>
                                <td>{{ !empty($payment->paid_at) ? \Carbon\Carbon::parse($payment->paid_at)->format('d M Y') : '—' }}</td>
                            </tr>
                        @empty
                            <tr><td colspan="4">No recent payments.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
        <div class="panel-card">
            <div class="panel-head"><h3>Recent Admissions</h3></div>
            <div class="table-scroll">
                <table class="table">
                    <thead><tr><th>Name</th><th>Course</th><th>Date</th></tr></thead>
                    <tbody>
                        @forelse(($recentStudents ?? []) as $student)
                            <tr>
                                <td>{{ $student->name ?? '—' }}</td>
                                <td>{{ $student->course_title ?? '—' }}</td>
                                <td>{{ !empty($student->created_at) ? \Carbon\Carbon::parse($student->created_at)->format('d M Y') : '—' }}</td>
                            </tr>
                        @empty
                            <tr><td colspan="3">No recent admissions.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </section>
</div>
@endsection

@section('scripts')
<script>
    (function () {
        if (typeof window.Chart === 'undefined') return;

        var chartsData = @json($chartsData ?? []);
        var trendLabels = chartsData.trend_labels || [];
        var courseTrend = chartsData.course_revenue_trend || [];
        var computerTrend = chartsData.computer_revenue_trend || [];
        var ratio = chartsData.collection_ratio || { collected: 0, pending: 0 };
        var topCourses = chartsData.top_courses_revenue || { labels: [], data: [] };
        var initialized = false;

        function initCharts() {
            if (initialized) return;
            initialized = true;

            var trendCanvas = document.getElementById('revenueTrendChart');
            if (trendCanvas) {
                new Chart(trendCanvas, {
                    type: 'line',
                    data: {
                        labels: trendLabels,
                        datasets: [
                            { label: 'Course Revenue', data: courseTrend, borderColor: '#2563eb', backgroundColor: 'rgba(37,99,235,0.08)', fill: true, tension: 0.2, borderWidth: 2, pointRadius: 2 },
                            { label: 'Computer Revenue', data: computerTrend, borderColor: '#16a34a', backgroundColor: 'rgba(22,163,74,0.05)', fill: true, tension: 0.2, borderWidth: 2, pointRadius: 2 }
                        ]
                    },
                    options: { responsive: true, maintainAspectRatio: false }
                });
            }

            var ratioCanvas = document.getElementById('collectionRatioChart');
            if (ratioCanvas) {
                new Chart(ratioCanvas, {
                    type: 'doughnut',
                    data: {
                        labels: ['Collected %', 'Pending %'],
                        datasets: [{ data: [ratio.collected || 0, ratio.pending || 0], backgroundColor: ['#2563eb', '#e2e8f0'], borderWidth: 0 }]
                    },
                    options: { responsive: true, maintainAspectRatio: false, cutout: '68%' }
                });
            }

            var topCanvas = document.getElementById('topCoursesChart');
            if (topCanvas) {
                new Chart(topCanvas, {
                    type: 'bar',
                    data: {
                        labels: (topCourses.labels && topCourses.labels.length) ? topCourses.labels : ['No Data'],
                        datasets: [{ data: (topCourses.data && topCourses.data.length) ? topCourses.data : [0], backgroundColor: '#2563eb', borderRadius: 6, maxBarThickness: 34 }]
                    },
                    options: { responsive: true, maintainAspectRatio: false, plugins: { legend: { display: false } } }
                });
            }
        }

        var chartSection = document.getElementById('analytics-charts');
        if (!chartSection || !('IntersectionObserver' in window)) {
            setTimeout(initCharts, 0);
            return;
        }

        var observer = new IntersectionObserver(function (entries) {
            entries.forEach(function (entry) {
                if (entry.isIntersecting) {
                    initCharts();
                    observer.disconnect();
                }
            });
        }, { rootMargin: '120px 0px' });

        observer.observe(chartSection);
    })();

    @if(auth()->check() && method_exists(auth()->user(), 'isAdmin') && auth()->user()->isAdmin())
    (function () {
        var root = document.getElementById('adminLiveChatRoot');
        if (!root) return;

        var chatBodyEl = document.getElementById('adminChatBody');
        var toggleBtn = document.getElementById('adminChatToggleBtn');
        var studentListEl = document.getElementById('adminChatStudentList');
        var headerEl = document.getElementById('adminChatHeader');
        var logEl = document.getElementById('adminChatLog');
        var personalForm = document.getElementById('adminPersonalChatForm');
        var personalInput = document.getElementById('adminPersonalMessage');
        var personalBtn = document.getElementById('adminPersonalSendBtn');
        var groupForm = document.getElementById('adminGroupChatForm');
        var groupInput = document.getElementById('adminGroupMessage');
        var selectedStudentId = 0;
        var students = [];
        var chatInitialized = false;
        var pollHandle = null;

        if (!chatBodyEl || !toggleBtn) {
            return;
        }

        function esc(text) {
            return String(text || '')
                .replace(/&/g, '&amp;')
                .replace(/</g, '&lt;')
                .replace(/>/g, '&gt;')
                .replace(/"/g, '&quot;')
                .replace(/'/g, '&#039;');
        }

        function formatTime(ts) {
            if (!ts) return '';
            var d = new Date(ts.replace(' ', 'T'));
            if (Number.isNaN(d.getTime())) return '';
            return d.toLocaleString();
        }

        function renderStudents() {
            if (!students.length) {
                studentListEl.innerHTML = '<div class="chat-empty" style="padding:0.7rem;">No students available.</div>';
                return;
            }

            studentListEl.innerHTML = students.map(function (s) {
                var active = Number(s.id) === Number(selectedStudentId) ? 'active' : '';
                var unread = Number(s.unread_count || 0);
                var badge = unread > 0 ? '<span class="chat-badge">' + unread + '</span>' : '';
                return '<button type="button" class="chat-student-item ' + active + '" data-student-id="' + s.id + '"><span><strong>' + esc(s.name) + '</strong><br><small class="muted">' + esc(s.email || '') + '</small></span>' + badge + '</button>';
            }).join('');

            Array.prototype.forEach.call(studentListEl.querySelectorAll('[data-student-id]'), function (btn) {
                btn.addEventListener('click', function () {
                    selectedStudentId = Number(btn.getAttribute('data-student-id') || 0);
                    personalInput.disabled = selectedStudentId <= 0;
                    personalBtn.disabled = selectedStudentId <= 0;
                    renderStudents();
                    loadConversation();
                });
            });
        }

        function renderMessages(payload) {
            var messages = (payload && payload.messages) ? payload.messages : [];
            var student = payload && payload.student ? payload.student : null;
            headerEl.textContent = student ? ('Chat with ' + (student.name || 'Student')) : 'Select a student';

            if (!messages.length) {
                logEl.innerHTML = '<div class="chat-empty">No messages yet.</div>';
                return;
            }

            logEl.innerHTML = messages.map(function (m) {
                var cls = m.is_group_message ? 'meta' : ((m.sender_role === 'admin') ? 'admin' : 'student');
                return '<div class="chat-bubble ' + cls + '">' + esc(m.message) + '<span class="small">' + esc(m.sender_name || '') + ' • ' + esc(formatTime(m.created_at)) + '</span></div>';
            }).join('');

            logEl.scrollTop = logEl.scrollHeight;
        }

        function loadStudents(shouldLoadConversation) {
            fetch("{{ route('admin.chat.students') }}", { headers: { 'Accept': 'application/json' } })
                .then(function (r) { return r.json(); })
                .then(function (data) {
                    students = (data && data.students) ? data.students : [];
                    if (!selectedStudentId && students.length) {
                        selectedStudentId = Number(students[0].id || 0);
                        personalInput.disabled = selectedStudentId <= 0;
                        personalBtn.disabled = selectedStudentId <= 0;
                    }
                    renderStudents();
                    if (shouldLoadConversation && selectedStudentId > 0) {
                        loadConversation();
                    }
                })
                .catch(function () {
                    studentListEl.innerHTML = '<div class="chat-empty" style="padding:0.7rem;">Unable to load students.</div>';
                });
        }

        function loadConversation() {
            if (selectedStudentId <= 0) {
                return;
            }

            var url = "{{ route('admin.chat.conversation') }}" + '?student_id=' + encodeURIComponent(String(selectedStudentId));
            fetch(url, { headers: { 'Accept': 'application/json' } })
                .then(function (r) { return r.json(); })
                .then(function (data) {
                    renderMessages(data || {});
                    loadStudents(false);
                })
                .catch(function () {
                    logEl.innerHTML = '<div class="chat-empty">Unable to load conversation.</div>';
                });
        }

        personalForm.addEventListener('submit', function (e) {
            e.preventDefault();
            var text = (personalInput.value || '').trim();
            if (!text || selectedStudentId <= 0) return;

            fetch("{{ route('admin.chat.send-personal') }}", {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'X-CSRF-TOKEN': "{{ csrf_token() }}",
                    'Accept': 'application/json'
                },
                body: JSON.stringify({ student_id: selectedStudentId, message: text })
            }).then(function (r) {
                if (!r.ok) throw new Error('send failed');
                personalInput.value = '';
                loadConversation();
            }).catch(function () {});
        });

        groupForm.addEventListener('submit', function (e) {
            e.preventDefault();
            var text = (groupInput.value || '').trim();
            if (!text) return;

            fetch("{{ route('admin.chat.send-group') }}", {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'X-CSRF-TOKEN': "{{ csrf_token() }}",
                    'Accept': 'application/json'
                },
                body: JSON.stringify({ message: text })
            }).then(function (r) {
                if (!r.ok) throw new Error('send failed');
                groupInput.value = '';
                if (selectedStudentId > 0) {
                    loadConversation();
                }
            }).catch(function () {});
        });

        function startPolling() {
            if (pollHandle) {
                return;
            }

            pollHandle = setInterval(function () {
                if (selectedStudentId > 0) {
                    loadConversation();
                } else {
                    loadStudents(true);
                }
            }, 5000);
        }

        toggleBtn.addEventListener('click', function () {
            var isOpen = chatBodyEl.style.display !== 'none';
            if (isOpen) {
                chatBodyEl.style.display = 'none';
                toggleBtn.textContent = 'Open Chat ▼';
                toggleBtn.setAttribute('aria-expanded', 'false');
                return;
            }

            chatBodyEl.style.display = 'block';
            toggleBtn.textContent = 'Close Chat ▲';
            toggleBtn.setAttribute('aria-expanded', 'true');

            if (!chatInitialized) {
                chatInitialized = true;
                loadStudents(true);
                startPolling();
            }
        });
    })();
    @endif
</script>
@endsection
