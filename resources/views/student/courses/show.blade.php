<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>{{ $course->title }} - Student Dashboard</title>
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }
        body {
            font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, Oxygen, Ubuntu, Cantarell, sans-serif;
            background: #f5f5f5;
        }
        .header {
            background: white;
            padding: 20px;
            box-shadow: 0 2px 4px rgba(0,0,0,0.1);
            margin-bottom: 30px;
        }
        .header-content {
            max-width: 1200px;
            margin: 0 auto;
        }
        h1 {
            color: #333;
            font-size: 24px;
        }
        .btn {
            padding: 10px 20px;
            background: #4a90e2;
            color: white;
            border: none;
            border-radius: 4px;
            cursor: pointer;
            text-decoration: none;
            display: inline-block;
            font-size: 14px;
        }
        .btn:hover {
            background: #357abd;
        }
        .btn-secondary {
            background: #6c757d;
        }
        .btn-secondary:hover {
            background: #5a6268;
        }
        .container {
            max-width: 800px;
            margin: 0 auto;
            padding: 0 20px;
        }
        .card {
            background: white;
            padding: 30px;
            border-radius: 8px;
            box-shadow: 0 2px 4px rgba(0,0,0,0.1);
        }
        .course-title {
            font-size: 28px;
            color: #333;
            margin-bottom: 10px;
        }
        .course-price {
            font-size: 24px;
            font-weight: 600;
            color: #4a90e2;
            margin-bottom: 20px;
        }
        .course-meta {
            color: #666;
            margin-bottom: 20px;
            font-size: 14px;
        }
        .course-description {
            color: #333;
            line-height: 1.6;
            margin-bottom: 20px;
            white-space: pre-wrap;
        }
        .actions {
            margin-top: 30px;
        }
    </style>
</head>
<body>
    <div class="header">
        <div class="header-content">
            <h1>Course Details</h1>
        </div>
    </div>

    <div class="container">
        <div class="card">
            <h2 class="course-title">{{ $course->title }}</h2>
            <div class="course-price">${{ number_format($course->price, 2) }}</div>
            <div class="course-meta">
                <strong>Instructor:</strong> {{ $course->admin->name }} | 
                <strong>Published:</strong> {{ $course->created_at->format('M d, Y') }}
            </div>
            <div class="course-description">{{ $course->description }}</div>
            <div class="actions">
                @php
                    $enrollment = \App\Models\Enrollment::where('user_id', auth()->id())
                        ->where('course_id', $course->id)
                        ->first();
                @endphp
                @if($enrollment)
                    @if($enrollment->status === 'enrolled')
                        <span style="color: #28a745; font-weight: 500;">✓ Enrolled</span>
                    @else
                        <span style="color: #dc3545; font-weight: 500;">Blocked</span>
                    @endif
                @else
                    <form method="POST" action="{{ route('student.courses.enroll', $course) }}" style="display: inline;">
                        @csrf
                        <button type="submit" class="btn">Enroll in Course</button>
                    </form>
                @endif
                @php
                    $enrollment = \App\Models\Enrollment::where('user_id', auth()->id())
                        ->where('course_id', $course->id)
                        ->where('status', 'enrolled')
                        ->first();
                @endphp
                @if($enrollment)
                    <a href="{{ route('student.courses.lessons.index', $course) }}" class="btn">View Lessons</a>
                @endif
                <a href="{{ route('student.courses.index') }}" class="btn btn-secondary">Back to Courses</a>
            </div>
            @if(session('success'))
                <div style="margin-top: 15px; padding: 12px; background: #d4edda; color: #155724; border-radius: 4px;">
                    {{ session('success') }}
                </div>
            @endif
            @if(session('error'))
                <div style="margin-top: 15px; padding: 12px; background: #f8d7da; color: #721c24; border-radius: 4px;">
                    {{ session('error') }}
                </div>
            @endif
        </div>
    </div>
</body>
</html>
