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
        .card { background: white; padding: 20px; border-radius: 4px; }
        table { width: 100%; border-collapse: collapse; }
        th, td { padding: 12px; text-align: left; border-bottom: 1px solid #ddd; }
        th { background: #f8f9fa; }
        .btn { padding: 8px 16px; background: #4a90e2; color: white; text-decoration: none; border-radius: 4px; display: inline-block; }
        .btn-danger { background: #dc3545; }
        .alert { padding: 12px; margin-bottom: 20px; background: #d4edda; color: #155724; border-radius: 4px; }
    </style>
</head>
<body>
    <div class="header">
        <h1>Lessons - {{ $course->title }}</h1>
        @include('admin.partials.back-button', ['back' => route('admin.courses.index')])
        <a href="{{ route('admin.courses.lessons.create', $course) }}" class="btn">Create Lesson</a>
    </div>

    <div class="container">
        <div class="card">
            @if(session('success'))
                <div class="alert">{{ session('success') }}</div>
            @endif

            <table>
                <thead>
                    <tr>
                        <th>Order</th>
                        <th>Title</th>
                        <th>Type</th>
                        <th>Free</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($lessons as $lesson)
                        <tr>
                            <td>{{ $lesson->order }}</td>
                            <td>{{ $lesson->title }}</td>
                            <td>{{ strtoupper($lesson->type) }}</td>
                            <td>{{ $lesson->is_free ? 'Yes' : 'No' }}</td>
                            <td>
                                <a href="{{ route('admin.courses.lessons.show', [$course, $lesson]) }}">View</a>
                                <a href="{{ route('admin.courses.lessons.edit', [$course, $lesson]) }}">Edit</a>
                                <form method="POST" action="{{ route('admin.courses.lessons.destroy', [$course, $lesson]) }}" style="display: inline;">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="btn-danger" onclick="return confirm('Delete?')">Delete</button>
                                </form>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5">No lessons found.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</body>
</html>
