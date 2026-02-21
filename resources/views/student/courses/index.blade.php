@extends('student.layouts.app')

@section('title', 'Courses - Student Dashboard')

@section('styles')
        .courses-grid { display: grid; grid-template-columns: repeat(auto-fill, minmax(280px, 1fr)); gap: 1rem; }
        .course-card { background: #fff; border: 1px solid #e2e8f0; border-radius: var(--radius); padding: 1.25rem; box-shadow: 0 1px 3px rgba(0,0,0,0.08); transition: transform 0.2s, box-shadow 0.2s, border-color 0.2s; }
        .course-card:hover { transform: translateY(-2px); box-shadow: 0 12px 30px rgba(15,23,42,0.08); border-color: #cbd5e1; }
        .course-title { font-weight: 700; color: #1e293b; margin-bottom: 0.5rem; }
        .course-description { color: #64748b; font-size: 0.875rem; line-height: 1.5; margin-bottom: 0.75rem; display: -webkit-box; -webkit-line-clamp: 3; -webkit-box-orient: vertical; overflow: hidden; }
        .course-price { font-weight: 800; color: #334155; margin-bottom: 0.75rem; }
        .course-meta { font-size: 0.8125rem; color: #64748b; margin-bottom: 0.75rem; }

        .badge { display: inline-flex; align-items: center; padding: 0.22rem 0.55rem; border-radius: 999px; font-size: 0.75rem; font-weight: 700; border: 1px solid transparent; }
        .badge-enrolled { background: #dcfce7; color: #065f46; border-color: #86efac; }

        .course-actions { display: flex; gap: 0.75rem; align-items: center; flex-wrap: wrap; margin-top: 0.25rem; }
        .course-btn { display: inline-flex; align-items: center; justify-content: center; padding: 0.55rem 0.9rem; border-radius: 12px; font-weight: 800; font-size: 0.875rem; text-decoration: none; border: 1px solid transparent; transition: transform 0.15s ease, box-shadow 0.15s ease, background 0.15s ease; }
        .course-btn:focus { outline: none; box-shadow: 0 0 0 3px rgba(59,130,246,0.25); }
        .course-btn-primary { background: #2563eb; border-color: #1d4ed8; color: #fff; }
        .course-btn-primary:hover { background: #1d4ed8; transform: translateY(-1px); box-shadow: 0 8px 18px rgba(37,99,235,0.25); }
@endsection

@section('sidebar_dynamic')
@endsection

@section('content')
    <div class="table-card">
        <div class="card-head">
            <div>
                <h3>My Courses</h3>
                <div class="card-sub">Browse and continue your learning</div>
            </div>
        </div>

        @if($courses->count() > 0)
            <div class="courses-grid">
                @foreach($courses as $course)
                    <div class="course-card">
                        <div class="course-title">{{ $course->title }}</div>
                        <div class="course-price">${{ number_format($course->price, 2) }}</div>
                        <div class="course-description">{{ $course->description }}</div>
                        <div class="course-meta">By {{ $course->admin->name }}</div>

                        @php
                            $enrollment = \App\Models\Enrollment::where('user_id', auth()->id())
                                ->where('course_id', $course->id)
                                ->first();
                        @endphp
                        <div class="course-actions">
                            @if($enrollment && $enrollment->status === 'enrolled')
                                <span class="badge badge-enrolled">Enrolled</span>
                                <a href="{{ route('student.courses.lessons.index', $course) }}" class="course-btn course-btn-primary">Lessons</a>
                            @else
                                <form method="POST" action="{{ route('student.courses.enroll', $course) }}" style="display:inline;">
                                    @csrf
                                    <button type="submit" class="course-btn course-btn-primary">Enroll Now</button>
                                </form>
                            @endif
                        </div>
                    </div>
                @endforeach
            </div>
        @else
            <div class="empty-state">No active courses available at the moment.</div>
        @endif
    </div>
@endsection
