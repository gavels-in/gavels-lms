<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Edit Lesson</title>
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
        .grid3 { display: grid; grid-template-columns: 1fr 1fr 180px; gap: 14px; }
        @media (max-width: 800px){ .grid3 { grid-template-columns: 1fr; } }
        .muted { color: #666; font-size: 13px; margin-top: 6px; }
    </style>
</head>
<body>
<div class="header">
    <div class="header-content">
        <div>
            <h1>Edit Lesson</h1>
            <div class="muted">Section: {{ $section->title }} | Course: {{ $course->title }}</div>
        </div>
        @include('admin.partials.back-button', ['back' => route('admin.courses.sections.lessons.index', [$course, $section])])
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

        <form method="POST" action="{{ route('admin.courses.sections.lessons.update', [$course, $section, $lesson]) }}">
            @csrf
            @method('PUT')

            <div class="form-group">
                <label>Lesson Title *</label>
                <input type="text" name="title" value="{{ old('title', $lesson->title) }}" required>
            </div>

            <div class="form-group">
                <label>Type *</label>
                <select name="type" required>
                    <option value="video" selected>video</option>
                </select>
            </div>

            <div class="form-group">
                <label>YouTube Video URL *</label>
                <input type="text" name="youtube_url" value="{{ old('youtube_url', $lesson->youtube_url) }}" required>
            </div>

            <div class="grid3">
                <div class="form-group">
                    <label>Sort Order *</label>
                    <input type="number" name="sort_order" value="{{ old('sort_order', $lesson->sort_order) }}" required>
                </div>

                <div class="form-group">
                    <label>Free</label>
                    <select name="is_free">
                        <option value="0" {{ (string)old('is_free', $lesson->is_free ? '1' : '0') === '0' ? 'selected' : '' }}>No</option>
                        <option value="1" {{ (string)old('is_free', $lesson->is_free ? '1' : '0') === '1' ? 'selected' : '' }}>Yes</option>
                    </select>
                </div>

                <div class="form-group">
                    <label>Publish At</label>
                    <input type="datetime-local" name="publish_at" value="{{ old('publish_at', $lesson->publish_at ? $lesson->publish_at->format('Y-m-d\TH:i') : '') }}">
                </div>
            </div>

            <div class="form-group">
                <label>Status *</label>
                <select name="status" required>
                    <option value="draft" {{ old('status', $lesson->status) === 'draft' ? 'selected' : '' }}>Draft</option>
                    <option value="published" {{ old('status', $lesson->status) === 'published' ? 'selected' : '' }}>Published</option>
                </select>
            </div>

            <button type="submit" class="btn">Save</button>
        </form>
    </div>
</div>
</body>
</html>
