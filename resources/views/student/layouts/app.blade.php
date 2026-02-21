<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>@yield('title', 'Student Dashboard')</title>
    @include('partials.lms-design-system-styles')
    <style>
        .topbar-title { font-size: 1.02rem; font-weight: 700; color: #0f172a; }
        .topbar-subtitle { font-size: 0.82rem; color: #64748b; margin-top: 0.15rem; }
    </style>
    <style id="page-styles">
        @yield('styles')
    </style>
</head>
<body class="lms-app-shell">
    <nav class="sidebar">
        <a href="{{ route('student.dashboard') }}" class="{{ request()->routeIs('student.dashboard') ? 'active' : '' }}">Dashboard</a>
        <a href="{{ route('student.courses.index') }}" class="{{ request()->routeIs('student.courses.*') ? 'active' : '' }}">My Courses</a>
        <a href="{{ route('student.fees.index') }}" class="{{ request()->routeIs('student.fees.*') ? 'active' : '' }}">My Fees</a>
        <a id="studentSidebarChatLink" href="{{ route('student.dashboard') }}">Live Chat</a>
        <a href="{{ route('student.computer-module.index') }}" class="{{ request()->routeIs('student.computer-module.*') ? 'active' : '' }}">Computer Module</a>

        <div id="sidebar-dynamic" style="margin-top: 0.75rem; padding: 0 0 0.5rem; border-top: 1px solid rgba(226,232,240,0.12);">
            @yield('sidebar_dynamic')
        </div>

        <form method="POST" action="{{ route('logout') }}" class="logout-form">
            @csrf
            <button type="submit" class="btn-logout">Logout</button>
        </form>
    </nav>

    <div class="main-area">
        <header class="topbar">
            <div class="topbar-inner">
                <div>
                    <div class="topbar-title">@yield('topbar_title', 'Student Panel')</div>
                    <div class="topbar-subtitle">@yield('topbar_subtitle', 'Global LMS design system active')</div>
                </div>
                <div class="label-text">{{ auth()->user()->name ?? 'Student' }}</div>
            </div>
        </header>

        <main class="main" id="app-main">
            <div class="content-container">
                @yield('content')
            </div>
        </main>
    </div>

    @if(session('success') || session('error'))
        <div id="flash-popup" style="position:fixed; right:18px; bottom:18px; max-width: 420px; padding: 12px 14px; border-radius: 12px; border: 1px solid rgba(226,232,240,0.9); box-shadow: 0 10px 26px rgba(15,23,42,0.12); background: {{ session('success') ? '#dcfce7' : '#fee2e2' }}; color: {{ session('success') ? '#065f46' : '#991b1b' }}; z-index: 9999;">
            <div style="display:flex; gap:12px; align-items:flex-start;">
                <div style="flex:1; font-weight: 700;">{{ session('success') ?? session('error') }}</div>
                <button type="button" aria-label="Close" onclick="document.getElementById('flash-popup')?.remove()" style="background:transparent; border:none; cursor:pointer; font-size: 16px; line-height: 1; color: inherit;">×</button>
            </div>
        </div>
        <script>
            (function () {
                var el = document.getElementById('flash-popup');
                if (!el) return;
                setTimeout(function () {
                    if (el && el.parentNode) el.parentNode.removeChild(el);
                }, 6000);
            })();
        </script>
    @endif

    <script>
        (function () {
            function sameOrigin(url) {
                try { return new URL(url, window.location.origin).origin === window.location.origin; } catch (e) { return false; }
            }
            function isStudentPath(url) {
                try { return new URL(url, window.location.origin).pathname.startsWith('/student'); } catch (e) { return false; }
            }
            function setActiveSidebar(pathname) {
                document.querySelectorAll('.sidebar a[href]').forEach(function (a) {
                    a.classList.remove('active');
                    try {
                        var u = new URL(a.getAttribute('href'), window.location.origin);
                        if (u.pathname === pathname || (pathname.startsWith('/student/courses') && u.pathname.startsWith('/student/courses')) || (pathname.startsWith('/student/fees') && u.pathname.startsWith('/student/fees'))) {
                            a.classList.add('active');
                        }
                    } catch (e) {}
                });
            }
            function extractMainTitleSidebar(html) {
                var doc = new DOMParser().parseFromString(html, 'text/html');
                return {
                    main: doc.querySelector('#app-main') || doc.querySelector('main.main') || doc.querySelector('main'),
                    sidebarDynamic: doc.querySelector('#sidebar-dynamic'),
                    pageStyles: doc.querySelector('#page-styles'),
                    pageScripts: doc.querySelector('#page-scripts'),
                    title: (doc.querySelector('title') && doc.querySelector('title').textContent) ? doc.querySelector('title').textContent : null
                };
            }

            function runPageScripts(pageScriptsRoot) {
                document.querySelectorAll('script[data-student-page-script="1"]').forEach(function (oldScript) {
                    if (oldScript && oldScript.parentNode) {
                        oldScript.parentNode.removeChild(oldScript);
                    }
                });

                if (!pageScriptsRoot) {
                    return;
                }

                var scripts = pageScriptsRoot.querySelectorAll('script');
                scripts.forEach(function (srcScript) {
                    var newScript = document.createElement('script');
                    Array.prototype.forEach.call(srcScript.attributes, function (attr) {
                        newScript.setAttribute(attr.name, attr.value);
                    });
                    newScript.setAttribute('data-student-page-script', '1');
                    newScript.text = srcScript.text || srcScript.textContent || '';
                    document.body.appendChild(newScript);
                });
            }

            function navigateTo(url, push) {
                var mainEl = document.getElementById('app-main');
                if (!mainEl) return;

                fetch(url, { headers: { 'X-Requested-With': 'XMLHttpRequest' }, credentials: 'same-origin' })
                    .then(function (r) { if (!r.ok) throw new Error('Failed'); return r.text(); })
                    .then(function (html) {
                        var ex = extractMainTitleSidebar(html);
                        if (!ex.main) { window.location.href = url; return; }

                        window.dispatchEvent(new Event('beforeunload'));

                        mainEl.innerHTML = ex.main.innerHTML;
                        var dyn = document.getElementById('sidebar-dynamic');
                        if (dyn && ex.sidebarDynamic) dyn.innerHTML = ex.sidebarDynamic.innerHTML;

                        var ps = document.getElementById('page-styles');
                        if (ps && ex.pageStyles) ps.textContent = ex.pageStyles.textContent;

                        if (ex.title) document.title = ex.title;
                        if (push) history.pushState({ url: url }, '', url);

                        setActiveSidebar(new URL(url, window.location.origin).pathname);
                        runPageScripts(ex.pageScripts);
                        window.scrollTo({ top: 0, left: 0, behavior: 'auto' });
                    })
                    .catch(function () { window.location.href = url; });
            }

            window.__studentNavigateTo = navigateTo;

            document.addEventListener('click', function (e) {
                var a = e.target.closest('a');
                if (!a) return;
                if (a.hasAttribute('download')) return;
                if ((a.getAttribute('target') || '').toLowerCase() === '_blank') return;

                if (a.id === 'studentSidebarChatLink') {
                    e.preventDefault();
                    var dashboardUrl = "{{ route('student.dashboard') }}";
                    var dashboardPath = new URL(dashboardUrl, window.location.origin).pathname;

                    if (window.location.pathname === dashboardPath) {
                        if (typeof window.__toggleStudentSidebarChat === 'function') {
                            window.__toggleStudentSidebarChat();
                        } else {
                            window.dispatchEvent(new CustomEvent('student-sidebar-chat-toggle'));
                        }
                    } else {
                        try { sessionStorage.setItem('student_open_chat_from_sidebar', '1'); } catch (err) {}
                        navigateTo(dashboardUrl, true);
                    }
                    return;
                }

                var href = a.getAttribute('href');
                if (!href || href.startsWith('#') || href.startsWith('mailto:') || href.startsWith('tel:')) return;
                if (e.metaKey || e.ctrlKey || e.shiftKey || e.altKey) return;

                var url = new URL(href, window.location.origin).toString();
                if (!sameOrigin(url) || !isStudentPath(url)) return;

                try {
                    var p = new URL(url, window.location.origin).pathname;
                    if (p.startsWith('/student/pay')) return;
                } catch (e) {}

                e.preventDefault();
                navigateTo(url, true);
            });

            window.addEventListener('popstate', function () {
                navigateTo(window.location.href, false);
            });

            setActiveSidebar(window.location.pathname);

            window.addEventListener('DOMContentLoaded', function () {
                runPageScripts(document.getElementById('page-scripts'));
            }, { once: true });
        })();
    </script>

    <script>
        (function () {
            var lastSig = null;
            var inflight = false;

            function tick() {
                if (inflight) return;
                inflight = true;

                fetch("{{ route('student.visibility.status') }}", { headers: { 'X-Requested-With': 'XMLHttpRequest' }, credentials: 'same-origin' })
                    .then(function (r) { if (!r.ok) throw new Error('failed'); return r.json(); })
                    .then(function (data) {
                        if (!data || !data.signature) return;
                        if (lastSig === null) {
                            lastSig = data.signature;
                            return;
                        }
                        if (lastSig !== data.signature) {
                            lastSig = data.signature;
                            if (typeof window.__studentNavigateTo === 'function') {
                                window.__studentNavigateTo(window.location.href, false);
                            } else {
                                window.location.reload();
                            }
                        }
                    })
                    .catch(function () {})
                    .finally(function () { inflight = false; });
            }

            setInterval(tick, 5000);
            tick();
        })();
    </script>

    <script>
        (function () {
            document.addEventListener('click', function (e) {
                var feeBtn = e.target.closest('[data-fee-toggle]');
                if (!feeBtn) return;
                var wrap = feeBtn.closest('[data-fee-accordion]');
                var content = wrap && wrap.querySelector('.fee-details-content');
                if (!content) return;
                var open = content.hidden;
                content.hidden = !open;
                feeBtn.setAttribute('aria-expanded', open);
                feeBtn.textContent = open ? 'Hide Fee Details' : 'View Fee Details';
            });
        })();
    </script>

    <div id="page-scripts" style="display:none;">
        @yield('scripts')
    </div>
</body>
</html>
