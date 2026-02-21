<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Course Notice Blocks</title>
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body { font-family: sans-serif; background: #f5f5f5; }
        .header { background: white; padding: 20px; margin-bottom: 20px; display:flex; align-items:center; justify-content:space-between; gap: 10px; }
        .container { max-width: 1200px; margin: 0 auto; padding: 20px; }
        .card { background: white; padding: 20px; border-radius: 4px; }
        .btn { padding: 8px 16px; background: #4a90e2; color: white; text-decoration: none; border-radius: 4px; display: inline-block; }
        .alert { padding: 12px; margin-bottom: 20px; background: #d4edda; color: #155724; border-radius: 4px; }
        .alert-error { background: #fee2e2; color: #991b1b; }
        table { width: 100%; border-collapse: collapse; }
        th, td { padding: 12px; text-align: left; border-bottom: 1px solid #ddd; vertical-align: top; }
        th { background: #f8f9fa; }
        .filters { display:flex; gap: 10px; align-items:center; flex-wrap:wrap; margin-bottom: 16px; }
        select { padding: 8px; border: 1px solid #ddd; border-radius: 4px; }
        .btn-danger { background: #dc3545; border: none; cursor: pointer; color: #fff; border-radius: 4px; padding: 8px 12px; }
        .btn-danger:hover { background: #c82333; }
    </style>
</head>
<body>
    <div class="header">
        <div>
            <h1>Course Notice Blocks</h1>
        </div>
        <div>
            <a href="{{ route('admin.dashboard') }}" class="btn">Back</a>
            <a href="{{ route('admin.course-notice-blocks.create') }}" class="btn">Create Block</a>
        </div>
    </div>

    <div class="container">
        <div class="card">
            @if(session('success'))
                <div class="alert">{{ session('success') }}</div>
            @endif

            @if(session('error'))
                <div class="alert alert-error">{{ session('error') }}</div>
            @endif

            <form method="GET" class="filters">
                <label for="course_id">Course</label>
                <select name="course_id" id="course_id" onchange="this.form.submit()">
                    <option value="">All</option>
                    @foreach($courses as $c)
                        <option value="{{ $c->id }}" {{ (int) ($courseId ?? 0) === (int) $c->id ? 'selected' : '' }}>{{ $c->title }}</option>
                    @endforeach
                </select>
                <noscript><button type="submit" class="btn">Filter</button></noscript>
            </form>

            <table>
                <thead>
                    <tr>
                        <th>Course</th>
                        <th>Position</th>
                        <th>Title</th>
                        <th>Description</th>
                        <th>BG Color</th>
                        <th>Text Color</th>
                        <th>Status</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($blocks as $b)
                        <tr>
                            <td>{{ $b->course?->title ?? $b->course_id }}</td>
                            <td>{{ $b->block_position }}</td>
                            <td>{{ $b->title }}</td>
                            <td>{{ $b->short_description }}</td>
                            <td>{{ $b->bg_color ?? '-' }}</td>
                            <td>{{ $b->text_color ?? 'gold' }}</td>
                            <td>{{ $b->status }}</td>
                            <td>
                                <a class="btn" href="{{ route('admin.course-notice-blocks.edit', $b) }}">Edit</a>
                                <form method="POST" action="{{ route('admin.course-notice-blocks.destroy', $b) }}" style="display:inline;">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="btn-danger" onclick="return confirm('Delete this block?')">Delete</button>
                                </form>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="8">No blocks found.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</body>
</html>
