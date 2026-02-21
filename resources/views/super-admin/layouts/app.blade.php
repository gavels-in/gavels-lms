<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>@yield('title', 'Super Admin')</title>
    @include('partials.lms-design-system-styles')
    <style>
        .topbar-title { font-size: 1.02rem; font-weight: 700; color: #0f172a; }
        .topbar-subtitle { font-size: 0.82rem; color: #64748b; margin-top: 0.15rem; }
    </style>
    @yield('styles')
</head>
<body class="lms-app-shell">
    <nav class="sidebar">
        <a href="{{ route('super-admin.dashboard') }}" class="{{ request()->routeIs('super-admin.dashboard') ? 'active' : '' }}">Dashboard</a>
        <a href="{{ route('super-admin.admins.index') }}" class="{{ request()->routeIs('super-admin.admins.*') ? 'active' : '' }}">Manage Admins</a>
        <a href="{{ route('super-admin.students.index') }}" class="{{ request()->routeIs('super-admin.students.*') ? 'active' : '' }}">Students</a>

        <div class="menu-label">Session</div>
        <form method="POST" action="{{ route('logout') }}" class="logout-form">
            @csrf
            <button type="submit" class="btn-logout">Logout</button>
        </form>
    </nav>

    <div class="main-area">
        <header class="topbar">
            <div class="topbar-inner">
                <div>
                    <div class="topbar-title">@yield('topbar_title', 'Super Admin Panel')</div>
                    <div class="topbar-subtitle">@yield('topbar_subtitle', 'Global LMS design system active')</div>
                </div>
                <div class="label-text">{{ auth()->user()->name ?? 'Super Admin' }}</div>
            </div>
        </header>

        <main class="main">
            <div class="content-container">
                @yield('content')
            </div>
        </main>
    </div>
</body>
</html>
