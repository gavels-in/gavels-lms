<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Course Sections</title>
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body { font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, Oxygen, Ubuntu, Cantarell, sans-serif; background: #f5f5f5; }
        .header { background: white; padding: 20px; box-shadow: 0 2px 4px rgba(0,0,0,0.1); margin-bottom: 30px; }
        .header-content { max-width: 1200px; margin: 0 auto; display: flex; justify-content: space-between; align-items: center; gap: 16px; }
        h1 { color: #333; font-size: 22px; }
        .container { max-width: 1200px; margin: 0 auto; padding: 0 20px; }
        .card { background: white; padding: 24px; border-radius: 8px; box-shadow: 0 2px 4px rgba(0,0,0,0.1); }
        .row { display: flex; gap: 12px; align-items: center; flex-wrap: wrap; }
        select { padding: 10px; border: 1px solid #ddd; border-radius: 4px; min-width: 280px; }
        table { width: 100%; border-collapse: collapse; margin-top: 16px; }
        th, td { padding: 12px; text-align: left; border-bottom: 1px solid #ddd; }
        th { background: #f8f9fa; font-weight: 600; color: #333; }
        .btn { padding: 10px 16px; background: #4a90e2; color: white; border: none; border-radius: 4px; cursor: pointer; text-decoration: none; display: inline-block; font-size: 14px; }
        .btn:hover { background: #357abd; }
        .btn-danger { background: #dc3545; }
        .btn-danger:hover { background: #c82333; }
        .btn-secondary { background: #6c757d; }
        .btn-secondary:hover { background: #5a6268; }
        .badge { display: inline-block; padding: 4px 10px; border-radius: 999px; font-size: 12px; font-weight: 600; }
        .badge-active { background: #d4edda; color: #155724; }
        .badge-inactive { background: #f8d7da; color: #721c24; }
        .alert { padding: 12px; margin-bottom: 16px; border-radius: 4px; background: #d4edda; color: #155724; border: 1px solid #c3e6cb; }
        .actions { display: flex; gap: 10px; flex-wrap: wrap; }
        .link-btn { padding: 8px 12px; font-size: 13px; }
    </style>
</head>
<body>
<div class="header">
    <div class="header-content">
        <div>
            <h1>Sections - {{ $course->title }}</h1>
            <div style="margin-top:6px; color:#666; font-size:13px;">Manage sections</div>
        </div>
        <div class="row">
            @include('admin.partials.back-button', ['back' => route('admin.courses.show', $course)])
            <a href="{{ route('admin.courses.sections.create', $course) }}" class="btn">Add Section</a>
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
                <th>Section Title</th>
                <th>Status</th>
                <th>PDF</th>
                <th>Actions</th>
            </tr>
            </thead>
            <tbody>
            @forelse($sections as $section)
                <tr>
                    <td>{{ $section->sort_order }}</td>
                    <td>{{ $section->title }}</td>
                    <td>
                        @if($section->status === 'active')
                            <span class="badge badge-active">Active</span>
                        @else
                            <span class="badge badge-inactive">Inactive</span>
                        @endif
                    </td>
                    <td>
                        <form method="POST" action="{{ route('admin.courses.sections.lessons.pdf.store', [$course, $section]) }}" enctype="multipart/form-data" class="row" style="gap: 8px; align-items: center;">
                            @csrf
                            <input type="text" name="title" placeholder="PDF Title (optional)" style="padding:10px; border:1px solid #ddd; border-radius:4px; min-width:220px;">
                            <input type="number" name="sort_order" placeholder="Order" style="padding:10px; border:1px solid #ddd; border-radius:4px; width:110px;">
                            <input type="datetime-local" name="publish_at" style="padding:10px; border:1px solid #ddd; border-radius:4px; width:220px;">
                            <select name="allow_download" style="padding:10px; border:1px solid #ddd; border-radius:4px; min-width:240px;" required>
                                <option value="0">View Only</option>
                                <option value="1" selected>View + Download</option>
                            </select>
                            <input type="file" name="pdf_file" accept="application/pdf" style="padding:10px; border:1px solid #ddd; border-radius:4px;" required>
                            <button type="submit" class="btn link-btn">Upload</button>
                        </form>
                    </td>
                    <td>
                        <div class="actions">
                            <a href="{{ route('admin.courses.sections.lessons.index', [$course, $section]) }}" class="btn btn-secondary link-btn">View Lessons</a>
                            <a href="{{ route('admin.courses.sections.edit', [$course, $section]) }}" class="btn link-btn">Edit</a>
                        </div>
                    </td>
                </tr>
            @empty
                <tr>
                    <td colspan="5" style="text-align:center; padding: 40px; color:#666;">No sections found.</td>
                </tr>
            @endforelse
            </tbody>
        </table>
    </div>
</div>
</body>
</html>
