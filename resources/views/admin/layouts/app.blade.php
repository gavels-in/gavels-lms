<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>@yield('title', 'Admin')</title>
    @include('partials.lms-design-system-styles')
    <style>
        .topbar-title { font-size: 1.02rem; font-weight: 700; color: #0f172a; }
        .topbar-subtitle { font-size: 0.82rem; color: #64748b; margin-top: 0.15rem; }
    </style>
    @yield('styles')
</head>
<body class="lms-app-shell">
    <nav class="sidebar">
        @if(auth()->user()->role === 'admin')
        <a href="{{ route('admin.dashboard') }}" class="{{ request()->routeIs('admin.dashboard') ? 'active' : '' }}">Dashboard</a>
        <details class="menu-group" {{ request()->routeIs('admin.computer-module.*') ? 'open' : '' }} data-accordion-group>
            <summary>Computer Management</summary>
            <div class="menu-group-inner">
                <a href="{{ route('admin.computer-module.products.index') }}" class="menu-item {{ request()->routeIs('admin.computer-module.products.*') ? 'active' : '' }}">Computer Products</a>
                <a href="{{ route('admin.computer-module.requests.index') }}" class="menu-item {{ request()->routeIs('admin.computer-module.requests.*') ? 'active' : '' }}">Computer Requests</a>
            </div>
        </details>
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
            </div>
        </details>
        <details class="menu-group" {{ request()->routeIs('admin.enrollments.*') ? 'open' : '' }} data-accordion-group>
            <summary>Enrollments</summary>
            <div class="menu-group-inner">
                <a href="{{ route('admin.enrollments.index') }}" class="menu-item {{ request()->routeIs('admin.enrollments.*') ? 'active' : '' }}">Enrollments</a>
                <a href="{{ route('admin.admission-submissions.index') }}" class="menu-item {{ request()->routeIs('admin.admission-submissions.*') ? 'active' : '' }}">Admission Forms</a>
            </div>
        </details>
        <details class="menu-group" {{ request()->routeIs('admin.fees.*') || request()->routeIs('admin.student-fees.*') || request()->routeIs('admin.late-fee-rules.*') ? 'open' : '' }} data-accordion-group>
            <summary>Fees &amp; Payments</summary>
            <div class="menu-group-inner">
                <a href="{{ route('admin.student-fees.index') }}" class="menu-item {{ request()->routeIs('admin.student-fees.*') ? 'active' : '' }}">Student Fees / Installments</a>
                <a href="{{ route('admin.late-fee-rules.index') }}" class="menu-item {{ request()->routeIs('admin.late-fee-rules.*') ? 'active' : '' }}">Late Fee Rules</a>
                <a href="{{ route('admin.course-notice-blocks.index') }}" class="menu-item {{ request()->routeIs('admin.course-notice-blocks.*') ? 'active' : '' }}">Course Notice Blocks</a>
            </div>
        </details>
        <details class="menu-group" {{ (request()->routeIs('admin.main-exam.*') || request()->routeIs('admin.preview.*')) ? 'open' : '' }} data-accordion-group>
            <summary>Main University Exam</summary>
            <div class="menu-group-inner">
                <a href="{{ route('admin.main-exam.forms.index') }}" class="menu-item {{ request()->routeIs('admin.main-exam.forms.*') ? 'active' : '' }}">Exam Forms</a>
                <a href="{{ route('admin.main-exam.submissions.index') }}" class="menu-item {{ request()->routeIs('admin.main-exam.submissions.*') ? 'active' : '' }}">Submissions</a>
                <a href="{{ route('admin.preview.admission') }}" class="menu-item {{ request()->routeIs('admin.preview.admission') ? 'active' : '' }}">Admission Form Preview</a>
                <a href="{{ route('admin.preview.exam') }}" class="menu-item {{ request()->routeIs('admin.preview.exam') ? 'active' : '' }}">Exam Form Preview</a>
            </div>
        </details>
        <details class="menu-group" {{ request()->routeIs('admin.reports.*') ? 'open' : '' }} data-accordion-group>
            <summary>Reports</summary>
            <div class="menu-group-inner">
                <a href="{{ route('admin.reports.students.index') }}" class="menu-item {{ request()->routeIs('admin.reports.students.*') ? 'active' : '' }}">Student Report</a>
                <a href="{{ route('admin.reports.fee-collection.index') }}" class="menu-item {{ request()->routeIs('admin.reports.fee-collection.*') ? 'active' : '' }}">Fee Collection Report</a>
            </div>
        </details>
        <div class="menu-label">Settings</div>
        <a href="{{ route('admin.profile.edit') }}" class="menu-item {{ request()->routeIs('admin.profile.*') ? 'active' : '' }}">Admin Profile</a>
        <a href="{{ route('admin.users.index') }}" class="menu-item {{ request()->routeIs('admin.users.*') ? 'active' : '' }}">Users</a>
        <a href="{{ route('admin.razorpay.settings') }}" class="menu-item {{ request()->routeIs('admin.razorpay.*') ? 'active' : '' }}">Razorpay</a>
        <a href="{{ route('admin.admission-sessions.index') }}" class="menu-item {{ request()->routeIs('admin.admission-sessions.*') ? 'active' : '' }}">Admission Sessions</a>
        @elseif(auth()->user()->role === 'super_admin')
        <a href="{{ route('super-admin.dashboard') }}" class="{{ request()->routeIs('super-admin.dashboard') ? 'active' : '' }}">Dashboard</a>
        @endif
        <form method="POST" action="{{ route('logout') }}" class="logout-form">
            @csrf
            <button type="submit" class="btn-logout">Logout</button>
        </form>
    </nav>

    <div class="main-area">
        <header class="topbar">
            <div class="topbar-inner">
                <div>
                    <div class="topbar-title">@yield('topbar_title', 'Admin Panel')</div>
                    <div class="topbar-subtitle">@yield('topbar_subtitle', 'Global LMS design system active')</div>
                </div>
                <div class="label-text">{{ auth()->user()->name ?? 'Admin' }}</div>
            </div>
        </header>

        <main class="main">
            <div class="content-container">
                @yield('content')
            </div>
        </main>
    </div>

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
    @yield('scripts')
</body>
</html>
