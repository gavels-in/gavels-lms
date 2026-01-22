<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Lessons - {{ $course->title }}</title>
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body { font-family: sans-serif; background: #f5f5f5; }
        .header { background: white; padding: 20px; margin-bottom: 20px; }
        .container { max-width: 1200px; margin: 0 auto; padding: 20px; }
        .card { background: white; padding: 20px; border-radius: 4px; margin-bottom: 10px; }
        .btn { padding: 8px 16px; background: #4a90e2; color: white; text-decoration: none; border-radius: 4px; display: inline-block; }
        .locked { color: #dc3545; }
        .free { color: #28a745; }
    </style>
</head>
<body>
    <div class="header">
        <h1>Lessons - {{ $course->title }}</h1>
        <a href="{{ route('student.courses.show', $course) }}">Back to Course</a>
    </div>

    <div class="container">
        @forelse($lessons as $lesson)
            <div class="card">
                <h3>{{ $lesson->title }}</h3>
                <p>Type: {{ strtoupper($lesson->type) }} | Order: {{ $lesson->order }}</p>
                @if($lesson->is_free)
                    <span class="free">Free</span>
                    <a href="{{ route('student.lessons.show', $lesson) }}" class="btn">View</a>
                @elseif($enrollment && $enrollment->status === 'enrolled')
                    <a href="{{ route('student.lessons.show', $lesson) }}" class="btn">View</a>
                @else
                    <span class="locked">Locked - Enroll to access</span>
                @endif
            </div>
        @empty
            <div class="card">No lessons available.</div>
        @endforelse
    </div>
</body>
</html>
