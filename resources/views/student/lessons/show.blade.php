<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>{{ $lesson->title }}</title>
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body { font-family: sans-serif; background: #f5f5f5; }
        .header { background: white; padding: 20px; margin-bottom: 20px; }
        .container { max-width: 800px; margin: 0 auto; padding: 20px; }
        .card { background: white; padding: 20px; border-radius: 4px; }
        .btn { padding: 8px 16px; background: #4a90e2; color: white; text-decoration: none; border-radius: 4px; display: inline-block; }
    </style>
</head>
<body>
    <div class="header">
        <h1>{{ $lesson->title }}</h1>
        <a href="{{ route('student.courses.lessons.index', $lesson->course) }}">Back to Lessons</a>
    </div>

    <div class="container">
        <div class="card">
            <p><strong>Course:</strong> {{ $lesson->course->title }}</p>
            <p><strong>Type:</strong> {{ strtoupper($lesson->type) }}</p>
            <p><strong>Content URL:</strong> <a href="{{ $lesson->content_url }}" target="_blank">{{ $lesson->content_url }}</a></p>
            @if($lesson->is_free)
                <p><strong>Status:</strong> Free Lesson</p>
            @else
                <p><strong>Status:</strong> Paid Lesson (Enrolled)</p>
            @endif
        </div>
    </div>
</body>
</html>
