<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Course Lessons</title>
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body { font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, Oxygen, Ubuntu, Cantarell, sans-serif; background: #f5f5f5; }
        .header { background: white; padding: 20px; box-shadow: 0 2px 4px rgba(0,0,0,0.1); margin-bottom: 30px; }
        .header-content { max-width: 1200px; margin: 0 auto; display: flex; justify-content: space-between; align-items: center; gap: 16px; }
        h1 { color: #333; font-size: 22px; }
        .container { max-width: 1200px; margin: 0 auto; padding: 0 20px; }
        .card { background: white; padding: 24px; border-radius: 8px; box-shadow: 0 2px 4px rgba(0,0,0,0.1); }
        table { width: 100%; border-collapse: collapse; margin-top: 16px; }
        th, td { padding: 12px; text-align: left; border-bottom: 1px solid #ddd; vertical-align: top; }
        th { background: #f8f9fa; font-weight: 600; color: #333; }
        .btn { padding: 10px 16px; background: #4a90e2; color: white; border: none; border-radius: 4px; cursor: pointer; text-decoration: none; display: inline-block; font-size: 14px; }
        .btn:hover { background: #357abd; }
        .btn-danger { background: #dc3545; }
        .btn-danger:hover { background: #c82333; }
        .btn-secondary { background: #6c757d; }
        .btn-secondary:hover { background: #5a6268; }
        .badge { display: inline-block; padding: 4px 10px; border-radius: 999px; font-size: 12px; font-weight: 600; }
        .badge-published { background: #d4edda; color: #155724; }
        .badge-draft { background: #e2e3e5; color: #383d41; }
        .alert { padding: 12px; margin-bottom: 16px; border-radius: 4px; background: #d4edda; color: #155724; border: 1px solid #c3e6cb; }
        .actions { display: flex; gap: 10px; flex-wrap: wrap; }
        .link-btn { padding: 8px 12px; font-size: 13px; }
        .muted { color: #666; font-size: 13px; }
        .url { max-width: 380px; word-break: break-all; }
    </style>
</head>
<body>
<div class="header">
    <div class="header-content">
        <div>
            <h1>Lessons - {{ $section->title }} ({{ $course->title }})</h1>
            <div class="muted">Manage lessons</div>
        </div>
        <div style="display:flex; gap:10px; align-items:center; flex-wrap:wrap;">
            @include('admin.partials.back-button', ['back' => route('admin.courses.sections.index', $course)])
            <a href="{{ route('admin.courses.sections.lessons.create', [$course, $section]) }}" class="btn">Add Lesson</a>
        </div>
    </div>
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
                <th>Duration</th>
                <th>Free</th>
                <th>Download</th>
                <th>Publish At</th>
                <th>Status</th>
                <th>Actions</th>
            </tr>
            </thead>
            <tbody>
            @forelse($lessons as $lesson)
                <tr>
                    <td>{{ $lesson->sort_order }}</td>
                    <td>{{ $lesson->title }}</td>
                    <td>{{ $lesson->type }}</td>
                    <td>{{ $lesson->duration === null ? '--' : $lesson->duration }}</td>
                    <td>{{ $lesson->is_free ? 'Yes' : 'No' }}</td>
                    <td>
                        @if(($lesson->type ?? null) === 'pdf')
                            {{ ($lesson->allow_download ?? false) ? 'Allowed' : 'Not Allowed' }}
                        @else
                            —
                        @endif
                    </td>
                    <td>
                        @php
                            $dt = $lesson->publish_at;
                            if (!$dt && ($lesson->type ?? null) === 'pdf') {
                                $dt = $lesson->created_at ?? null;
                            }
                        @endphp
                        {{ $dt ? $dt->format('Y-m-d H:i') : '—' }}
                    </td>
                    <td>
                        @if($lesson->status === 'published')
                            <span class="badge badge-published">Published</span>
                        @else
                            <span class="badge badge-draft">Draft</span>
                        @endif
                    </td>
                    <td>
                        <div class="actions">
                            @if(($lesson->type ?? null) === 'pdf')
                                <a href="{{ route('admin.courses.sections.lessons.pdf.view', [$course, $section, $lesson]) }}" class="btn btn-secondary link-btn" target="_blank" rel="noopener">View PDF</a>
                                <a href="{{ route('admin.courses.sections.lessons.pdf.download', [$course, $section, $lesson]) }}" class="btn btn-secondary link-btn">Download</a>
                            @endif
                            @if(($lesson->type ?? null) !== 'pdf')
                                <a href="{{ route('admin.courses.sections.lessons.edit', [$course, $section, $lesson]) }}" class="btn btn-secondary link-btn">Edit</a>
                            @endif
                            <form method="POST" action="{{ route('admin.courses.sections.lessons.destroy', [$course, $section, $lesson]) }}" style="display:inline;">
                                @csrf
                                @method('DELETE')
                                <button type="submit" class="btn btn-danger link-btn" onclick="return confirm('Delete lesson?')">Delete</button>
                            </form>
                        </div>
                    </td>
                </tr>
            @empty
                <tr>
                    <td colspan="9" style="text-align:center; padding: 40px; color:#666;">No lessons found.</td>
                </tr>
            @endforelse
            </tbody>
        </table>
    </div>
</div>
</body>
</html>
