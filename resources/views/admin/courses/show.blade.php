<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>{{ $course->title }} - Admin Dashboard</title>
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
        .course-meta {
            color: #666;
            margin-bottom: 20px;
            font-size: 14px;
        }
        .course-description {
            color: #333;
            line-height: 1.6;
            margin-bottom: 20px;
        }
        .status-badge {
            display: inline-block;
            padding: 4px 12px;
            border-radius: 12px;
            font-size: 12px;
            font-weight: 500;
        }
        .status-active {
            background: #d4edda;
            color: #155724;
        }
        .status-inactive {
            background: #f8d7da;
            color: #721c24;
        }
        .actions {
            margin-top: 30px;
            display: flex;
            gap: 10px;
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
            <div class="course-meta">
                <strong>Price:</strong> ${{ number_format($course->price, 2) }} | 
                <strong>Status:</strong> 
                <span class="status-badge status-{{ $course->status }}">
                    {{ ucfirst($course->status) }}
                </span> | 
                <strong>Created by:</strong> {{ $course->admin->name }} | 
                <strong>Created:</strong> {{ $course->created_at->format('M d, Y') }}
            </div>
            <div class="course-description">
                {{ $course->description }}
            </div>
            <div class="actions">
                <a href="{{ route('admin.courses.lessons.index', $course) }}" class="btn">Manage Lessons</a>
                <a href="{{ route('admin.courses.edit', $course) }}" class="btn">Edit</a>
                <a href="{{ route('admin.courses.index') }}" class="btn btn-secondary">Back to List</a>
            </div>
        </div>
    </div>
</body>
</html>
