@extends('student.layouts.app')

@section('title', 'Course Content - ' . $course->title)

@section('styles')
        details { background: #fff; border: 1px solid #e2e8f0; border-radius: var(--radius); margin-bottom: 12px; overflow: hidden; box-shadow: var(--shadow); }
        summary { padding: 16px 20px; cursor: pointer; font-weight: 700; list-style: none; color: #1e293b; }
        summary::-webkit-details-marker { display: none; }
        .section-body { padding: 0 20px 16px; }
        .lesson { padding: 10px 0; border-top: 1px solid #eee; }
        .lesson:first-child { border-top: none; }
        .lesson-title { font-weight: 600; color: #1e293b; }
        .lesson-meta { color: #64748b; font-size: 12px; margin-top: 4px; }
@endsection

@section('sidebar_dynamic')
@endsection

@section('content')
    <div class="table-card">
        <div class="card-head">
            <div>
                <h3>Course Content</h3>
                <div class="card-sub">{{ $course->title }}</div>
            </div>
        </div>

        @forelse($sections as $section)
            <details id="section-{{ $section->id }}">
                <summary>{{ $section->title }}</summary>
                <div class="section-body">
                    @forelse($section->lessons as $lesson)
                        <div class="lesson">
                            <div class="lesson-title">{{ $lesson->title }}</div>
                            <div class="lesson-meta">Publish: {{ $lesson->publish_at ? $lesson->publish_at->format('d M Y, h:i A') : '—' }}</div>
                        </div>
                    @empty
                        <div class="lesson">No lessons available.</div>
                    @endforelse
                </div>
            </details>
        @empty
            <div class="empty-state">No sections available.</div>
        @endforelse
    </div>
@endsection
