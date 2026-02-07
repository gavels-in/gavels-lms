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
        @include('admin.partials.back-button', ['back' => route('admin.courses.lessons.index', $lesson->course)])
    </div>

    <div class="container">
        <div class="card">
            <p><strong>Course:</strong> {{ $lesson->course->title }}</p>
            <p><strong>Type:</strong> {{ strtoupper($lesson->type) }}</p>
            <p><strong>Order:</strong> {{ $lesson->order }}</p>
            <p><strong>Free:</strong> {{ $lesson->is_free ? 'Yes' : 'No' }}</p>
            <p><strong>Content URL:</strong> {{ $lesson->content_url }}</p>
            <a href="{{ route('admin.courses.lessons.edit', [$lesson->course, $lesson]) }}" class="btn">Edit</a>
        </div>
    </div>
</body>
</html>
