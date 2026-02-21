@extends('student.layouts.app')

@section('title', 'Student Dashboard')

@section('styles')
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

        .dashboard-section { margin-bottom: 1.25rem; }
        .dashboard-section .section-header { font-size: 0.9375rem; font-weight: 600; color: #334155; margin-bottom: 0.75rem; }
        .dashboard-section .section-content-inner { padding: 0; }

        @property --notice-border-angle {
            syntax: '<angle>';
            inherits: false;
            initial-value: 0deg;
        }

        .notice-grid { display: grid; grid-template-columns: repeat(auto-fit, minmax(220px, 1fr)); gap: 0.75rem; margin-bottom: 1.25rem; }
        .notice-card {
            --notice-text: #E6C200;
            border-radius: 12px;
            padding: 0.9rem 1rem;
            position: relative;
            border: 1px solid #1f2937;
            background: linear-gradient(180deg, #0f172a 0%, #111827 100%);
            box-shadow: inset 0 0 0 1px rgba(255, 215, 0, 0.08), 0 10px 24px rgba(2,6,23,0.25);
            color: var(--notice-text);
            overflow: hidden;
            -webkit-font-smoothing: antialiased;
            -moz-osx-font-smoothing: grayscale;
        }
        .notice-card::before {
            content: "";
            position: absolute;
            inset: 0;
            border-radius: inherit;
            padding: 2px;
            background: conic-gradient(
                from var(--notice-border-angle),
                rgba(255, 215, 0, 0) 0deg 125deg,
                rgba(255, 215, 0, 0.26) 136deg,
                #FFD700 146deg 154deg,
                rgba(255, 215, 0, 0.24) 164deg,
                rgba(255, 215, 0, 0) 180deg 305deg,
                rgba(255, 215, 0, 0.26) 316deg,
                #FFD700 326deg 334deg,
                rgba(255, 215, 0, 0.24) 344deg,
                rgba(255, 215, 0, 0) 360deg
            );
            -webkit-mask: linear-gradient(#000 0 0) content-box, linear-gradient(#000 0 0);
            -webkit-mask-composite: xor;
            mask-composite: exclude;
            animation: notice-border-run 4.8s linear infinite;
            pointer-events: none;
        }
        .notice-card::after {
            content: "";
            position: absolute;
            inset: 0;
            border-radius: inherit;
            box-shadow: inset 0 0 0 1px rgba(255, 215, 0, 0.14), 0 0 14px rgba(255, 215, 0, 0.12);
            pointer-events: none;
        }
        .notice-card > * {
            position: relative;
            z-index: 1;
        }
        @keyframes notice-border-run {
            from { --notice-border-angle: 0deg; }
            to { --notice-border-angle: 360deg; }
        }
        .notice-card.notice-text-gold { --notice-text: #E6C200; }
        .notice-card.notice-text-red { --notice-text: #ef4444; }
        .notice-card.notice-text-green { --notice-text: #22c55e; }
        .notice-card.notice-text-blue { --notice-text: #3b82f6; }
        .notice-title { font-weight: 700; font-size: 0.95rem; color: var(--notice-text); margin-bottom: 0.25rem; text-shadow: 0 0 1px rgba(0,0,0,0.6); letter-spacing: 0.3px; }
        .notice-desc { font-size: 0.85rem; color: var(--notice-text); line-height: 1.25rem; opacity: 0.92; text-shadow: 0 0 1px rgba(0,0,0,0.5); letter-spacing: 0.3px; }

        .status-access-grid { display: grid; grid-template-columns: repeat(2, minmax(0, 1fr)); gap: 1rem; margin-bottom: 1rem; }
        .status-access-grid .table-card { margin-bottom: 0; }

        .quick-nav-grid { display: grid; grid-template-columns: repeat(auto-fill, minmax(140px, 1fr)); gap: 0.75rem; }
        .quick-nav-card { background: #f8fafc; border: 1px solid #e2e8f0; border-radius: 10px; padding: 1rem; text-align: center; text-decoration: none; color: #1e293b; transition: transform 0.2s, border-color 0.2s, box-shadow 0.2s, background 0.2s; display: block; }
        .quick-nav-card:hover { transform: translateY(-2px); border-color: #cbd5e1; box-shadow: 0 8px 24px rgba(15,23,42,0.06); background: #fff; color: #1e293b; }
        .quick-nav-card .nav-icon { font-size: 1.5rem; margin-bottom: 0.35rem; opacity: 0.9; }
        .quick-nav-card .nav-label { font-size: 0.8125rem; font-weight: 500; }

        .status-text-approved { color: #15803d; }
        .status-text-rejected { color: #b91c1c; }
        .status-text-pending { color: #a16207; }
        .status-text-default { color: #334155; }

        @media (max-width: 768px) {
            .status-access-grid {
                grid-template-columns: 1fr;
                gap: 0.75rem;
            }

            .status-access-grid .table-card {
                padding: 1rem;
            }

            .quick-nav-grid {
                grid-template-columns: repeat(2, minmax(0, 1fr));
                gap: 0.6rem;
            }

            .quick-nav-card {
                padding: 0.75rem 0.5rem;
                border-radius: 8px;
            }

            .quick-nav-card .nav-icon {
                font-size: 1.25rem;
                margin-bottom: 0.25rem;
            }

            .quick-nav-card .nav-label {
                font-size: 0.78rem;
                line-height: 1.2;
            }

            .status-access-grid .fee-alert-card {
                padding: 0.9rem;
            }

            .status-access-grid .fee-alert-card .fee-row {
                align-items: flex-start;
                gap: 0.5rem;
                font-size: 0.875rem;
            }

            .status-access-grid .fee-alert-card .fee-row .label {
                flex: 1 1 auto;
                min-width: 0;
                line-height: 1.3;
            }

            .status-access-grid .fee-alert-card .fee-row .value {
                flex: 0 0 auto;
                text-align: right;
            }
        }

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

        .student-chat-card { background: #fff; border: 1px solid #e2e8f0; border-radius: 12px; box-shadow: 0 1px 2px rgba(15, 23, 42, 0.04); overflow: hidden; }
        .student-chat-head { padding: 0.85rem 1rem; border-bottom: 1px solid #e2e8f0; display: flex; align-items: center; justify-content: space-between; gap: 0.5rem; }
        .student-chat-title { font-size: 0.95rem; font-weight: 700; color: #0f172a; }
        .student-chat-sub { font-size: 0.78rem; color: #64748b; }
        .student-chat-log { min-height: 220px; max-height: 300px; overflow: auto; padding: 0.85rem; display: grid; gap: 0.45rem; align-content: start; }
        .student-chat-empty { color: #64748b; font-size: 0.82rem; }
        .student-chat-bubble { max-width: 78%; padding: 0.5rem 0.65rem; border-radius: 10px; font-size: 0.83rem; line-height: 1.35; border: 1px solid #e2e8f0; }
        .student-chat-bubble.admin { background: #f8fafc; justify-self: start; }
        .student-chat-bubble.student { background: #eff6ff; border-color: #bfdbfe; justify-self: end; }
        .student-chat-bubble.group { background: #fefce8; border-color: #fde68a; justify-self: center; max-width: 90%; }
        .student-chat-bubble .small { display: block; margin-top: 0.2rem; color: #64748b; font-size: 0.7rem; }
        .student-chat-compose { border-top: 1px solid #e2e8f0; padding: 0.75rem 0.85rem; display: flex; gap: 0.45rem; }
        .student-chat-input { flex: 1; border: 1px solid #cbd5e1; border-radius: 8px; padding: 0.48rem 0.6rem; font-size: 0.83rem; }
        .student-chat-card.sidebar-float-open {
            position: fixed;
            top: var(--student-chat-float-top, 88px);
            left: var(--student-chat-float-left, 270px);
            width: min(430px, calc(100vw - 300px));
            max-height: calc(100vh - 120px);
            margin: 0;
            z-index: 2500;
            box-shadow: 0 20px 45px rgba(15, 23, 42, 0.28);
        }
        .student-chat-card.sidebar-float-open .student-chat-log {
            max-height: calc(100vh - 290px);
        }

        @media (max-width: 1024px) {
            .student-chat-card.sidebar-float-open {
                left: 16px;
                top: 72px;
                width: calc(100vw - 32px);
            }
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
        .mt-1 { margin-top: 0.5rem; }

        @include('components.forms.admission-modal-styles')
@endsection

@section('sidebar_dynamic')
@endsection

@section('content')
        @php
            $introUrl = (string) ($introVideoUrl ?? '');
            $introIsYoutube = false;
            $youtubeId = null;
            if (trim($introUrl) !== '') {
                $host = (string) (parse_url($introUrl, PHP_URL_HOST) ?? '');
                $path = (string) (parse_url($introUrl, PHP_URL_PATH) ?? '');
                parse_str((string) (parse_url($introUrl, PHP_URL_QUERY) ?? ''), $q);
                if (str_contains($host, 'youtube.com') && !empty($q['v'])) {
                    $introIsYoutube = true;
                    $youtubeId = (string) $q['v'];
                } elseif (str_contains($host, 'youtu.be') && trim($path, '/') !== '') {
                    $introIsYoutube = true;
                    $youtubeId = trim($path, '/');
                }
            }
        @endphp

        @if(!empty($needsIntroVideo) && !empty($introUrl))
            <div id="introOverlay" class="intro-overlay" style="display:flex;" aria-hidden="false">
                <div class="intro-modal" role="dialog" aria-modal="true" aria-label="Intro Video">
                    <div class="intro-modal-head">
                        <div>
                            <div class="intro-modal-title">Intro Video</div>
                            <div class="intro-modal-sub">Please watch to continue</div>
                        </div>
                    </div>
                    <div class="intro-modal-body">
                        <div class="intro-video-wrap">
                            @if($introIsYoutube && !empty($youtubeId))
                                <iframe
                                    id="introYoutubeFrame"
                                    src="https://www.youtube.com/embed/{{ $youtubeId }}?autoplay=1&rel=0&modestbranding=1&playsinline=1&enablejsapi=1&origin={{ urlencode(url('/')) }}"
                                    title="Intro Video"
                                    allow="accelerometer; autoplay; clipboard-write; encrypted-media; gyroscope; picture-in-picture; web-share"
                                    allowfullscreen
                                ></iframe>
                                <div style="position:absolute; right:10px; bottom:10px; z-index:5;">
                                    <button type="button" id="introYoutubeDoneBtn" class="btn btn-primary">Continue</button>
                                </div>
                            @else
                                <video id="introVideoEl" controls controlsList="nodownload noplaybackrate" playsinline autoplay muted preload="auto">
                                    <source src="{{ $introUrl }}">
                                </video>
                            @endif
                        </div>
                    </div>
                </div>
            </div>
        @endif

        @if(!empty($showAdmissionPopup) && !empty($admissionUrl))
            <x-forms.admission-modal-shell :show-close-button="!empty($admissionPopupDismissible)">
                <x-forms.admission-form
                    :preview="false"
                    :admission-sessions="($admissionSessions ?? collect())"
                    :default-admission-session-id="($defaultAdmissionSessionId ?? null)"
                    :admission-prefill-programme-name="($admissionPrefillProgrammeName ?? '')"
                    :admission-prefill-candidate-name="($admissionPrefillCandidateName ?? '')"
                    :show-secondary-link="true"
                    :secondary-link-url="route('student.courses.index')"
                />
            </x-forms.admission-modal-shell>

            <x-forms.admission-form-scripts
                :preview="false"
                :submit-url="route('student.admission.modal.submit', [], false)"
            />
        @endif

        <div class="dashboard-header">
            <div style="display:flex; align-items:flex-start; justify-content:space-between; gap:12px; flex-wrap:wrap;">
                <div>
                    <h1>Student Dashboard</h1>
                    <p>Welcome, {{ auth()->user()->name ?? 'Student' }}</p>
                </div>
                <div style="margin-left:auto;">
                    @if(isset($brandName) || isset($brandLogo))
                        @include('partials.brand-header', ['brandName' => $brandName ?? null, 'brandLogo' => $brandLogo ?? null])
                    @endif
                </div>
            </div>
        </div>

        @if(isset($noticeBlocks) && $noticeBlocks instanceof \Illuminate\Support\Collection && $noticeBlocks->isNotEmpty())
            <div class="notice-grid">
                @foreach($noticeBlocks as $block)
                    @php
                        $bg = trim((string) ($block->bg_color ?? ''));
                        $style = $bg !== '' ? 'background:' . e($bg) . ';' : '';
                        $colorKey = strtolower((string) ($block->text_color ?? 'gold'));
                        $colorClass = in_array($colorKey, ['gold', 'red', 'green', 'blue'], true) ? 'notice-text-' . $colorKey : 'notice-text-gold';
                    @endphp
                    <div class="notice-card {{ $colorClass }}" style="{{ $style }}">
                        <div class="notice-title">{{ $block->title }}</div>
                        <div class="notice-desc">{{ $block->short_description }}</div>
                    </div>
                @endforeach
            </div>
        @endif

        @if(!empty($feeAlert))
        <div class="fee-alert-banner {{ str_contains($feeAlert, 'overdue') ? 'fee-alert-overdue' : '' }}" role="alert">
            {{ $feeAlert }}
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

        <div class="status-access-grid">
            <div class="table-card">
                <h3>Quick access</h3>
                <div class="quick-nav-grid">
                    <a class="quick-nav-card" href="{{ route('student.courses.index') }}"><span class="nav-icon">📚</span><span class="nav-label">My Courses</span></a>
                    <a class="quick-nav-card" href="{{ route('student.fees.index') }}"><span class="nav-icon">💰</span><span class="nav-label">My Fees</span></a>
                </div>
            </div>

            <div class="table-card">
                <h3>Form Status</h3>
                @php
                    $admissionStatusText = trim((string) ($admissionFormStatus ?? ''));
                    if ($admissionStatusText === '') {
                        $admissionStatusText = 'Not Submitted';
                    }
                    $admissionStatusNorm = strtolower($admissionStatusText);
                    $admissionStatusClass = $admissionStatusNorm === 'approved'
                        ? 'status-text-approved'
                        : ($admissionStatusNorm === 'rejected'
                            ? 'status-text-rejected'
                            : (in_array($admissionStatusNorm, ['not submitted', 'under_review', 'under review', 'pending'], true)
                                ? 'status-text-pending'
                                : 'status-text-default'));

                    $examStatusText = trim((string) ($mainExamFormStatus ?? ''));
                    if ($examStatusText === '') {
                        $examStatusText = 'Not Submitted';
                    }
                    $examStatusNorm = strtolower($examStatusText);
                    $examStatusClass = $examStatusNorm === 'approved'
                        ? 'status-text-approved'
                        : ($examStatusNorm === 'rejected'
                            ? 'status-text-rejected'
                            : (in_array($examStatusNorm, ['not submitted', 'under_review', 'under review', 'pending'], true)
                                ? 'status-text-pending'
                                : 'status-text-default'));
                @endphp
                <div class="fee-alert-card">
                    <div class="fee-row">
                        <span class="label">Admission Form</span>
                        <span class="value"><span class="badge {{ $admissionStatusClass }}">{{ ucfirst(str_replace('_', ' ', $admissionStatusText)) }}</span></span>
                    </div>
                    <div class="fee-row" style="margin-bottom:0;">
                        <span class="label">Main Exam Form</span>
                        <span class="value"><span class="badge {{ $examStatusClass }}">{{ ucfirst(str_replace('_', ' ', $examStatusText)) }}</span></span>
                    </div>
                    <div class="fee-row" style="margin-top:0.45rem; margin-bottom:0;">
                        <span class="label">Admission Session</span>
                        <span class="value">{{ $admissionSessionName ?: 'Not Assigned' }}</span>
                    </div>
                </div>
            </div>
        </div>

        @if(!empty($showMainExamStart) || !empty($showMainExamFill))
            <div class="table-card">
                <h3>Main University Exam</h3>

                @if(!empty($showMainExamStart) && !empty($mainExamCreds) && !empty($mainExamStartUrl))
                    <div class="fee-alert-card">
                        <div class="fee-row"><span class="label">Exam Link</span><span class="value"><a href="{{ $mainExamStartUrl }}" target="_blank" rel="noopener">Open</a></span></div>
                        <div class="fee-row"><span class="label">Exam ID</span><span class="value">{{ $mainExamCreds->exam_login_id ?? '—' }}</span></div>
                        <div class="fee-row"><span class="label">Password</span><span class="value">{{ $mainExamCreds->exam_login_password ?? '—' }}</span></div>
                        <div class="btn-wrap">
                            <a class="btn" style="background:#16a34a;" href="{{ $mainExamStartUrl }}" target="_blank" rel="noopener">Start Main Exam</a>
                        </div>
                    </div>
                @elseif(!empty($showMainExamFill) && !empty($mainExamFillUrl))
                    <div class="fee-alert-card">
                        <div style="color:#334155; font-size:0.95rem; line-height:1.4;">
                            Main exam form is open. Please fill the form and pay the exam fee.
                        </div>
                        <div class="btn-wrap">
                            <a class="btn" style="background:#16a34a;" href="{{ $mainExamFillUrl }}">Fill Exam Form</a>
                        </div>
                    </div>
                @endif
            </div>
        @endif

        <div class="table-card">
            <h3>My Learning</h3>
            @if($courses && $courses->count() > 0)
                <div class="learning-grid">
                    @foreach($courses as $enrollment)
                        <div class="learning-card">
                            <div class="course-name">{{ $enrollment->course?->title ?? '—' }}</div>
                            <div class="progress-wrap">
                                @php
                                    $p = $progressByCourseId[(int) ($enrollment->course_id ?? 0)] ?? null;
                                    $percent = $p ? (int) ($p->percent ?? 0) : 0;
                                    $completed = $p ? (int) ($p->completed ?? 0) : 0;
                                    $total = $p ? (int) ($p->total ?? 0) : 0;
                                @endphp
                                <div class="progress-bar"><div class="progress-fill" style="width: {{ $percent }}%;"></div></div>
                                <div class="progress-text">Progress: {{ $percent }}% ({{ $completed }}/{{ $total }})</div>
                            </div>
                            <div class="meta">
                                @php
                                    $enrollmentStatus = (string) ($enrollment->status ?? '');
                                    $badgeStatus = in_array($enrollmentStatus, ['active', 'enrolled'], true)
                                        ? 'active'
                                        : (($enrollmentStatus === 'completed') ? 'completed' : 'pending');
                                    $badgeLabel = in_array($enrollmentStatus, ['active', 'enrolled'], true)
                                        ? 'Active'
                                        : ($enrollmentStatus !== '' ? ucfirst($enrollmentStatus) : 'Pending');
                                @endphp
                                Status: <span class="badge badge-{{ $badgeStatus }}">{{ $badgeLabel }}</span><br>
                                Enrolled: {{ ($enrollment->enrolled_at ?? $enrollment->created_at) ? \Carbon\Carbon::parse(($enrollment->enrolled_at ?? $enrollment->created_at))->format('d M Y') : '—' }}<br>
                                @if(isset($enrollment->remaining_days) && $enrollment->remaining_days >= 0)
                                    Expires in: {{ (int) $enrollment->remaining_days }} day{{ ((int) $enrollment->remaining_days) === 1 ? '' : 's' }}
                                @else
                                    Expires in: —
                                @endif
                                Next class / activity: —
                            </div>
                            <div class="fee-details-toggle mt-1" data-fee-accordion>
                                <button type="button" class="btn btn-outline btn-sm fee-toggle-btn" data-fee-toggle aria-expanded="false">View Fee Details</button>
                                <div class="fee-details-content" hidden>
                                    @php $fee = $enrollment->studentFee; @endphp
                                    @if($fee)
                                        @php
                                            $additionalFee = (float) ($fee->additionalFees->sum('amount') ?? 0);
                                            $finalPayable = (float) ($fee->total_fee ?? 0) + $additionalFee;
                                        @endphp
                                        <div class="fee-alert-card mt-1">
                                            <div class="fee-row"><span class="label">Base</span><span class="value">₹{{ number_format((float) ($fee->total_fee ?? 0), 2) }}</span></div>
                                            @php
                                                $paid = (float) $fee->installments->where('status', 'paid')->sum(function($i) {
                                                    return (float) ($i->paid_amount ?? $i->amount ?? 0);
                                                });
                                                $pending = max(0, $finalPayable - $paid);
                                            @endphp
                                            <div class="fee-row"><span class="label">Paid</span><span class="value">₹{{ number_format($paid, 2) }}</span></div>
                                            <div class="fee-row"><span class="label">Pending</span><span class="value">₹{{ number_format($pending, 2) }}</span></div>
                                            @if($fee->installments->isNotEmpty())
                                                <div style="margin-top: 0.5rem; font-size: 0.8125rem; color: #64748b;">Installments:</div>
                                                <ul style="list-style: none; padding: 0; margin: 0.25rem 0 0; font-size: 0.8125rem;">
                                                    @php
                                                        $sortedInstallments = $fee->installments
                                                            ->sortBy(function ($i) {
                                                                return ($i->due_date ? $i->due_date->format('Y-m-d') : '9999-12-31') . '_' . str_pad((string) ($i->installment_no ?? 0), 6, '0', STR_PAD_LEFT);
                                                            })
                                                            ->values();
                                                    @endphp
                                                    @if($sortedInstallments->isEmpty())
                                                        <li>—</li>
                                                    @else
                                                        @foreach($sortedInstallments as $installment)
                                                            @php
                                                                $statusRaw = (string) ($installment->status ?? 'pending');
                                                                $dueState = method_exists($installment, 'dueState') ? $installment->dueState() : 'upcoming';
                                                                $dueLabel = $statusRaw === 'paid'
                                                                    ? 'paid'
                                                                    : ($dueState === 'overdue' ? 'overdue' : ($dueState === 'due_today' ? 'due today' : 'upcoming'));
                                                                $displayAmount = $statusRaw === 'paid'
                                                                    ? (float) ($installment->paid_amount ?? $installment->amount ?? 0)
                                                                    : (float) ($installment->amount ?? 0);
                                                            @endphp
                                                            <li>
                                                                #{{ (int) ($installment->installment_no ?? 0) }}
                                                                — {{ $installment->due_date ? $installment->due_date->format('d M Y') : '—' }}
                                                                — ₹{{ number_format($displayAmount, 2) }}
                                                                ({{ $dueLabel }})
                                                            </li>
                                                        @endforeach
                                                    @endif
                                                </ul>
                                            @endif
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
                <p class="empty-state">No courses enrolled.</p>
            @endif
        </div>

        <div class="table-card">
            <h3>All Active Courses</h3>
            @if(($courseCards ?? collect())->count() > 0)
                <div class="learning-grid">
                    @foreach($courseCards as $card)
                        @php
                            $course = $card->course;
                            $state = (string) ($card->state ?? 'not_enrolled');
                        @endphp
                        <div class="learning-card">
                            <div class="course-name">{{ $course?->title ?? '—' }}</div>
                            <div class="meta">
                                Instructor: {{ $course?->admin?->name ?? '—' }}<br>
                                Admission Fee: ₹{{ number_format((float) ($course?->admission_fee ?? 0), 2) }}<br>
                                Duration: {{ (int) ($course?->duration_months ?? 0) > 0 ? ((int) $course->duration_months . ' days') : '—' }}
                            </div>

                            @if($state === 'enrolled_active')
                                <div class="course-actions" style="display:flex; gap:10px; flex-wrap:wrap; align-items:center;">
                                    <span class="badge badge-active">Continue</span>
                                    <a class="btn" style="background:#16a34a;" href="{{ route('student.courses.lessons.index', $course) }}">Continue Course</a>
                                </div>
                            @elseif($state === 'pending')
                                <div class="course-actions" style="display:flex; gap:10px; flex-wrap:wrap; align-items:center;">
                                    <span class="badge badge-pending">Pending Payment</span>
                                    <a class="btn" href="{{ route('student.fees.index') }}">Pay First Installment</a>
                                </div>
                            @elseif($state === 'expired')
                                <div class="course-actions" style="display:flex; gap:10px; flex-wrap:wrap; align-items:center;">
                                    <span class="badge" style="background:#fee2e2; color:#991b1b;">Access Expired</span>
                                </div>
                            @else
                                <div class="course-actions" style="display:flex; gap:10px; flex-wrap:wrap; align-items:center;">
                                    <form method="POST" action="{{ route('student.courses.enroll', $course) }}" style="display:inline;">
                                        @csrf
                                        <button type="submit" class="btn">Enroll Now</button>
                                    </form>
                                </div>
                            @endif
                        </div>
                    @endforeach
                </div>
            @else
                <p class="empty-state">No active courses available.</p>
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
                    $nextCourseInstallment = null;
                    $payInstallmentUrl = null;
                    foreach ($courses ?? [] as $enrollment) {
                        $fee = $enrollment->studentFee;
                        if (!$fee) continue;

                        $courseNext = $fee->installments
                            ->where('status', 'pending')
                            ->sortBy(function ($i) {
                                return str_pad((string) ((int) ($i->installment_no ?? 0)), 6, '0', STR_PAD_LEFT) . '_' . str_pad((string) ((int) ($i->id ?? 0)), 10, '0', STR_PAD_LEFT);
                            })
                            ->first();

                        if ($courseNext) {
                            $nextCourseInstallment = $courseNext;
                            $payInstallmentUrl = route('student.pay', $courseNext);
                            break;
                        }
                    }
                    $courseEmi = (float) ($nextCourseInstallment->amount ?? 0);
                    $totalPayable = round($courseEmi, 2);
                @endphp
                @if($nextCourseInstallment)
                    <div class="fee-row"><span class="label">Next Installment</span><span class="value">Ready</span></div>
                    <div class="fee-row"><span class="label">Course EMI</span><span class="value">₹{{ number_format($courseEmi, 2) }}</span></div>
                    <div class="fee-row"><span class="label">Total Payable</span><span class="value">₹{{ number_format($totalPayable, 2) }}</span></div>
                    @if($payInstallmentUrl)
                        <div style="margin-top: 0.65rem;">
                            <a class="btn" style="background:#2563eb;" href="{{ $payInstallmentUrl }}">Pay Now</a>
                        </div>
                    @endif
                @else
                    <div class="fee-row"><span class="label">Next Installment</span><span class="value">—</span></div>
                @endif
            </div>
        </div>

        <div class="table-card">
            <h3>Active Computer Request</h3>
            <div class="fee-alert-card">
                @if(!empty($computerModuleCard))
                    <div class="fee-row"><span class="label">Request ID</span><span class="value">#{{ (int) ($computerModuleCard->request_id ?? 0) }}</span></div>
                    <div class="fee-row"><span class="label">Course</span><span class="value">{{ (string) ($computerModuleCard->course_title ?? 'N/A') }}</span></div>
                    <div class="fee-row"><span class="label">Status</span><span class="value">{{ ucfirst(str_replace('_', ' ', (string) ($computerModuleCard->status ?? 'pending'))) }}</span></div>
                    <div class="fee-row"><span class="label">Deposit</span><span class="value">{{ (bool) ($computerModuleCard->deposit_paid ?? false) ? 'Paid' : 'Pending' }}</span></div>
                    <div class="fee-row"><span class="label">Installment Progress</span><span class="value">{{ (int) ($computerModuleCard->paid_installments ?? 0) }}/{{ (int) ($computerModuleCard->total_installments ?? 0) }}</span></div>
                    <div class="fee-row"><span class="label">Pending Installments</span><span class="value">{{ (int) ($computerModuleCard->pending_installments ?? 0) }}</span></div>
                    <div class="fee-row"><span class="label">Pending Amount</span><span class="value">₹{{ number_format((float) ($computerModuleCard->pending_amount ?? 0), 2) }}</span></div>
                    @php
                        $nextComputerPending = $computerModuleCard->next_pending_installment ?? null;
                    @endphp
                    @if($nextComputerPending)
                        <div class="fee-row"><span class="label">Next Computer EMI</span><span class="value">#{{ (int) ($nextComputerPending->installment_number ?? 0) }} - ₹{{ number_format((float) ($nextComputerPending->amount ?? 0), 2) }}</span></div>
                        <div class="fee-row"><span class="label">Next EMI Due Date</span><span class="value">{{ !empty($nextComputerPending->due_date) ? $nextComputerPending->due_date->format('d M Y') : 'N/A' }}</span></div>
                    @endif
                    @if(!empty($computerModuleCard->expected_delivery_message))
                        <div class="fee-row"><span class="label">Delivery</span><span class="value">{{ (string) ($computerModuleCard->expected_delivery_message ?? '') }}</span></div>
                    @endif
                    @if(($computerModuleCard->delivery_mode ?? 'courier') === 'pickup')
                        <div class="fee-row"><span class="label">Pickup</span><span class="value">Collect from assigned center.</span></div>
                    @else
                        @if(!empty($computerModuleCard->delivery_address))
                            <div class="fee-row"><span class="label">Address</span><span class="value">{{ (string) ($computerModuleCard->delivery_address ?? '') }}</span></div>
                        @endif
                        @if(!empty($computerModuleCard->courier_tracking_id))
                            <div class="fee-row"><span class="label">Tracking ID</span><span class="value">{{ (string) ($computerModuleCard->courier_tracking_id ?? '') }}</span></div>
                        @endif
                    @endif
                    @if(($computerModuleCard->return_countdown_days ?? null) !== null)
                        <div class="fee-row"><span class="label">Return Countdown</span><span class="value">{{ (int) ($computerModuleCard->return_countdown_days ?? 0) }} day(s)</span></div>
                    @endif

                    <details style="margin-top:10px; border-top:1px solid #e2e8f0; padding-top:10px;">
                        <summary style="font-size:13px; font-weight:700; color:#0f172a; cursor:pointer;">Computer Installment Details ({{ collect($computerModuleCard->installments ?? [])->count() }})</summary>
                        <div style="margin-top:8px;">
                            @if(collect($computerModuleCard->installments ?? [])->isNotEmpty())
                                @foreach(($computerModuleCard->installments ?? []) as $emi)
                                    @php
                                        $emiStatusLabel = (string) ($emi->status_label ?? 'Pending');
                                        $emiStatusColor = $emiStatusLabel === 'Paid'
                                            ? '#166534'
                                            : ($emiStatusLabel === 'Overdue' ? '#991b1b' : '#92400e');
                                        $emiStatusBg = $emiStatusLabel === 'Paid'
                                            ? '#f0fdf4'
                                            : ($emiStatusLabel === 'Overdue' ? '#fef2f2' : '#fffbeb');
                                        $emiStatusBorder = $emiStatusLabel === 'Paid'
                                            ? '#86efac'
                                            : ($emiStatusLabel === 'Overdue' ? '#fca5a5' : '#fcd34d');
                                    @endphp
                                    <div style="padding:8px 0; @if(!$loop->last) border-bottom:1px dashed #e2e8f0; @endif">
                                        <div class="fee-row"><span class="label">Installment #{{ (int) ($emi->installment_number ?? 0) }}</span><span class="value">₹{{ number_format((float) ($emi->amount ?? 0), 2) }}</span></div>
                                        <div class="fee-row"><span class="label">Status</span><span class="value" style="color:{{ $emiStatusColor }}; background:{{ $emiStatusBg }}; border:1px solid {{ $emiStatusBorder }}; padding:2px 8px; border-radius:999px; font-size:12px;">{{ $emiStatusLabel }}</span></div>
                                        <div class="fee-row"><span class="label">Due Date</span><span class="value">{{ !empty($emi->due_date) ? $emi->due_date->format('d M Y') : 'N/A' }}</span></div>
                                        <div class="fee-row"><span class="label">Paid Date</span><span class="value">{{ !empty($emi->paid_at) ? $emi->paid_at->format('d M Y h:i A') : 'N/A' }}</span></div>
                                    </div>
                                @endforeach
                            @else
                                <div class="fee-row"><span class="label">Details</span><span class="value">No computer installments found.</span></div>
                            @endif
                        </div>
                    </details>
                @else
                    <div class="fee-row"><span class="label">Status</span><span class="value">No active request</span></div>
                    <div class="fee-row"><span class="label">Info</span><span class="value">Active statuses only appear here. Completed refunds are listed below.</span></div>
                @endif
            </div>
        </div>

        <div class="table-card">
            <h3>Completed Computer Requests</h3>
            <div class="fee-alert-card">
                @forelse(($completedComputerModuleRequests ?? []) as $completedRequest)
                    <div style="padding:10px 0; @if(!$loop->last) border-bottom:1px solid #e2e8f0; @endif">
                        <div class="fee-row"><span class="label">Request ID</span><span class="value">#{{ (int) ($completedRequest->request_id ?? 0) }}</span></div>
                        <div class="fee-row"><span class="label">Course</span><span class="value">{{ (string) ($completedRequest->course_title ?? 'N/A') }}</span></div>
                        <div class="fee-row"><span class="label">Status</span><span class="value">Refund completed</span></div>
                        <div style="margin:4px 0 10px; padding:8px 10px; border-radius:8px; background:#ecfdf5; border:1px solid #bbf7d0; color:#166534; font-size:13px;">
                            <strong>Status: Refund completed</strong><br>
                            Refund ₹{{ number_format((float) ($completedRequest->refund_amount ?? 0), 2) }} processed successfully.
                        </div>
                        <div class="fee-row"><span class="label">Delivery Mode</span><span class="value">{{ ucfirst((string) ($completedRequest->delivery_mode ?? 'courier')) }}</span></div>
                        <div class="fee-row"><span class="label">Deposit Amount</span><span class="value">₹{{ number_format((float) ($completedRequest->deposit_amount ?? 0), 2) }}</span></div>
                        <div class="fee-row"><span class="label">Refund Amount</span><span class="value">₹{{ number_format((float) ($completedRequest->refund_amount ?? 0), 2) }}</span></div>
                        <div class="fee-row"><span class="label">Refund Transaction Ref</span><span class="value">{{ (string) ($completedRequest->refund_transaction_ref ?? '') !== '' ? (string) $completedRequest->refund_transaction_ref : '—' }}</span></div>
                        <div class="fee-row"><span class="label">Return Date</span><span class="value">{{ !empty($completedRequest->return_date) ? $completedRequest->return_date->format('d M Y') : '—' }}</span></div>
                        <div class="fee-row"><span class="label">Refund Date</span><span class="value">{{ !empty($completedRequest->refund_date) ? $completedRequest->refund_date->format('d M Y') : '—' }}</span></div>
                    </div>
                @empty
                    <div class="fee-row"><span class="label">Status</span><span class="value">No completed computer requests.</span></div>
                @endforelse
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

        <div class="student-chat-card" id="studentLiveChatRoot">
            <div class="student-chat-head">
                <div>
                    <div class="student-chat-title">Live Chat with Admin</div>
                    <div class="student-chat-sub" id="studentChatAdminName">Connecting...</div>
                </div>
                <div style="display:flex; align-items:center; gap:0.5rem;">
                    <span class="student-chat-sub">Only Admin chat allowed</span>
                    <span class="student-chat-sub" id="studentChatStatus">Closed</span>
                </div>
            </div>
            <div id="studentChatBody" style="display:none;">
            <div class="student-chat-log" id="studentChatLog">
                <div class="student-chat-empty">Loading chat...</div>
            </div>
            <form class="student-chat-compose" id="studentChatForm">
                <input class="student-chat-input" id="studentChatMessage" type="text" maxlength="1000" placeholder="Type your message to AI assistant...">
                <button class="btn btn-primary" type="submit">Send</button>
            </form>
            </div>
        </div>

        <div style="margin-top:0.9rem; display:flex; justify-content:center;">
            <a class="btn" style="background:#0f766e;" href="{{ route('student.computer-module.index') }}">Open Computer Module</a>
        </div>
@endsection

@section('scripts')
    @if(!empty($needsIntroVideo) && !empty($introUrl))
        <script>
            (function () {
                const overlay = document.getElementById('introOverlay');
                if (!overlay) return;

                function showOverlay() {
                    overlay.style.display = 'flex';
                    overlay.setAttribute('aria-hidden', 'false');
                }

                let introCompleting = false;
                async function markIntroComplete() {
                    if (introCompleting) {
                        return;
                    }
                    introCompleting = true;

                    try {
                        const res = await fetch("{{ route('student.intro-video.complete') }}", {
                            method: 'POST',
                            headers: {
                                'Content-Type': 'application/json',
                                'X-CSRF-TOKEN': "{{ csrf_token() }}",
                                'Accept': 'application/json'
                            },
                            body: JSON.stringify({})
                        });

                        if (!res.ok) {
                            introCompleting = false;
                            return;
                        }

                        window.location.reload();
                    } catch (e) {
                        introCompleting = false;
                    }
                }

                setTimeout(function () {
                    showOverlay();

                    const video = document.getElementById('introVideoEl');
                    if (video) {
                        try { video.currentTime = 0; } catch (e) {}
                        video.muted = true;
                        video.setAttribute('muted', 'muted');

                        video.addEventListener('ended', function () {
                            markIntroComplete();
                        });

                        video.addEventListener('timeupdate', function () {
                            const duration = Number(video.duration || 0);
                            const current = Number(video.currentTime || 0);
                            if (duration > 0 && (duration - current) <= 0.35) {
                                markIntroComplete();
                            }
                        });

                        const attemptPlay = function () {
                            const p = video.play();
                            if (p && typeof p.catch === 'function') {
                                p.catch(function () {});
                            }
                        };

                        attemptPlay();
                        video.addEventListener('loadedmetadata', attemptPlay, { once: true });
                        video.addEventListener('canplay', attemptPlay, { once: true });

                        video.addEventListener('error', function () {
                            if (video.parentNode) {
                                const note = document.createElement('div');
                                note.style.cssText = 'margin-top:8px;color:#fca5a5;font-size:12px;';
                                note.textContent = 'Video load issue. Check intro video URL format (prefer direct MP4 link).';
                                video.parentNode.appendChild(note);
                            }
                        }, { once: true });
                    }
                }, 2000);

                document.addEventListener('keydown', function (e) {
                    const key = String(e.key || '').toLowerCase();
                    if (e.keyCode === 123 || (e.ctrlKey && key === 'u') || (e.ctrlKey && e.shiftKey && key === 'i')) {
                        e.preventDefault();
                        e.stopPropagation();
                        return;
                    }

                    if (overlay.style.display === 'flex' && (e.key === 'Escape' || e.keyCode === 27)) {
                        e.preventDefault();
                        e.stopPropagation();
                    }
                }, true);

                @if($introIsYoutube && !empty($youtubeId))
                const introYoutubeDoneBtn = document.getElementById('introYoutubeDoneBtn');
                if (introYoutubeDoneBtn) {
                    introYoutubeDoneBtn.addEventListener('click', function () {
                        markIntroComplete();
                    });
                }

                const introYoutubeFrame = document.getElementById('introYoutubeFrame');
                if (introYoutubeFrame) {
                    const mountYoutubeEndListener = function () {
                        if (!(window.YT && typeof window.YT.Player === 'function')) {
                            return false;
                        }

                        try {
                            const ytPlayer = new window.YT.Player('introYoutubeFrame', {
                                playerVars: {
                                    autoplay: 1,
                                    rel: 0,
                                    modestbranding: 1,
                                    playsinline: 1
                                },
                                events: {
                                    onReady: function (event) {
                                        try {
                                            if (event && event.target && typeof event.target.playVideo === 'function') {
                                                event.target.playVideo();
                                            }
                                        } catch (e) {}
                                    },
                                    onStateChange: function (event) {
                                        if (window.YT && window.YT.PlayerState && event && event.data === window.YT.PlayerState.ENDED) {
                                            markIntroComplete();
                                        }
                                    }
                                }
                            });

                            if (!ytPlayer) {
                                return false;
                            }

                            return true;
                        } catch (e) {
                            return false;
                        }
                    };

                    const tryMount = function () {
                        if (mountYoutubeEndListener()) {
                            return;
                        }

                        const hasApiScript = !!document.querySelector('script[src="https://www.youtube.com/iframe_api"]');
                        if (!hasApiScript) {
                            const tag = document.createElement('script');
                            tag.src = 'https://www.youtube.com/iframe_api';
                            document.head.appendChild(tag);
                        }

                        const prevReady = window.onYouTubeIframeAPIReady;
                        window.onYouTubeIframeAPIReady = function () {
                            if (typeof prevReady === 'function') {
                                try { prevReady(); } catch (e) {}
                            }
                            mountYoutubeEndListener();
                        };

                        let mountRetryCount = 0;
                        const retryTimer = setInterval(function () {
                            mountRetryCount += 1;
                            if (mountYoutubeEndListener() || mountRetryCount >= 20) {
                                clearInterval(retryTimer);
                            }
                        }, 500);
                    };

                    tryMount();
                }
                @endif

            })();
        </script>
    @endif

    <script>
        (function () {
            const studentLiveChatRoot = document.getElementById('studentLiveChatRoot');
            if (!studentLiveChatRoot) {
                return;
            }

            const studentChatLog = document.getElementById('studentChatLog');
            const studentChatForm = document.getElementById('studentChatForm');
            const studentChatMessage = document.getElementById('studentChatMessage');
            const studentChatAdminName = document.getElementById('studentChatAdminName');
            const studentChatBody = document.getElementById('studentChatBody');
            const studentChatStatus = document.getElementById('studentChatStatus');
            const sidebarChatLink = document.getElementById('studentSidebarChatLink');
            const studentChatSendButton = studentChatForm ? studentChatForm.querySelector('button[type="submit"]') : null;
            let studentChatInitialized = false;
            let studentChatPollHandle = null;
            let currentAiSessionId = null;
            let sendingStudentMessage = false;

            if (!studentChatBody) {
                return;
            }

            const esc = function (text) {
                return String(text || '')
                    .replace(/&/g, '&amp;')
                    .replace(/</g, '&lt;')
                    .replace(/>/g, '&gt;')
                    .replace(/"/g, '&quot;')
                    .replace(/'/g, '&#039;');
            };

            const formatTime = function (ts) {
                if (!ts) return '';
                const d = new Date(String(ts).replace(' ', 'T'));
                if (Number.isNaN(d.getTime())) return '';
                return d.toLocaleString();
            };

            const renderStudentMessages = function (payload) {
                const messages = payload && payload.messages ? payload.messages : [];

                studentChatAdminName.textContent = 'AI Assistant';

                if (!messages.length) {
                    studentChatLog.innerHTML = '<div class="student-chat-empty">No messages yet.</div>';
                    return;
                }

                studentChatLog.innerHTML = messages.map(function (m) {
                    const cls = m.sender_type === 'student' ? 'student' : 'admin';
                    const senderName = m.sender_type === 'student' ? 'You' : 'AI Assistant';

                    return '<div class="student-chat-bubble ' + cls + '">' + esc(m.message)
                        + '<span class="small">' + esc(senderName) + ' • ' + esc(formatTime(m.created_at)) + '</span></div>';
                }).join('');

                studentChatLog.scrollTop = studentChatLog.scrollHeight;
            };

            const loadStudentMessages = function () {
                if (!currentAiSessionId) {
                    studentChatAdminName.textContent = 'AI Assistant';
                    studentChatLog.innerHTML = '<div class="student-chat-empty">Start chat by typing a message.</div>';
                    return;
                }

                const historyUrl = "{{ route('student.ai.history', ['session' => '__SESSION__']) }}".replace('__SESSION__', String(currentAiSessionId));
                fetch(historyUrl, { headers: { 'Accept': 'application/json' } })
                    .then(function (r) { return r.json(); })
                    .then(function (data) {
                        renderStudentMessages(data && data.success ? data : { messages: [] });
                    })
                    .catch(function () {
                        studentChatLog.innerHTML = '<div class="student-chat-empty">Unable to load chat.</div>';
                    });
            };

            const applySidebarFloatingPosition = function () {
                const fallbackTop = 88;
                const fallbackLeft = 270;

                if (!sidebarChatLink) {
                    studentLiveChatRoot.style.setProperty('--student-chat-float-top', fallbackTop + 'px');
                    studentLiveChatRoot.style.setProperty('--student-chat-float-left', fallbackLeft + 'px');
                    return;
                }

                const rect = sidebarChatLink.getBoundingClientRect();
                const top = Math.max(72, Math.min(rect.top - 12, window.innerHeight - 420));
                const left = Math.max(230, rect.right + 12);

                studentLiveChatRoot.style.setProperty('--student-chat-float-top', top + 'px');
                studentLiveChatRoot.style.setProperty('--student-chat-float-left', left + 'px');
            };

            const openStudentChat = function (useSidebarFloating) {
                if (useSidebarFloating) {
                    studentLiveChatRoot.classList.add('sidebar-float-open');
                    applySidebarFloatingPosition();
                } else {
                    studentLiveChatRoot.classList.remove('sidebar-float-open');
                }

                studentChatBody.style.display = 'block';
                if (studentChatStatus) {
                    studentChatStatus.textContent = 'Open';
                }

                if (!studentChatInitialized) {
                    studentChatInitialized = true;
                    loadStudentMessages();
                    startStudentChatPolling();
                }
            };

            const closeStudentChat = function () {
                studentChatBody.style.display = 'none';
                studentLiveChatRoot.classList.remove('sidebar-float-open');
                if (studentChatStatus) {
                    studentChatStatus.textContent = 'Closed';
                }
            };

            studentChatForm.addEventListener('submit', function (e) {
                e.preventDefault();
                const text = (studentChatMessage.value || '').trim();
                if (!text) return;
                if (sendingStudentMessage) return;

                sendingStudentMessage = true;
                if (studentChatSendButton) {
                    studentChatSendButton.disabled = true;
                }
                if (studentChatStatus) {
                    studentChatStatus.textContent = 'Sending...';
                }

                fetch("{{ route('student.ai.chat') }}", {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'X-CSRF-TOKEN': "{{ csrf_token() }}",
                        'Accept': 'application/json'
                    },
                    body: JSON.stringify({ message: text, session_id: currentAiSessionId })
                }).then(function (r) {
                    return r.json().then(function (data) {
                        if (!r.ok) {
                            const message = data && (data.error || data.message)
                                ? (data.error || data.message)
                                : 'Unable to send message.';
                            throw new Error(message);
                        }
                        return data;
                    });
                }).then(function (data) {
                    if (!data || data.success !== true) {
                        throw new Error('send failed');
                    }

                    currentAiSessionId = data.session_id || currentAiSessionId;
                    studentChatMessage.value = '';
                    loadStudentMessages();
                    if (studentChatStatus) {
                        studentChatStatus.textContent = 'Open';
                    }
                }).catch(function (err) {
                    studentChatLog.innerHTML = '<div class="student-chat-empty">' + esc(err && err.message ? err.message : 'Unable to send message.') + '</div>';
                    if (studentChatStatus) {
                        studentChatStatus.textContent = 'Send failed';
                    }
                }).finally(function () {
                    sendingStudentMessage = false;
                    if (studentChatSendButton) {
                        studentChatSendButton.disabled = false;
                    }
                });
            });

            const startStudentChatPolling = function () {
                if (studentChatPollHandle) {
                    return;
                }

                studentChatPollHandle = setInterval(loadStudentMessages, 5000);
            };

            const toggleStudentChatFromSidebar = function () {
                const isOpen = studentChatBody.style.display !== 'none';
                if (isOpen) {
                    closeStudentChat();
                    return;
                }

                openStudentChat(true);
            };

            window.__toggleStudentSidebarChat = toggleStudentChatFromSidebar;

            window.addEventListener('student-sidebar-chat-toggle', function () {
                toggleStudentChatFromSidebar();
            });

            window.addEventListener('resize', function () {
                if (studentLiveChatRoot.classList.contains('sidebar-float-open')) {
                    applySidebarFloatingPosition();
                }
            });

            let openFromSidebar = false;
            try {
                openFromSidebar = sessionStorage.getItem('student_open_chat_from_sidebar') === '1';
                if (openFromSidebar) {
                    sessionStorage.removeItem('student_open_chat_from_sidebar');
                }
            } catch (err) {
                openFromSidebar = false;
            }

            if (openFromSidebar || window.location.hash === '#studentLiveChatRoot') {
                openStudentChat(openFromSidebar);
            }
        })();
    </script>
@endsection
