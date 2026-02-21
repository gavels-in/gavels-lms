<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Lessons - {{ $course->title }} / {{ $section->title }}</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body class="bg-light">
<div class="container py-4">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <h3 class="mb-0">Lessons - {{ $course->title }} / {{ $section->title }}</h3>
        <div>
            @include('admin.partials.back-button', ['back' => route('admin.courses.sections.index', $course)])
            <a href="{{ route('admin.courses.sections.lessons.create', [$course, $section]) }}" class="btn btn-primary">Create Lesson</a>
        </div>
    </div>

    @if(session('success'))
        <div class="alert alert-success alert-dismissible fade show">
            {{ session('success') }}
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    @endif

    <div class="card">
        <div class="table-responsive">
            <table class="table table-hover mb-0">
                <thead class="table-light">
                <tr>
                    <th>Title</th>
                    <th>YouTube URL</th>
                    <th>Publish At</th>
                    <th>Status</th>
                    <th>Sort Order</th>
                    <th>Actions</th>
                </tr>
                </thead>
                <tbody>
                @forelse($lessons as $lesson)
                    <tr>
                        <td>{{ $lesson->title }}</td>
                        <td>
                            <a href="{{ $lesson->youtube_url }}" target="_blank" rel="noopener">
                                {{ \Illuminate\Support\Str::limit($lesson->youtube_url, 45) }}
                            </a>
                        </td>
                        <td>{{ $lesson->publish_at ? $lesson->publish_at->format('d M Y, h:i A') : '—' }}</td>
                        <td>
                            @if($lesson->status === 'published')
                                <span class="badge text-bg-success">Active</span>
                            @else
                                <span class="badge text-bg-secondary">Draft</span>
                            @endif
                        </td>
                        <td>{{ $lesson->sort_order }}</td>
                        <td>
                            <a class="btn btn-sm btn-outline-secondary" href="{{ route('admin.courses.sections.lessons.edit', [$course, $section, $lesson]) }}">Edit</a>
                            <form method="POST" action="{{ route('admin.courses.sections.lessons.destroy', [$course, $section, $lesson]) }}" class="d-inline" onsubmit="return confirm('Delete lesson?')">
                                @csrf
                                @method('DELETE')
                                <button type="submit" class="btn btn-sm btn-outline-danger">Delete</button>
                            </form>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="6" class="text-center text-muted py-4">No lessons found.</td>
                    </tr>
                @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
