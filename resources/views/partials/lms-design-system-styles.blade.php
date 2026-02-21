<style>
    :root {
        --lms-font-family: "Segoe UI", Roboto, Oxygen, Ubuntu, sans-serif;
        --lms-bg: #f5f7fa;
        --lms-surface: #ffffff;
        --lms-border: #dbe3ee;
        --lms-text: #0f172a;
        --lms-muted: #64748b;

        --lms-primary: #2563eb;
        --lms-primary-700: #1d4ed8;
        --lms-success: #16a34a;
        --lms-success-50: #ecfdf3;
        --lms-danger: #dc2626;
        --lms-danger-50: #fef2f2;
        --lms-warning: #f59e0b;
        --lms-warning-50: #fffbeb;

        --lms-gray-50: #f8fafc;
        --lms-gray-100: #f1f5f9;
        --lms-gray-200: #e2e8f0;
        --lms-gray-300: #cbd5e1;
        --lms-gray-500: #64748b;
        --lms-gray-700: #334155;

        --lms-radius-xl: 14px;
        --lms-shadow-soft: 0 10px 28px rgba(15, 23, 42, 0.07);
        --lms-shadow-soft-hover: 0 14px 34px rgba(15, 23, 42, 0.12);

        --lms-sidebar-width: 260px;
        --lms-content-max: 1280px;
    }

    *, *::before, *::after { box-sizing: border-box; }

    html, body {
        margin: 0;
        padding: 0;
        min-height: 100%;
        font-family: var(--lms-font-family);
        color: var(--lms-text);
        background: var(--lms-bg);
    }

    h1, h2, h3, h4, h5, h6 { margin: 0; font-weight: 700; color: var(--lms-text); }
    .amount-text { font-size: clamp(1.35rem, 2.4vw, 2rem); font-weight: 800; line-height: 1.05; }
    .label-text { font-size: 0.72rem; letter-spacing: 0.08em; text-transform: uppercase; color: var(--lms-muted); font-weight: 700; }

    .lms-app-shell { min-height: 100vh; }
    .sidebar {
        position: fixed;
        top: 0;
        left: 0;
        bottom: 0;
        width: var(--lms-sidebar-width);
        overflow-y: auto;
        background: #0f172a;
        color: #dbeafe;
        padding: 1rem 0;
        border-right: 1px solid rgba(148, 163, 184, 0.22);
    }

    .main-area {
        min-height: 100vh;
        margin-left: var(--lms-sidebar-width);
        display: flex;
        flex-direction: column;
    }

    .topbar {
        position: sticky;
        top: 0;
        z-index: 20;
        background: rgba(245, 247, 250, 0.94);
        backdrop-filter: blur(6px);
        border-bottom: 1px solid var(--lms-gray-200);
        padding: 0.9rem 1.25rem;
    }

    .topbar-inner {
        max-width: var(--lms-content-max);
        margin: 0 auto;
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 1rem;
    }

    .content-container {
        width: 100%;
        max-width: var(--lms-content-max);
        margin: 0 auto;
        padding: 1.25rem;
    }

    .main { flex: 1; min-width: 0; background: var(--lms-bg); }

    .sidebar a,
    .sidebar summary,
    .sidebar .btn-logout {
        color: #e2e8f0;
        text-decoration: none;
        display: block;
        padding: 0.55rem 1.25rem;
        font-size: 0.9rem;
        background: transparent;
        border: 0;
        text-align: left;
        width: 100%;
        cursor: pointer;
    }

    .sidebar a:hover,
    .sidebar summary:hover,
    .sidebar .active { background: #1e293b; }

    .sidebar .menu-label {
        padding: 0.68rem 1.25rem;
        font-size: 0.75rem;
        font-weight: 700;
        text-transform: uppercase;
        letter-spacing: 0.06em;
        color: #93a8c7;
    }

    .sidebar .menu-item { padding-left: 1.85rem; }
    .sidebar .menu-group { border: none; }
    .sidebar .menu-group summary { list-style: none; display: flex; align-items: center; justify-content: space-between; }
    .sidebar .menu-group summary::-webkit-details-marker { display: none; }
    .sidebar .menu-group summary::after { content: '\25BC'; font-size: 0.66rem; transition: transform 0.2s ease; }
    .sidebar .menu-group[open] summary::after { transform: rotate(-90deg); }
    .sidebar .logout-form { margin: 0.5rem 1.25rem 0; }

    .card, .table-card, .panel-card {
        background: var(--lms-surface);
        border: 1px solid var(--lms-border);
        border-radius: var(--lms-radius-xl);
        box-shadow: var(--lms-shadow-soft);
        padding: 1.5rem;
        transition: transform 0.16s ease, box-shadow 0.16s ease;
        height: 100%;
    }

    .card:hover, .table-card:hover, .panel-card:hover {
        transform: translateY(-2px);
        box-shadow: var(--lms-shadow-soft-hover);
    }

    .card-body { padding: 0; }
    .text-center { text-align: center; }
    .equal-grid { display: grid; gap: 1rem; align-items: stretch; }

    .btn {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        gap: 0.45rem;
        border-radius: 10px;
        border: 1px solid transparent;
        padding: 0.55rem 1rem;
        font-size: 0.875rem;
        font-weight: 600;
        text-decoration: none;
        cursor: pointer;
        transition: all 0.15s ease;
    }

    .btn-sm { padding: 0.4rem 0.78rem; font-size: 0.8rem; }
    .btn-primary { background: var(--lms-primary); border-color: var(--lms-primary); color: #fff; }
    .btn-primary:hover { background: var(--lms-primary-700); border-color: var(--lms-primary-700); }
    .btn-outline { background: #fff; border-color: var(--lms-gray-300); color: var(--lms-gray-700); }
    .btn-outline:hover { background: var(--lms-gray-50); }
    .btn-danger { background: var(--lms-danger); border-color: var(--lms-danger); color: #fff; }
    .btn-danger:hover { background: #b91c1c; border-color: #b91c1c; }
    .btn-icon-sm { width: 2rem; height: 2rem; padding: 0; border-radius: 999px; }

    .table {
        width: 100%;
        border-collapse: collapse;
        font-size: 0.835rem;
    }

    .table thead th {
        position: sticky;
        top: 0;
        z-index: 1;
        background: #f8fafc;
        color: var(--lms-gray-500);
        text-transform: uppercase;
        letter-spacing: 0.06em;
        font-size: 0.68rem;
        font-weight: 700;
        padding: 0.55rem 0.7rem;
        border-bottom: 1px solid var(--lms-gray-200);
    }

    .table tbody td {
        padding: 0.56rem 0.7rem;
        border-bottom: 1px solid #edf2f7;
        color: var(--lms-gray-700);
    }

    .table tbody tr:nth-child(even) { background: #f9fbfd; }
    .table tbody tr:hover { background: #eef5ff; }

    .form-group { margin-bottom: 1rem; }
    .form-control, input, select, textarea {
        width: 100%;
        border: 1px solid var(--lms-gray-300);
        border-radius: 10px;
        background: #fff;
        color: var(--lms-text);
        padding: 0.65rem 0.8rem;
        font: inherit;
        outline: none;
        transition: border-color 0.15s ease, box-shadow 0.15s ease;
    }

    .form-control:focus, input:focus, select:focus, textarea:focus {
        border-color: var(--lms-primary);
        box-shadow: 0 0 0 3px rgba(37, 99, 235, 0.15);
    }

    .form-floating {
        position: relative;
        margin-bottom: 1rem;
    }

    .form-floating > .form-control {
        height: 3rem;
        padding-top: 1.15rem;
        padding-bottom: 0.4rem;
    }

    .form-floating > label {
        position: absolute;
        left: 0.8rem;
        top: 50%;
        transform: translateY(-50%);
        color: var(--lms-muted);
        background: #fff;
        padding: 0 0.25rem;
        transition: all 0.16s ease;
        pointer-events: none;
        font-size: 0.86rem;
    }

    .form-floating > .form-control:focus + label,
    .form-floating > .form-control:not(:placeholder-shown) + label {
        top: 0;
        transform: translateY(-50%) scale(0.92);
        color: var(--lms-primary);
    }

    .alert { padding: 0.75rem 1rem; border-radius: 10px; margin-bottom: 0.9rem; border: 1px solid transparent; }
    .alert-success { background: var(--lms-success-50); border-color: #86efac; color: #166534; }
    .alert-danger { background: var(--lms-danger-50); border-color: #fca5a5; color: #991b1b; }
    .error { color: #b91c1c; font-size: 0.76rem; margin-top: 0.3rem; }
    .copy-row { display: flex; align-items: center; gap: 0.45rem; flex-wrap: wrap; }

    @media (max-width: 1024px) {
        .sidebar { position: static; width: 100%; max-height: none; }
        .main-area { margin-left: 0; }
        .topbar { position: static; }
    }

    @media (max-width: 640px) {
        .content-container { padding: 1rem; }
        .btn { width: 100%; }
    }
</style>

<script>
    (function () {
        function applyLmsChartDefaults() {
            if (typeof window.Chart === 'undefined' || window.__lmsChartDefaultsApplied) {
                return;
            }

            Chart.defaults.font.family = 'Segoe UI, Roboto, Oxygen, Ubuntu, sans-serif';
            Chart.defaults.color = '#64748b';
            Chart.defaults.animation = false;

            if (Chart.defaults.plugins && Chart.defaults.plugins.legend) {
                Chart.defaults.plugins.legend.labels = Object.assign({}, Chart.defaults.plugins.legend.labels, {
                    color: '#475569',
                    boxWidth: 10,
                    usePointStyle: true,
                });
            }

            if (Chart.defaults.scale && Chart.defaults.scale.grid) {
                Chart.defaults.scale.grid.color = '#eef2f7';
            }

            window.__lmsChartDefaultsApplied = true;
        }

        window.applyLmsChartDefaults = applyLmsChartDefaults;
        applyLmsChartDefaults();
        window.setTimeout(applyLmsChartDefaults, 0);
    })();
</script>
