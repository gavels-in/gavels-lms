@extends('student.layouts.app')

@php
    $lesson = $lesson ?? ($courseLesson ?? null);
@endphp

@section('title', $lesson->title)

@section('styles')
        .card h2 { font-size: 1rem; font-weight: 800; color: var(--text); margin-bottom: 0.75rem; letter-spacing: -0.01em; }
        .card-divider { height: 1px; background: #f1f5f9; margin: 0.75rem -1.25rem 1rem; }

        .card-head { display: flex; align-items: flex-start; justify-content: space-between; flex-wrap: wrap; gap: 0.75rem; margin-bottom: 1rem; }
        .card-head h2 { margin-bottom: 0; }

        .video-16x9 { position: relative; width: 100%; padding-top: 56.25%; background: #000; border-radius: var(--radius); overflow: hidden; }
        .video-16x9 iframe,
        .video-16x9 .lesson-yt-shell { position: absolute; inset: 0; width: 100%; height: 100%; border: 0; }
        .lesson-yt-loading {
            position: absolute;
            inset: 0;
            z-index: 2;
            display: flex;
            align-items: center;
            justify-content: center;
            pointer-events: none;
            color: rgba(226, 232, 240, 0.92);
            font-size: 0.78rem;
            letter-spacing: 0.08em;
            text-transform: uppercase;
            transition: opacity 0.22s ease, visibility 0.22s ease;
        }
        .lesson-yt-shell[data-player-ready="1"] .lesson-yt-loading {
            opacity: 0;
            visibility: hidden;
        }
        .lesson-yt-shell iframe { z-index: 1; background: #000; }
        .lesson-yt-shell #lessonYtPlayer { position: absolute; inset: 0; width: 100%; height: 100%; z-index: 1; background: #000; }
        .lesson-yt-shell iframe { position: absolute; inset: 0; width: 100%; height: 100%; border: 0; }
        .lesson-yt-shell,
        .lesson-yt-shell * {
            -webkit-touch-callout: none;
            user-select: none;
        }
        .lesson-yt-top-overlay {
            position: absolute;
            inset: 0;
            z-index: 4;
            background: transparent;
            pointer-events: none;
        }
        .lesson-yt-controls {
            position: absolute;
            left: 0;
            right: 0;
            bottom: 0;
            z-index: 5;
            display: flex;
            gap: 0.5rem;
            flex-wrap: wrap;
            align-items: center;
            padding: 0.6rem;
            background: linear-gradient(to top, rgba(0, 0, 0, 0.78), rgba(0, 0, 0, 0.35), rgba(0, 0, 0, 0));
        }
        .lesson-yt-btn,
        .lesson-yt-speed {
            border: 1px solid #9ca3af;
            border-radius: 6px;
            background: rgba(255, 255, 255, 0.78);
            color: #111827;
            font-size: 0.82rem;
            font-weight: 600;
            line-height: 1;
            min-height: 34px;
            min-width: 84px;
            padding: 0.45rem 0.72rem;
            cursor: pointer;
        }
        .lesson-yt-icon-btn {
            min-width: 44px;
            padding-inline: 0.6rem;
            font-size: 0.95rem;
        }
        .lesson-yt-btn:hover,
        .lesson-yt-speed:hover { border-color: #6b7280; background: rgba(255, 255, 255, 0.94); }
        .lesson-yt-controls .spacer { flex: 1 1 auto; }
        .lesson-yt-action-buttons { display: flex; gap: 0.5rem; flex-wrap: wrap; align-items: center; }
        .lesson-yt-action-buttons.is-hidden { display: none; }
        .lesson-yt-volume-wrap {
            display: inline-flex;
            align-items: center;
            gap: 0.35rem;
            padding: 0;
            border: 0;
            background: transparent;
            min-height: 34px;
        }
        .lesson-yt-volume {
            width: 82px;
            accent-color: #0ea5e9;
            cursor: pointer;
        }
        .lesson-yt-watermark-layer {
            position: absolute;
            inset: 0;
            z-index: 3;
            pointer-events: none;
            user-select: none;
            -webkit-user-select: none;
            overflow: hidden;
        }
        .lesson-yt-watermark {
            position: absolute;
            left: 0;
            top: 0;
            opacity: 0.2;
            color: #f8fafc;
            font-size: clamp(0.62rem, 1.25vw, 0.82rem);
            font-weight: 700;
            letter-spacing: 0.06em;
            white-space: nowrap;
            text-shadow: 0 1px 2px rgba(15, 23, 42, 0.5);
            transform: translate3d(0, 0, 0);
        }
        .lesson-yt-progress-container { width: 100%; display: flex; align-items: center; gap: 0.55rem; margin-bottom: 0.2rem; }
        .lesson-yt-progress-track {
            position: relative;
            flex: 1 1 auto;
            height: 7px;
            border-radius: 999px;
            background: rgba(148, 163, 184, 0.35);
            cursor: pointer;
            overflow: hidden;
        }
        .lesson-yt-progress-fill {
            position: absolute;
            left: 0;
            top: 0;
            bottom: 0;
            width: 0%;
            border-radius: inherit;
            background: linear-gradient(90deg, #38bdf8, #0ea5e9);
        }
        .lesson-yt-progress-handle {
            position: absolute;
            top: 50%;
            left: 0%;
            width: 12px;
            height: 12px;
            border-radius: 50%;
            background: #e2e8f0;
            border: 2px solid #0f172a;
            transform: translate(-50%, -50%);
            pointer-events: none;
            box-shadow: 0 1px 3px rgba(2, 6, 23, 0.35);
        }
        .lesson-yt-time-display {
            flex-shrink: 0;
            min-width: 94px;
            text-align: right;
            font-size: 0.72rem;
            letter-spacing: 0.02em;
            color: #cbd5e1;
            font-variant-numeric: tabular-nums;
        }

        @media (max-width: 640px) {
            .lesson-yt-controls { gap: 0.4rem; padding: 0.52rem; }
            .lesson-yt-btn,
            .lesson-yt-speed { font-size: 0.72rem; min-width: 70px; padding: 0.34rem 0.5rem; }
            .lesson-yt-icon-btn { min-width: 42px; padding-inline: 0.5rem; font-size: 0.85rem; }
            .lesson-yt-volume { width: 66px; }
            .lesson-yt-progress-container { gap: 0.45rem; }
            .lesson-yt-time-display { min-width: 86px; font-size: 0.68rem; }

            .pdf-frame { display: none !important; }
            .pdf-mobile-fallback { display: block !important; }
        }

        .pdf-frame { width: 100%; height: min(75vh, 860px); border: 1px solid var(--border); border-radius: var(--radius); overflow: hidden; background: #fff; }
        .pdf-frame iframe { width: 100%; height: 100%; border: 0; }
        .pdf-mobile-fallback {
            display: none;
            margin-top: 0.75rem;
            padding: 0.9rem;
            border: 1px dashed #cbd5e1;
            border-radius: var(--radius);
            background: #f8fafc;
            color: #334155;
        }
        .pdf-mobile-actions {
            display: flex;
            gap: 0.55rem;
            flex-wrap: wrap;
            margin-top: 0.6rem;
        }
        .pdf-inline-viewer {
            margin-top: 0.75rem;
            border: 1px solid var(--border);
            border-radius: var(--radius);
            background: #fff;
            overflow: hidden;
        }
        .pdf-inline-toolbar {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 0.5rem;
            padding: 0.55rem 0.7rem;
            border-bottom: 1px solid #e2e8f0;
            background: #f8fafc;
            font-size: 0.78rem;
            color: #334155;
        }
        .pdf-inline-pages {
            max-height: 72vh;
            overflow: auto;
            padding: 0.6rem;
            background: #eef2f7;
        }
        .pdf-inline-page-canvas {
            display: block;
            width: auto;
            max-width: 100%;
            height: auto;
            background: #fff;
            border: 1px solid #cbd5e1;
            border-radius: 6px;
            margin-bottom: 0.6rem;
            margin-left: auto;
            margin-right: auto;
        }

        .btn-sm { padding: 0.4rem 0.75rem; font-size: 0.8125rem; }
@endsection

@section('sidebar_dynamic')
@endsection

@section('content')
    <section class="card">
        <div class="card-head">
            <div>
                <h2>{{ $lesson->title }}</h2>
                <div class="card-sub">{{ $lesson->course->title }}</div>
            </div>
            @php
                $isCourseLesson = isset($courseLesson);
                $isCompleted = $isCourseLesson && isset($progress) && ($progress->completed_at ?? null);
            @endphp
            @if($isCourseLesson)
                <div style="display:flex; gap:10px; flex-wrap:wrap; align-items:center;">
                    @if($isCompleted)
                        <form method="POST" action="{{ route('student.courses.course-lessons.uncomplete', [$courseLesson->course_id, $courseLesson->id]) }}">
                            @csrf
                            <button type="submit" class="btn btn-outline btn-sm">Mark Uncompleted</button>
                        </form>
                    @else
                        <form method="POST" action="{{ route('student.courses.course-lessons.complete', [$courseLesson->course_id, $courseLesson->id]) }}">
                            @csrf
                            <button type="submit" class="btn btn-primary btn-sm">Mark Completed</button>
                        </form>
                    @endif
                </div>
            @endif
            @if(($lesson->type ?? null) === 'pdf')
                @php
                    $isCourseLesson = isset($lesson->course_section_id);
                    $pdfViewRoute = $isCourseLesson
                        ? route('student.courses.course-lessons.pdf.view', [$lesson->course_id, $lesson->id], false)
                        : route('student.courses.lessons.pdf.view', [$lesson->course_id, $lesson->id], false);
                    $pdfDownloadRoute = $isCourseLesson
                        ? route('student.courses.course-lessons.pdf.download', [$lesson->course_id, $lesson->id], false)
                        : route('student.courses.lessons.pdf.download', [$lesson->course_id, $lesson->id], false);
                @endphp
                <div style="display:flex; gap:10px; flex-wrap:wrap; align-items:center;">
                    @if((bool) ($lesson->allow_download ?? false))
                        <a class="btn btn-primary btn-sm" href="{{ $pdfDownloadRoute }}">Download</a>
                    @endif
                </div>
            @endif
        </div>

        @php
            $rawUrl = $lesson->youtube_url ?? $lesson->content_url ?? null;
            $youtubeId = null;

            if (is_string($rawUrl) && $rawUrl !== '') {
                $parts = parse_url($rawUrl);
                $host = strtolower($parts['host'] ?? '');
                $path = $parts['path'] ?? '';

                if (str_contains($host, 'youtu.be')) {
                    $youtubeId = trim($path, '/');
                } elseif (str_contains($host, 'youtube.com')) {
                    if (str_starts_with($path, '/watch')) {
                        $query = [];
                        parse_str($parts['query'] ?? '', $query);
                        $youtubeId = $query['v'] ?? null;
                    } elseif (str_starts_with($path, '/embed/')) {
                        $youtubeId = trim(substr($path, strlen('/embed/')), '/');
                    } elseif (str_starts_with($path, '/shorts/')) {
                        $youtubeId = trim(substr($path, strlen('/shorts/')), '/');
                    }
                }

                if (is_string($youtubeId) && $youtubeId !== '') {
                    $youtubeId = preg_replace('/[^A-Za-z0-9_-]/', '', $youtubeId);
                } else {
                    $youtubeId = null;
                }
            }
        @endphp

        @if(($lesson->type ?? null) === 'video' && $youtubeId)
            <div class="video-16x9">
                <div id="lessonYtShell" class="lesson-yt-shell" data-yt-controls-root data-player-ready="0">
                    <iframe
                        id="lessonYtPlayer"
                        src="https://www.youtube-nocookie.com/embed/{{ $youtubeId }}?enablejsapi=1&rel=0&modestbranding=1&controls=1&disablekb=0&fs=1&playsinline=1"
                        title="{{ $lesson->title }}"
                        referrerpolicy="strict-origin-when-cross-origin"
                        allow="accelerometer; autoplay; clipboard-write; encrypted-media; gyroscope; picture-in-picture"
                    ></iframe>
                    <div class="lesson-yt-loading" aria-hidden="true">Loading video...</div>
                    <div class="lesson-yt-watermark-layer" aria-hidden="true">
                        <div id="lessonYtWatermark" class="lesson-yt-watermark"></div>
                    </div>
                    <div class="lesson-yt-top-overlay" aria-hidden="true"></div>
                    <div class="lesson-yt-controls" aria-label="Video controls">
                        <div class="lesson-yt-progress-container">
                            <div id="lessonYtProgressTrack" class="lesson-yt-progress-track" role="slider" aria-label="Seek" aria-valuemin="0" aria-valuemax="100" aria-valuenow="0" tabindex="0">
                                <div id="lessonYtProgressFill" class="lesson-yt-progress-fill"></div>
                                <div id="lessonYtProgressHandle" class="lesson-yt-progress-handle"></div>
                            </div>
                            <div id="lessonYtTimeDisplay" class="lesson-yt-time-display">00:00 / 00:00</div>
                        </div>
                        <button type="button" id="lessonYtToggleButtons" class="lesson-yt-btn lesson-yt-icon-btn" aria-label="Hide controls" title="Hide controls">✕</button>
                        <div id="lessonYtActionButtons" class="lesson-yt-action-buttons">
                            <button type="button" id="lessonYtPlayPause" class="lesson-yt-btn lesson-yt-icon-btn" aria-label="Play">▶</button>
                            <button type="button" id="lessonYtBack10" class="lesson-yt-btn lesson-yt-icon-btn" aria-label="Rewind 10 seconds" title="Rewind 10 seconds">↺</button>
                            <button type="button" id="lessonYtForward10" class="lesson-yt-btn lesson-yt-icon-btn" aria-label="Forward 10 seconds" title="Forward 10 seconds">↻</button>
                            <button type="button" id="lessonYtSpeed" class="lesson-yt-speed" aria-label="Playback speed">1x</button>
                            <div class="lesson-yt-volume-wrap">
                                <button type="button" id="lessonYtMute" class="lesson-yt-btn lesson-yt-icon-btn" aria-label="Mute" title="Mute">🔊</button>
                                <input id="lessonYtVolume" class="lesson-yt-volume" type="range" min="0" max="100" step="1" value="100" aria-label="Volume" />
                            </div>
                            <span class="spacer" aria-hidden="true"></span>
                            <button type="button" id="lessonYtFullscreen" class="lesson-yt-btn lesson-yt-icon-btn" aria-label="Fullscreen" title="Fullscreen">⛶</button>
                        </div>
                    </div>
                </div>
            </div>
        @endif

        @if(($lesson->type ?? null) === 'pdf')
            @php
                $pdfOpenUrl = $pdfViewRoute ?? route('student.courses.lessons.pdf.view', [$lesson->course_id, $lesson->id], false);
                $pdfInlineUrl = $pdfOpenUrl . '#toolbar=0&navpanes=0&scrollbar=0&view=FitH&zoom=page-width';
            @endphp

            <div class="pdf-frame">
                <iframe
                    src="{{ $pdfInlineUrl }}"
                    title="{{ $lesson->title }}"
                    loading="lazy"
                    referrerpolicy="strict-origin-when-cross-origin"
                ></iframe>
            </div>

            <div class="pdf-mobile-fallback" role="note" aria-label="PDF mobile fallback">
                <div class="pdf-mobile-actions">
                    @if((bool) ($lesson->allow_download ?? false))
                        <a class="btn btn-outline btn-sm" href="{{ $pdfDownloadRoute ?? route('student.courses.lessons.pdf.download', [$lesson->course_id, $lesson->id], false) }}">Download</a>
                    @endif
                </div>
            </div>

            <div id="lessonPdfInlineViewer" class="pdf-inline-viewer" hidden>
                <div class="pdf-inline-toolbar">
                    <span id="lessonPdfRenderState">Ready</span>
                </div>
                <div id="lessonPdfPages" class="pdf-inline-pages"></div>
            </div>
        @endif

        <div class="card-divider"></div>

        <p><strong>Course:</strong> {{ $lesson->course->title }}</p>
        <p><strong>Type:</strong> {{ strtoupper($lesson->type) }}</p>
        @if($lesson->is_free)
            <p><strong>Status:</strong> Free Lesson</p>
        @else
            <p><strong>Status:</strong> Paid Lesson (Enrolled)</p>
        @endif

        <div style="margin-top: 1rem;">
            <a class="btn btn-outline" href="{{ route('student.courses.lessons.index', $lesson->course_id) }}">Back to Lessons</a>
        </div>
    </section>
@endsection

@section('scripts')
    @if(($lesson->type ?? null) === 'video' && $youtubeId)
        <script>
            (function () {
                const shell = document.getElementById('lessonYtShell');
                if (!shell) {
                    return;
                }

                const playPauseBtn = document.getElementById('lessonYtPlayPause');
                const backBtn = document.getElementById('lessonYtBack10');
                const forwardBtn = document.getElementById('lessonYtForward10');
                const speedBtn = document.getElementById('lessonYtSpeed');
                const muteBtn = document.getElementById('lessonYtMute');
                const volumeRange = document.getElementById('lessonYtVolume');
                const fullscreenBtn = document.getElementById('lessonYtFullscreen');
                const toggleButtonsBtn = document.getElementById('lessonYtToggleButtons');
                const actionButtons = document.getElementById('lessonYtActionButtons');
                const progressTrack = document.getElementById('lessonYtProgressTrack');
                const progressFill = document.getElementById('lessonYtProgressFill');
                const progressHandle = document.getElementById('lessonYtProgressHandle');
                const timeDisplay = document.getElementById('lessonYtTimeDisplay');
                const lessonYtWatermarkEl = document.getElementById('lessonYtWatermark');
                let lessonSecurityKeyHandler = null;
                let lessonPlayer = null;
                let progressTimer = null;
                let watermarkTimer = null;
                let dragging = false;
                let pointerMoveHandler = null;
                let pointerUpHandler = null;
                let lessonRates = [1, 1.25, 1.5, 2, 0.75];
                let lessonRateIndex = 0;
                let lessonApiPollTimer = null;
                const lessonWmName = @json((string) (auth()->user()->name ?? 'Student'));
                const lessonWmMobile = @json((string) (\App\Models\AdmissionSubmission::query()
                    ->where('student_id', (int) auth()->id())
                    ->orderByDesc('id')
                    ->value('mobile') ?? ''));

                function nowTime() {
                    const now = new Date();
                    const hh = String(now.getHours()).padStart(2, '0');
                    const mm = String(now.getMinutes()).padStart(2, '0');
                    const ss = String(now.getSeconds()).padStart(2, '0');
                    return hh + ':' + mm + ':' + ss;
                }

                function nowDate() {
                    const now = new Date();
                    const dd = String(now.getDate()).padStart(2, '0');
                    const mm = String(now.getMonth() + 1).padStart(2, '0');
                    const yyyy = String(now.getFullYear());
                    return dd + '/' + mm + '/' + yyyy;
                }

                function watermarkLabel() {
                    const safeName = (typeof lessonWmName === 'string' && lessonWmName.trim() !== '')
                        ? lessonWmName.trim()
                        : 'Student';
                    const safeMobile = (typeof lessonWmMobile === 'string' && lessonWmMobile.trim() !== '')
                        ? lessonWmMobile.trim()
                        : 'N/A';
                    return 'Name: ' + safeName + ' | Mobile: ' + safeMobile + ' | Date: ' + nowDate() + ' | Time: ' + nowTime();
                }

                function moveWatermark() {
                    if (!shell || !lessonYtWatermarkEl) {
                        return;
                    }

                    lessonYtWatermarkEl.textContent = watermarkLabel();

                    const rootRect = shell.getBoundingClientRect();
                    const wmRect = lessonYtWatermarkEl.getBoundingClientRect();
                    if (rootRect.width <= 0 || rootRect.height <= 0 || wmRect.width <= 0 || wmRect.height <= 0) {
                        return;
                    }

                    const edgeGap = 8;
                    const maxX = Math.max(0, rootRect.width - wmRect.width - edgeGap);
                    const maxY = Math.max(0, rootRect.height - wmRect.height - edgeGap);
                    const randomX = Math.floor(Math.random() * (maxX + 1));
                    const randomY = Math.floor(Math.random() * (maxY + 1));

                    lessonYtWatermarkEl.style.left = (edgeGap + randomX) + 'px';
                    lessonYtWatermarkEl.style.top = (edgeGap + randomY) + 'px';
                }

                function startWatermark() {
                    if (!lessonYtWatermarkEl || watermarkTimer) {
                        return;
                    }

                    moveWatermark();
                    watermarkTimer = window.setInterval(moveWatermark, 5000);
                }

                function stopWatermark() {
                    if (watermarkTimer) {
                        clearInterval(watermarkTimer);
                        watermarkTimer = null;
                    }
                }

                function setSpeedLabel(rate) {
                    if (!speedBtn) {
                        return;
                    }

                    const rounded = Math.round(Number(rate || 1) * 100) / 100;
                    speedBtn.textContent = String(rounded).replace(/\.00$/, '') + 'x';
                }

                function syncVolumeUI() {
                    if (!lessonPlayer || !muteBtn || !volumeRange) {
                        return;
                    }

                    const muted = typeof lessonPlayer.isMuted === 'function' ? !!lessonPlayer.isMuted() : false;
                    const volume = typeof lessonPlayer.getVolume === 'function' ? Number(lessonPlayer.getVolume() || 0) : 0;
                    const safeVolume = Math.max(0, Math.min(100, Math.round(volume)));

                    volumeRange.value = String(muted ? 0 : safeVolume);
                    muteBtn.textContent = muted || safeVolume === 0 ? '🔇' : '🔊';
                    muteBtn.setAttribute('aria-label', muted || safeVolume === 0 ? 'Unmute' : 'Mute');
                    muteBtn.setAttribute('title', muted || safeVolume === 0 ? 'Unmute' : 'Mute');
                }

                function setVolume(value) {
                    if (!lessonPlayer || typeof lessonPlayer.setVolume !== 'function') {
                        return;
                    }

                    const volume = Math.max(0, Math.min(100, Math.round(Number(value) || 0)));
                    lessonPlayer.setVolume(volume);
                    if (volume <= 0 && typeof lessonPlayer.mute === 'function') {
                        lessonPlayer.mute();
                    } else if (volume > 0 && typeof lessonPlayer.unMute === 'function') {
                        lessonPlayer.unMute();
                    }
                    syncVolumeUI();
                }

                function syncRates() {
                    if (!lessonPlayer) {
                        return;
                    }

                    const available = typeof lessonPlayer.getAvailablePlaybackRates === 'function'
                        ? lessonPlayer.getAvailablePlaybackRates()
                        : [];

                    if (Array.isArray(available) && available.length > 0) {
                        lessonRates = available;
                    }

                    const currentRate = typeof lessonPlayer.getPlaybackRate === 'function'
                        ? Number(lessonPlayer.getPlaybackRate() || 1)
                        : 1;
                    const matchedIndex = lessonRates.findIndex(function (rate) {
                        return Math.abs(Number(rate) - currentRate) < 0.001;
                    });

                    lessonRateIndex = matchedIndex >= 0 ? matchedIndex : 0;
                    setSpeedLabel(lessonRates[lessonRateIndex] || 1);
                }

                function setLessonButtonsHidden(hidden) {
                    if (!actionButtons || !toggleButtonsBtn) {
                        return;
                    }

                    actionButtons.classList.toggle('is-hidden', hidden);
                    toggleButtonsBtn.textContent = hidden ? '+' : '✕';
                    toggleButtonsBtn.setAttribute('aria-label', hidden ? 'Show controls' : 'Hide controls');
                    toggleButtonsBtn.setAttribute('title', hidden ? 'Show controls' : 'Hide controls');
                }

                function formatTime(totalSeconds) {
                    const safe = Number.isFinite(totalSeconds) && totalSeconds > 0
                        ? Math.floor(totalSeconds)
                        : 0;
                    const minutes = Math.floor(safe / 60);
                    const seconds = safe % 60;
                    return String(minutes).padStart(2, '0') + ':' + String(seconds).padStart(2, '0');
                }

                function renderProgress(currentSeconds, durationSeconds) {
                    if (!progressTrack || !progressFill || !progressHandle || !timeDisplay) {
                        return;
                    }

                    const safeDuration = Number.isFinite(durationSeconds) && durationSeconds > 0 ? durationSeconds : 0;
                    const safeCurrent = Number.isFinite(currentSeconds) && currentSeconds > 0
                        ? Math.min(currentSeconds, safeDuration || currentSeconds)
                        : 0;
                    const progressPct = safeDuration > 0
                        ? Math.min(100, Math.max(0, (safeCurrent / safeDuration) * 100))
                        : 0;

                    progressFill.style.width = progressPct + '%';
                    progressHandle.style.left = progressPct + '%';
                    progressTrack.setAttribute('aria-valuenow', String(Math.round(progressPct)));
                    timeDisplay.textContent = formatTime(safeCurrent) + ' / ' + formatTime(safeDuration);
                }

                function refreshProgress() {
                    if (!lessonPlayer) {
                        return;
                    }
                    const duration = Number(lessonPlayer.getDuration() || 0);
                    const current = Number(lessonPlayer.getCurrentTime() || 0);
                    renderProgress(current, duration);
                }

                function stopProgressTimer() {
                    if (progressTimer) {
                        clearInterval(progressTimer);
                        progressTimer = null;
                    }
                }

                function startProgressTimer() {
                    if (!lessonPlayer || progressTimer) {
                        return;
                    }

                    progressTimer = window.setInterval(function () {
                        const duration = Number(lessonPlayer.getDuration() || 0);
                        if (duration <= 0) {
                            return;
                        }
                        refreshProgress();
                    }, 500);
                }

                function seekToClientX(clientX) {
                    if (!lessonPlayer || !progressTrack) {
                        return;
                    }

                    const duration = Number(lessonPlayer.getDuration() || 0);
                    if (!Number.isFinite(duration) || duration <= 0) {
                        return;
                    }

                    const rect = progressTrack.getBoundingClientRect();
                    if (!rect || rect.width <= 0) {
                        return;
                    }

                    const ratio = Math.min(1, Math.max(0, (clientX - rect.left) / rect.width));
                    const targetSeconds = duration * ratio;
                    lessonPlayer.seekTo(targetSeconds, true);
                    renderProgress(targetSeconds, duration);
                }

                function setPlayState() {
                    if (!playPauseBtn || !lessonPlayer || !window.YT || !YT.PlayerState) {
                        return;
                    }

                    const isPlaying = lessonPlayer.getPlayerState() === YT.PlayerState.PLAYING;
                    playPauseBtn.textContent = isPlaying ? '⏸' : '▶';
                    playPauseBtn.setAttribute('aria-label', isPlaying ? 'Pause' : 'Play');
                }

                function toggleFullscreen(targetEl) {
                    if (!targetEl) {
                        return;
                    }

                    const fullscreenEl = document.fullscreenElement
                        || document.webkitFullscreenElement
                        || document.msFullscreenElement;

                    const isActiveOnTarget = !!(fullscreenEl && (fullscreenEl === targetEl || (typeof targetEl.contains === 'function' && targetEl.contains(fullscreenEl))));

                    if (isActiveOnTarget) {
                        const exitFn = document.exitFullscreen
                            || document.webkitExitFullscreen
                            || document.msExitFullscreen;

                        if (typeof exitFn === 'function') {
                            exitFn.call(document);
                        }
                        return;
                    }

                    const fn = targetEl.requestFullscreen || targetEl.webkitRequestFullscreen || targetEl.msRequestFullscreen;
                    if (typeof fn === 'function') {
                        fn.call(targetEl);
                    }
                }

                function bindControls() {
                    if (!lessonPlayer || shell.dataset.controlsBound === '1') {
                        return;
                    }

                    shell.dataset.controlsBound = '1';
                    shell.dataset.playerReady = '1';
                    startWatermark();

                    if (playPauseBtn) {
                        playPauseBtn.addEventListener('click', function () {
                            const state = lessonPlayer.getPlayerState();
                            if (window.YT && YT.PlayerState && state === YT.PlayerState.PLAYING) {
                                lessonPlayer.pauseVideo();
                            } else {
                                lessonPlayer.playVideo();
                            }
                            setPlayState();
                        });
                    }

                    if (backBtn) {
                        backBtn.addEventListener('click', function () {
                            const now = Number(lessonPlayer.getCurrentTime() || 0);
                            lessonPlayer.seekTo(Math.max(0, now - 10), true);
                        });
                    }

                    if (forwardBtn) {
                        forwardBtn.addEventListener('click', function () {
                            const now = Number(lessonPlayer.getCurrentTime() || 0);
                            const duration = Number(lessonPlayer.getDuration() || 0);
                            const target = duration > 0 ? Math.min(duration, now + 10) : (now + 10);
                            lessonPlayer.seekTo(target, true);
                        });
                    }

                    if (speedBtn) {
                        speedBtn.addEventListener('click', function () {
                            if (!lessonRates.length) {
                                return;
                            }

                            lessonRateIndex = (lessonRateIndex + 1) % lessonRates.length;
                            const nextRate = Number(lessonRates[lessonRateIndex] || 1);
                            lessonPlayer.setPlaybackRate(nextRate);
                            setSpeedLabel(nextRate);
                        });
                    }

                    if (muteBtn) {
                        muteBtn.addEventListener('click', function () {
                            if (typeof lessonPlayer.isMuted === 'function' && lessonPlayer.isMuted()) {
                                if (typeof lessonPlayer.unMute === 'function') {
                                    lessonPlayer.unMute();
                                }
                                if (typeof lessonPlayer.getVolume === 'function' && Number(lessonPlayer.getVolume() || 0) <= 0) {
                                    lessonPlayer.setVolume(50);
                                }
                            } else if (typeof lessonPlayer.mute === 'function') {
                                lessonPlayer.mute();
                            }
                            syncVolumeUI();
                        });
                    }

                    if (volumeRange) {
                        volumeRange.addEventListener('input', function (event) {
                            setVolume(event.target.value);
                        });
                        volumeRange.addEventListener('change', function (event) {
                            setVolume(event.target.value);
                        });
                    }

                    if (fullscreenBtn) {
                        fullscreenBtn.addEventListener('click', function () {
                            toggleFullscreen(shell);
                        });
                    }

                    if (toggleButtonsBtn) {
                        toggleButtonsBtn.addEventListener('click', function () {
                            const hidden = !!(actionButtons && actionButtons.classList.contains('is-hidden'));
                            setLessonButtonsHidden(!hidden);
                        });
                    }

                    if (progressTrack) {
                        progressTrack.addEventListener('pointerdown', function (event) {
                            dragging = true;
                            seekToClientX(event.clientX);

                            if (!pointerMoveHandler) {
                                pointerMoveHandler = function (moveEvent) {
                                    if (!dragging) {
                                        return;
                                    }
                                    seekToClientX(moveEvent.clientX);
                                };
                            }

                            if (!pointerUpHandler) {
                                pointerUpHandler = function (upEvent) {
                                    if (!dragging) {
                                        return;
                                    }
                                    dragging = false;
                                    seekToClientX(upEvent.clientX);
                                };
                            }

                            window.addEventListener('pointermove', pointerMoveHandler);
                            window.addEventListener('pointerup', pointerUpHandler);
                        });
                    }

                    if (shell.dataset.contextMenuBound !== '1') {
                        shell.addEventListener('contextmenu', function (event) {
                            event.preventDefault();
                        });
                        shell.dataset.contextMenuBound = '1';
                    }

                    if (shell.dataset.securityKeysBound !== '1') {
                        lessonSecurityKeyHandler = function (event) {
                            const key = String(event.key || '').toLowerCase();
                            if (event.keyCode === 123 || (event.ctrlKey && key === 'u') || (event.ctrlKey && event.shiftKey && key === 'i')) {
                                event.preventDefault();
                                event.stopPropagation();
                            }
                        };

                        document.addEventListener('keydown', lessonSecurityKeyHandler, true);
                        shell.dataset.securityKeysBound = '1';
                    }
                }

                function initLessonPlayer() {
                    if (lessonPlayer || !window.YT || typeof YT.Player !== 'function') {
                        return;
                    }

                    lessonPlayer = new YT.Player('lessonYtPlayer', {
                        videoId: "{{ $youtubeId }}",
                        host: 'https://www.youtube-nocookie.com',
                        width: '100%',
                        height: '100%',
                        playerVars: {
                            autoplay: 0,
                            controls: 1,
                            disablekb: 0,
                            iv_load_policy: 3,
                            fs: 1,
                            rel: 0,
                            modestbranding: 1,
                            playsinline: 1
                        },
                        events: {
                            onReady: function () {
                                bindControls();
                                syncRates();
                                syncVolumeUI();
                                setPlayState();
                                refreshProgress();
                            },
                            onStateChange: function (event) {
                                setPlayState();
                                refreshProgress();

                                if (event && event.data === YT.PlayerState.PLAYING) {
                                    startProgressTimer();
                                } else if (event && (event.data === YT.PlayerState.PAUSED || event.data === YT.PlayerState.ENDED || event.data === YT.PlayerState.CUED)) {
                                    stopProgressTimer();
                                }
                            }
                        }
                    });
                }

                function stopLessonApiPoll() {
                    if (lessonApiPollTimer) {
                        clearInterval(lessonApiPollTimer);
                        lessonApiPollTimer = null;
                    }
                }

                function tryInitLessonPlayer() {
                    if (lessonPlayer) {
                        stopLessonApiPoll();
                        return;
                    }

                    if (window.YT && typeof YT.Player === 'function') {
                        initLessonPlayer();
                        if (lessonPlayer) {
                            stopLessonApiPoll();
                        }
                    }
                }

                function startLessonApiPoll() {
                    if (lessonApiPollTimer || lessonPlayer) {
                        return;
                    }

                    lessonApiPollTimer = window.setInterval(tryInitLessonPlayer, 300);
                    window.setTimeout(stopLessonApiPoll, 15000);
                }

                const prevReady = window.onYouTubeIframeAPIReady;
                window.onYouTubeIframeAPIReady = function () {
                    if (typeof prevReady === 'function') {
                        try { prevReady(); } catch (e) {}
                    }
                    tryInitLessonPlayer();
                };

                if (window.YT && typeof YT.Player === 'function') {
                    tryInitLessonPlayer();
                } else {
                    const hasApiScript = !!document.querySelector('script[src="https://www.youtube.com/iframe_api"]');
                    if (!hasApiScript) {
                        const tag = document.createElement('script');
                        tag.src = 'https://www.youtube.com/iframe_api';
                        const firstScriptTag = document.getElementsByTagName('script')[0];
                        if (firstScriptTag && firstScriptTag.parentNode) {
                            firstScriptTag.parentNode.insertBefore(tag, firstScriptTag);
                        } else {
                            document.head.appendChild(tag);
                        }
                    }
                    startLessonApiPoll();
                }

                startLessonApiPoll();

                window.addEventListener('beforeunload', function () {
                    stopProgressTimer();
                    stopWatermark();
                    stopLessonApiPoll();
                    dragging = false;

                    if (pointerMoveHandler) {
                        window.removeEventListener('pointermove', pointerMoveHandler);
                    }

                    if (pointerUpHandler) {
                        window.removeEventListener('pointerup', pointerUpHandler);
                    }

                    if (lessonSecurityKeyHandler) {
                        document.removeEventListener('keydown', lessonSecurityKeyHandler, true);
                    }

                    shell.dataset.controlsBound = '';
                    shell.dataset.playerReady = '0';
                    if (lessonPlayer && typeof lessonPlayer.destroy === 'function') {
                        try { lessonPlayer.destroy(); } catch (e) {}
                    }
                    lessonPlayer = null;
                });
            })();
        </script>
    @endif

    @if(($lesson->type ?? null) === 'pdf')
        @php
            $pdfScriptViewUrl = isset($lesson->course_section_id)
                ? route('student.courses.course-lessons.pdf.view', [$lesson->course_id, $lesson->id], false)
                : route('student.courses.lessons.pdf.view', [$lesson->course_id, $lesson->id], false);
        @endphp
        <script>
            (function () {
                const inlineViewer = document.getElementById('lessonPdfInlineViewer');
                const pagesRoot = document.getElementById('lessonPdfPages');
                const stateEl = document.getElementById('lessonPdfRenderState');
                const desktopFrame = document.querySelector('.pdf-frame');
                const pdfUrl = @json($pdfScriptViewUrl);
                const mobileQuery = window.matchMedia('(max-width: 640px)');
                const pdfJsScriptUrls = [
                    '/js/pdf.min.js'
                ];

                let rendered = false;
                let rendering = false;
                let pdfBlobPromise = null;
                let pdfBlobUrl = null;

                function setState(text) {
                    if (stateEl) {
                        stateEl.textContent = text;
                    }
                }

                function logPdfJsRuntime(tag) {
                    const hasLib = typeof window.pdfjsLib === 'object' && window.pdfjsLib !== null;
                    const hasGetDocument = hasLib && typeof window.pdfjsLib.getDocument === 'function';

                    if (hasLib && hasGetDocument) {
                        console.info('PDFJS LOADED', {
                            tag: tag,
                            hasPdfjsLib: hasLib,
                            hasGetDocument: hasGetDocument
                        });
                    } else {
                        console.error('PDFJS NOT LOADED', {
                            tag: tag,
                            pdfjsLibType: typeof window.pdfjsLib,
                            hasPdfjsLib: hasLib,
                            hasGetDocument: hasGetDocument
                        });
                    }
                }

                function verifyPdfJsAssetStatus() {
                    fetch('/js/pdf.min.js', {
                        method: 'GET',
                        credentials: 'same-origin',
                        cache: 'no-store'
                    })
                        .then(function (response) {
                            console.info('[PDFJS ASSET CHECK]', {
                                url: '/js/pdf.min.js',
                                status: response.status,
                                ok: response.ok,
                                contentType: response.headers.get('content-type')
                            });
                        })
                        .catch(function (error) {
                            console.error('[PDFJS ASSET CHECK FAILED]', error);
                        });
                }

                function fetchPdfBlob() {
                    if (pdfBlobPromise) {
                        return pdfBlobPromise;
                    }

                    pdfBlobPromise = fetch(pdfUrl, {
                        method: 'GET',
                        credentials: 'same-origin',
                        headers: {
                            Accept: 'application/pdf'
                        }
                    }).then(function (response) {
                        if (!response || !response.ok) {
                            throw new Error('PDF fetch failed');
                        }
                        return response.blob();
                    });

                    return pdfBlobPromise;
                }

                function blobToArrayBuffer(blob) {
                    if (!blob) {
                        return Promise.reject(new Error('Empty blob'));
                    }

                    if (typeof blob.arrayBuffer === 'function') {
                        return blob.arrayBuffer();
                    }

                    return new Promise(function (resolve, reject) {
                        const reader = new FileReader();
                        reader.onload = function () {
                            resolve(reader.result);
                        };
                        reader.onerror = function () {
                            reject(new Error('Blob read failed'));
                        };
                        reader.readAsArrayBuffer(blob);
                    });
                }

                function mountNativeViewer() {
                    if (!pagesRoot) {
                        return;
                    }

                    pagesRoot.innerHTML = '';

                    const objectEl = document.createElement('object');
                    objectEl.data = pdfUrl;
                    objectEl.type = 'application/pdf';
                    objectEl.style.width = '100%';
                    objectEl.style.height = '72vh';
                    objectEl.style.border = '0';
                    objectEl.style.background = '#fff';

                    const iframe = document.createElement('iframe');
                    iframe.src = pdfUrl;
                    iframe.title = 'Lesson PDF';
                    iframe.loading = 'lazy';
                    iframe.setAttribute('referrerpolicy', 'strict-origin-when-cross-origin');
                    iframe.style.width = '100%';
                    iframe.style.height = '72vh';
                    iframe.style.border = '0';
                    iframe.style.background = '#fff';

                    objectEl.appendChild(iframe);
                    pagesRoot.appendChild(objectEl);

                    setState('PDF opened in compatibility mode');
                    rendered = true;
                    rendering = false;
                }

                function loadPdfWithNoWorker(pdfjsLib, buffer) {
                    if (!pdfjsLib || typeof pdfjsLib.getDocument !== 'function') {
                        return Promise.reject(new Error('PDF.js API unavailable.'));
                    }

                    try {
                        pdfjsLib.disableWorker = true;
                        if (pdfjsLib.GlobalWorkerOptions) {
                            pdfjsLib.GlobalWorkerOptions.workerSrc = '/js/pdf.worker.min.js';
                        }
                    } catch (e) {}

                    return pdfjsLib.getDocument({
                        data: buffer,
                        disableWorker: true,
                        isEvalSupported: false
                    }).promise;
                }

                function loadPdfWithNoWorkerFromUrl(pdfjsLib, url) {
                    if (!pdfjsLib || typeof pdfjsLib.getDocument !== 'function') {
                        return Promise.reject(new Error('PDF.js API unavailable.'));
                    }

                    try {
                        pdfjsLib.disableWorker = true;
                        if (pdfjsLib.GlobalWorkerOptions) {
                            pdfjsLib.GlobalWorkerOptions.workerSrc = '/js/pdf.worker.min.js';
                        }
                    } catch (e) {}

                    return pdfjsLib.getDocument({
                        url: url,
                        withCredentials: true,
                        disableWorker: true,
                        isEvalSupported: false
                    }).promise;
                }

                function renderIframeFallback() {
                    if (!pagesRoot) {
                        return;
                    }

                    pagesRoot.innerHTML = '';
                    fetchPdfBlob()
                        .then(function (blob) {
                            if (pdfBlobUrl) {
                                try { URL.revokeObjectURL(pdfBlobUrl); } catch (e) {}
                            }

                            pdfBlobUrl = URL.createObjectURL(blob);

                            const embed = document.createElement('embed');
                            embed.src = pdfBlobUrl;
                            embed.type = 'application/pdf';
                            embed.style.width = '100%';
                            embed.style.height = '72vh';
                            embed.style.border = '0';
                            embed.style.background = '#fff';
                            pagesRoot.appendChild(embed);

                            setState('PDF opened in fallback mode');
                            rendered = true;
                            rendering = false;
                        })
                        .catch(function (fallbackError) {
                            console.error('[PDF FALLBACK BLOB RENDER FAILED]', {
                                message: fallbackError && fallbackError.message ? fallbackError.message : String(fallbackError || 'Unknown fallback error'),
                                error: fallbackError
                            });
                            mountNativeViewer();
                        });
                }

                function ensurePdfJs() {
                    if (window.pdfjsLib) {
                        logPdfJsRuntime('ensurePdfJs:existing-global');
                        return Promise.resolve(window.pdfjsLib);
                    }

                    const existing = document.querySelector('script[data-lesson-pdfjs="1"]');
                    if (existing) {
                        return new Promise(function (resolve, reject) {
                            existing.addEventListener('load', function () {
                                if (window.pdfjsLib) {
                                    logPdfJsRuntime('ensurePdfJs:existing-script-loaded');
                                    resolve(window.pdfjsLib);
                                } else {
                                    reject(new Error('PDF.js script loaded but window.pdfjsLib is missing.'));
                                }
                            }, { once: true });
                            existing.addEventListener('error', function () {
                                reject(new Error('PDF.js script tag reported load error for existing script element.'));
                            }, { once: true });
                        });
                    }

                    return new Promise(function (resolve, reject) {
                        let index = 0;

                        function tryNext() {
                            if (index >= pdfJsScriptUrls.length) {
                                reject(new Error('PDF.js script load failed.'));
                                return;
                            }

                            const script = document.createElement('script');
                            script.src = pdfJsScriptUrls[index];
                            script.async = true;
                            script.setAttribute('data-lesson-pdfjs', '1');
                            script.onload = function () {
                                if (window.pdfjsLib) {
                                    logPdfJsRuntime('ensurePdfJs:new-script-loaded');
                                    resolve(window.pdfjsLib);
                                } else {
                                    console.error('[PDFJS SCRIPT LOADED BUT GLOBAL MISSING]', {
                                        src: script.src
                                    });
                                    index += 1;
                                    tryNext();
                                }
                            };
                            script.onerror = function () {
                                console.error('[PDFJS SCRIPT LOAD ERROR]', {
                                    src: script.src
                                });
                                if (script && script.parentNode) {
                                    script.parentNode.removeChild(script);
                                }
                                index += 1;
                                tryNext();
                            };
                            document.head.appendChild(script);
                        }

                        tryNext();
                    });
                }

                function renderPdfInline() {
                    if (!inlineViewer || !pagesRoot || !mobileQuery.matches) {
                        return;
                    }
                    if (rendered || rendering) {
                        return;
                    }

                    rendering = true;
                    inlineViewer.hidden = false;
                    pagesRoot.innerHTML = '';
                    setState('Loading PDF...');

                    ensurePdfJs()
                        .then(function (pdfjsLib) {
                            if (!pdfjsLib || !pdfjsLib.getDocument) {
                                throw new Error('PDF.js API unavailable.');
                            }

                            return loadPdfWithNoWorkerFromUrl(pdfjsLib, pdfUrl)
                                .catch(function (urlError) {
                                    console.error('[PDFJS URL LOAD FAILED]', {
                                        url: pdfUrl,
                                        message: urlError && urlError.message ? urlError.message : String(urlError || 'Unknown URL load error'),
                                        error: urlError
                                    });
                                    return fetchPdfBlob().then(function (blob) {
                                        return blobToArrayBuffer(blob).then(function (buffer) {
                                            return loadPdfWithNoWorker(pdfjsLib, buffer);
                                        });
                                    });
                                });
                        })
                        .then(function (pdfDoc) {
                            const widthBase = Math.max(260, (pagesRoot.clientWidth || 320) - 4);
                            const pixelRatio = Math.max(1, Math.min(window.devicePixelRatio || 1, 2));
                            setState('Rendering ' + pdfDoc.numPages + ' page(s)...');

                            let sequence = Promise.resolve();
                            for (let i = 1; i <= pdfDoc.numPages; i += 1) {
                                sequence = sequence.then(function () {
                                    return pdfDoc.getPage(i).then(function (page) {
                                        const baseViewport = page.getViewport({ scale: 1 });
                                        const cssScale = widthBase / baseViewport.width;
                                        const cssViewport = page.getViewport({ scale: cssScale });
                                        const renderViewport = page.getViewport({ scale: cssScale * pixelRatio });
                                        const canvas = document.createElement('canvas');
                                        canvas.className = 'pdf-inline-page-canvas';
                                        canvas.width = Math.floor(renderViewport.width);
                                        canvas.height = Math.floor(renderViewport.height);
                                        canvas.style.width = Math.floor(cssViewport.width) + 'px';
                                        canvas.style.height = Math.floor(cssViewport.height) + 'px';
                                        pagesRoot.appendChild(canvas);

                                        setState('Rendering page ' + i + ' / ' + pdfDoc.numPages + '...');
                                        return page.render({
                                            canvasContext: canvas.getContext('2d', { alpha: false }),
                                            viewport: renderViewport
                                        }).promise;
                                    });
                                });
                            }

                            return sequence.then(function () {
                                return pdfDoc.numPages;
                            });
                        })
                        .then(function (pageCount) {
                            rendering = false;
                            rendered = true;
                            setState('Loaded ' + pageCount + ' page(s)');
                        })
                        .catch(function (renderError) {
                            console.error('[PDF INLINE RENDER FAILED -> FALLBACK TRIGGERED]', {
                                message: renderError && renderError.message ? renderError.message : String(renderError || 'Unknown render error'),
                                error: renderError
                            });
                            renderIframeFallback();
                        });
                }

                if (mobileQuery.matches) {
                    logPdfJsRuntime('page-init-before-render');
                    verifyPdfJsAssetStatus();
                    renderPdfInline();
                }

                window.addEventListener('beforeunload', function () {
                    if (pdfBlobUrl) {
                        try { URL.revokeObjectURL(pdfBlobUrl); } catch (e) {}
                        pdfBlobUrl = null;
                    }
                });
            })();
        </script>
    @endif
@endsection
