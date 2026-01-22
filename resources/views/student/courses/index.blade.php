<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Courses - Student Dashboard</title>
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
            max-width: 1200px;
            margin: 0 auto;
            padding: 0 20px;
        }
        .courses-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(300px, 1fr));
            gap: 20px;
        }
        .course-card {
            background: white;
            padding: 20px;
            border-radius: 8px;
            box-shadow: 0 2px 4px rgba(0,0,0,0.1);
        }
        .course-title {
            font-size: 20px;
            color: #333;
            margin-bottom: 10px;
        }
        .course-description {
            color: #666;
            font-size: 14px;
            line-height: 1.5;
            margin-bottom: 15px;
            display: -webkit-box;
            -webkit-line-clamp: 3;
            -webkit-box-orient: vertical;
            overflow: hidden;
        }
        .course-price {
            font-size: 18px;
            font-weight: 600;
            color: #4a90e2;
            margin-bottom: 15px;
        }
        .course-meta {
            font-size: 12px;
            color: #999;
            margin-bottom: 15px;
        }
        .empty-state {
            text-align: center;
            padding: 60px 20px;
            color: #666;
        }
    </style>
</head>
<body>
    <div class="header">
        <div class="header-content">
            <h1>Available Courses</h1>
            <a href="{{ route('student.dashboard') }}" class="btn btn-secondary">Back to Dashboard</a>
        </div>
    </div>

    <div class="container">
        @if($courses->count() > 0)
            <div class="courses-grid">
                @foreach($courses as $course)
                    <div class="course-card">
                        <h3 class="course-title">{{ $course->title }}</h3>
                        <div class="course-price">${{ number_format($course->price, 2) }}</div>
                        <div class="course-description">{{ $course->description }}</div>
                        <div class="course-meta">By {{ $course->admin->name }}</div>
                        @php
                            $enrollment = \App\Models\Enrollment::where('user_id', auth()->id())
                                ->where('course_id', $course->id)
                                ->first();
                        @endphp
                        @if($enrollment && $enrollment->status === 'enrolled')
                            <span style="color: #28a745; font-weight: 500; display: block; margin-bottom: 10px;">✓ Enrolled</span>
                        @endif
                        <a href="{{ route('student.courses.show', $course) }}" class="btn">View Details</a>
                    </div>
                @endforeach
            </div>
        @else
            <div class="empty-state">
                <p>No active courses available at the moment.</p>
            </div>
        @endif
    </div>
</body>
</html>
