<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Sections - {{ $course->title }}</title>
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
        .btn-secondary { background: #6c757d; }
        .alert { padding: 12px; margin-bottom: 20px; background: #d4edda; color: #155724; border-radius: 4px; }
    </style>
</head>
<body>
    <div class="header">
        <h1>Sections - {{ $course->title }}</h1>
        @include('admin.partials.back-button', ['back' => route('admin.courses.show', $course)])
        <a href="{{ route('admin.courses.sections.create', $course) }}" class="btn">Create Section</a>
    </div>

    <div class="container">
        <div class="card">
            @if(session('success'))
                <div class="alert">{{ session('success') }}</div>
            @endif

            <table>
                <thead>
                    <tr>
                        <th>Sort Order</th>
                        <th>Title</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($sections as $section)
                        <tr>
                            <td>{{ $section->sort_order }}</td>
                            <td>{{ $section->title }}</td>
                            <td>
                                <a href="{{ route('admin.courses.sections.lessons.index', [$course, $section]) }}">Lessons</a>
                                <a href="{{ route('admin.courses.sections.edit', [$course, $section]) }}">Edit</a>
                                <form method="POST" action="{{ route('admin.courses.sections.destroy', [$course, $section]) }}" style="display:inline;">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="btn-danger" onclick="return confirm('Delete?')">Delete</button>
                                </form>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="3">No sections found.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</body>
</html>
