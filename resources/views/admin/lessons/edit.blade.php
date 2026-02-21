<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Edit Lesson</title>
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body { font-family: sans-serif; background: #f5f5f5; }
        .header { background: white; padding: 20px; margin-bottom: 20px; }
        .container { max-width: 800px; margin: 0 auto; padding: 20px; }
        .card { background: white; padding: 20px; border-radius: 4px; }
        .form-group { margin-bottom: 15px; }
        label { display: block; margin-bottom: 5px; }
        input, select, textarea { width: 100%; padding: 8px; border: 1px solid #ddd; border-radius: 4px; }
        .btn { padding: 10px 20px; background: #4a90e2; color: white; border: none; border-radius: 4px; cursor: pointer; }
        .error { color: #dc3545; font-size: 12px; }
    </style>
</head>
<body>
    <div class="header">
        <h1>Edit Lesson - {{ $course->title }}</h1>
        @include('admin.partials.back-button', ['back' => route('admin.courses.lessons.index', $course)])
    </div>

    <div class="container">
        <div class="card">
            <form method="POST" action="{{ route('admin.courses.lessons.update', [$course, $lesson]) }}" enctype="multipart/form-data">
                @csrf
                @method('PUT')

                <div class="form-group">
                    <label>Title *</label>
                    <input type="text" name="title" value="{{ old('title', $lesson->title) }}" required>
                    @error('title')<div class="error">{{ $message }}</div>@enderror
                </div>

                <div class="form-group">
                    <label>Type *</label>
                    <select name="type" required>
                        <option value="video" {{ old('type', $lesson->type) === 'video' ? 'selected' : '' }}>Video</option>
                        <option value="pdf" {{ old('type', $lesson->type) === 'pdf' ? 'selected' : '' }}>PDF</option>
                    </select>
                    @error('type')<div class="error">{{ $message }}</div>@enderror
                </div>

                <div class="form-group">
                    <label>Content URL *</label>
                    <input type="text" name="content_url" value="{{ old('content_url', $lesson->content_url) }}" required>
                    @error('content_url')<div class="error">{{ $message }}</div>@enderror
                </div>

                <div class="form-group">
                    <label>PDF File (for PDF type)</label>
                    <input type="file" name="pdf_file" accept="application/pdf">
                    @error('pdf_file')<div class="error">{{ $message }}</div>@enderror
                </div>

                <div class="form-group">
                    <label>Student Access (PDF)</label>
                    <select name="allow_download">
                        <option value="0" {{ (string) old('allow_download', (int) ($lesson->allow_download ?? 1)) === '0' ? 'selected' : '' }}>View Only (Student सिर्फ पढ़ सकता है)</option>
                        <option value="1" {{ (string) old('allow_download', (int) ($lesson->allow_download ?? 1)) === '1' ? 'selected' : '' }}>View + Download (Student पढ़ भी सकता है और download भी)</option>
                    </select>
                    @error('allow_download')<div class="error">{{ $message }}</div>@enderror
                </div>

                <div class="form-group">
                    <label>Order *</label>
                    <input type="number" name="order" value="{{ old('order', $lesson->order) }}" min="0" required>
                    @error('order')<div class="error">{{ $message }}</div>@enderror
                </div>

                <div class="form-group">
                    <label>
                        <input type="checkbox" name="is_free" {{ old('is_free', $lesson->is_free) ? 'checked' : '' }}>
                        Free Lesson
                    </label>
                </div>

                <button type="submit" class="btn">Update</button>
            </form>
        </div>
    </div>
</body>
</html>
