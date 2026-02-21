<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Edit Section</title>
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body { font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, Oxygen, Ubuntu, Cantarell, sans-serif; background: #f5f5f5; }
        .header { background: white; padding: 20px; box-shadow: 0 2px 4px rgba(0,0,0,0.1); margin-bottom: 30px; }
        .header-content { max-width: 900px; margin: 0 auto; display: flex; justify-content: space-between; align-items: center; }
        h1 { color: #333; font-size: 22px; }
        .container { max-width: 900px; margin: 0 auto; padding: 0 20px; }
        .card { background: white; padding: 24px; border-radius: 8px; box-shadow: 0 2px 4px rgba(0,0,0,0.1); }
        .form-group { margin-bottom: 18px; }
        label { display: block; margin-bottom: 6px; color: #333; font-weight: 600; font-size: 13px; }
        input, select { width: 100%; padding: 10px; border: 1px solid #ddd; border-radius: 4px; font-size: 14px; }
        .btn { padding: 10px 16px; background: #4a90e2; color: white; border: none; border-radius: 4px; cursor: pointer; text-decoration: none; display: inline-block; font-size: 14px; }
        .btn:hover { background: #357abd; }
        .alert-error { padding: 12px; margin-bottom: 16px; background: #f8d7da; color: #721c24; border-radius: 4px; border: 1px solid #f5c6cb; }
        .row2 { display: grid; grid-template-columns: 1fr 180px; gap: 14px; }
        @media (max-width: 700px){ .row2 { grid-template-columns: 1fr; } }
    </style>
</head>
<body>
<div class="header">
    <div class="header-content">
        <h1>Edit Section</h1>
        @include('admin.partials.back-button', ['back' => route('admin.courses.sections.index', $course)])
    </div>
</div>

<div class="container">
    <div class="card">
        @if ($errors->any())
            <div class="alert-error">
                @foreach ($errors->all() as $error)
                    <div>{{ $error }}</div>
                @endforeach
            </div>
        @endif

        <form method="POST" action="{{ route('admin.courses.sections.update', [$course, $section]) }}">
            @csrf
            @method('PUT')

            <div class="form-group">
                <label>Course</label>
                <select disabled>
                    <option>{{ $course->title }}</option>
                </select>
            </div>

            <div class="row2">
                <div class="form-group">
                    <label>Section Name *</label>
                    <input type="text" name="title" value="{{ old('title', $section->title) }}" required>
                </div>

                <div class="form-group">
                    <label>Section Order *</label>
                    <input type="number" name="sort_order" value="{{ old('sort_order', $section->sort_order) }}" required>
                </div>
            </div>

            <div class="form-group">
                <label>Status *</label>
                <select name="status" required>
                    <option value="active" {{ old('status', $section->status) === 'active' ? 'selected' : '' }}>Active</option>
                    <option value="inactive" {{ old('status', $section->status) === 'inactive' ? 'selected' : '' }}>Inactive</option>
                </select>
            </div>

            <button type="submit" class="btn">Save</button>
        </form>
    </div>
</div>
</body>
</html>
