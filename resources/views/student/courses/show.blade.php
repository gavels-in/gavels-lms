@extends('student.layouts.app')

@section('title', $course->title . ' - Student Dashboard')

@section('sidebar_dynamic')
@endsection

@section('content')
    <section class="card">
        <div class="card-head">
            <div>
                <h2>{{ $course->title }}</h2>
                <div class="card-sub">Course</div>
            </div>
        </div>
        <div class="course-price">${{ number_format($course->price, 2) }}</div>
        <div class="course-meta">
            <strong>Instructor:</strong> {{ $course->admin->name }} |
            <strong>Published:</strong> {{ $course->created_at->format('M d, Y') }}
        </div>
        <div class="course-description">{{ $course->description }}</div>

        @if(session('success'))
            <div style="margin-top: 1rem; padding: 0.85rem 1rem; background: #ecfdf5; color: #065f46; border-radius: 12px; border: 1px solid #86efac;">
                {{ session('success') }}
            </div>
        @endif
        @if(session('error'))
            <div style="margin-top: 1rem; padding: 0.85rem 1rem; background: #fef2f2; color: #991b1b; border-radius: 12px; border: 1px solid #fca5a5;">
                {{ session('error') }}
            </div>
        @endif
    </section>
@endsection
