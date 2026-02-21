@extends('student.layouts.app')

@section('title', 'Lessons - ' . $course->title)

@section('styles')
        details.section-block { background: #fff; border: 1px solid #e2e8f0; border-radius: var(--radius); overflow: hidden; box-shadow: var(--shadow); margin-bottom: 0.85rem; }
        summary.section-title { padding: 0.9rem 1.1rem; cursor: pointer; font-weight: 800; color: #0f172a; font-size: 0.95rem; letter-spacing: -0.01em; list-style: none; user-select: none; display: flex; align-items: flex-start; justify-content: space-between; gap: 0.75rem; }
        .section-title .title-wrap { display: flex; flex-direction: column; gap: 0.15rem; }
        .section-title .count { font-size: 0.8rem; font-weight: 500; color: #64748b; letter-spacing: 0; }
        summary.section-title::-webkit-details-marker { display: none; }
        summary.section-title::after { content: '▾'; color: #64748b; font-size: 0.9rem; transition: transform 0.2s ease; }
        details[open] > summary.section-title::after { transform: rotate(180deg); }
        .section-body { padding: 0.85rem 1.1rem 1rem; border-top: 1px solid #f1f5f9; }
        .list { display: grid; grid-template-columns: 1fr; gap: 0.75rem; }
        .lesson-card { background: #fff; border: 1px solid #e2e8f0; border-radius: var(--radius); padding: 1rem; box-shadow: 0 1px 3px rgba(0,0,0,0.08); display: flex; align-items: flex-start; justify-content: space-between; gap: 1rem; }
        .lesson-card.lesson-pdf { background: #eff6ff; border-color: #93c5fd; }
        .lesson-title { font-weight: 700; color: #1e293b; margin-bottom: 0.35rem; }
        .lesson-meta { font-size: 0.8125rem; color: #64748b; }

        .badge { display: inline-flex; align-items: center; padding: 0.22rem 0.55rem; border-radius: 999px; font-size: 0.75rem; font-weight: 700; border: 1px solid transparent; }
        .badge-free { background: #dcfce7; color: #065f46; border-color: #86efac; }
        .badge-locked { background: #fee2e2; color: #991b1b; border-color: #fecaca; }
        .badge-enrolled { background: #dbeafe; color: #1e40af; border-color: #93c5fd; }

        @media (max-width: 640px) {
            .lesson-card { flex-direction: column; }
        }
@endsection

@section('sidebar_dynamic')
@endsection

@section('content')
    <div class="table-card">
        <div class="card-head">
            <div>
                <h3>Lessons</h3>
                <div class="card-sub">{{ $course->title }}</div>
            </div>
        </div>

        @php
            $isEnrolled = $enrollment && ($enrollment->status ?? null) !== 'blocked';
            $hasAny = false;
        @endphp

        @foreach(($sections ?? []) as $section)
            @php $sectionLessons = $section->lessons ?? collect(); @endphp
            @if($sectionLessons->count() === 0)
                @continue
            @endif
            @php $hasAny = true; @endphp

            <details class="section-block">
                @php
                    $videoCount = $sectionLessons
                        ->filter(fn ($l) => strtolower((string) ($l->type ?? '')) === 'video')
                        ->count();
                @endphp
                <summary class="section-title">
                    <span class="title-wrap">
                        <span>{{ $section->title }}</span>
                        <span class="count">{{ $videoCount }} Videos</span>
                    </span>
                </summary>
                <div class="section-body">
                    <div class="list">
                        @php
                            $pdfLessons = $sectionLessons->filter(fn ($l) => strtolower((string) ($l->type ?? '')) === 'pdf');
                            $otherLessons = $sectionLessons->reject(fn ($l) => strtolower((string) ($l->type ?? '')) === 'pdf');
                            $orderedLessons = $pdfLessons->concat($otherLessons);
                        @endphp

                        @foreach($orderedLessons as $lesson)
                            @php
                                $statusText = 'Locked';
                                $statusClass = 'badge-locked';
                                if ($lesson->is_free) {
                                    $statusText = 'Free';
                                    $statusClass = 'badge-free';
                                } elseif ($isEnrolled) {
                                    $statusText = 'Enrolled';
                                    $statusClass = 'badge-enrolled';
                                }

                                $isPdf = strtolower((string) ($lesson->type ?? '')) === 'pdf';
                                $cardClass = $isPdf ? 'lesson-card lesson-pdf' : 'lesson-card';
                            @endphp

                            <div class="{{ $cardClass }}">
                                <div>
                                    <div class="lesson-title">{{ $lesson->title }}</div>
                                    @if(strtolower((string) ($lesson->type ?? '')) === 'video')
                                        <div class="lesson-meta">Duration: {{ $lesson->duration_label ?? '--:--' }}</div>
                                    @endif
                                    <div class="lesson-meta">
                                        Type: {{ strtoupper($lesson->type) }}
                                    </div>
                                    <div style="margin-top: 0.5rem;">
                                        <span class="badge {{ $statusClass }}">{{ $statusText }}</span>
                                    </div>
                                </div>
                                <div>
                                    <a class="btn btn-primary" href="{{ route('student.courses.course-lessons.show', [$course, $lesson]) }}">View Lesson</a>
                                </div>
                            </div>
                        @endforeach
                    </div>
                </div>
            </details>
        @endforeach

        @if(!$hasAny)
            <div class="empty-state">No lessons available.</div>
        @endif
    </div>
@endsection
