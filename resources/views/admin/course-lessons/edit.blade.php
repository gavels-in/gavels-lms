<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Edit Lesson - {{ $course->title }} / {{ $section->title }}</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body class="bg-light">
<div class="container py-4">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <h3 class="mb-0">Edit Lesson - {{ $course->title }} / {{ $section->title }}</h3>
        @include('admin.partials.back-button', ['back' => route('admin.courses.sections.lessons.index', [$course, $section])])
    </div>

    @if ($errors->any())
        <div class="alert alert-danger">
            @foreach ($errors->all() as $error)
                <div>{{ $error }}</div>
            @endforeach
        </div>
    @endif

    <div class="card">
        <div class="card-body">
            <form method="POST" action="{{ route('admin.courses.sections.lessons.update', [$course, $section, $lesson]) }}" class="row g-3">
                @csrf
                @method('PUT')

                <div class="col-md-8">
                    <label class="form-label">Title *</label>
                    <input type="text" name="title" class="form-control" value="{{ old('title', $lesson->title) }}" required>
                </div>

                <div class="col-md-4">
                    <label class="form-label">Sort Order *</label>
                    <input type="number" name="sort_order" class="form-control" value="{{ old('sort_order', $lesson->sort_order) }}" required>
                </div>

                <div class="col-12">
                    <label class="form-label">YouTube URL *</label>
                    <input type="text" name="youtube_url" class="form-control" value="{{ old('youtube_url', $lesson->youtube_url) }}" required>
                </div>

                <div class="col-md-6">
                    <label class="form-label">Publish Date & Time</label>
                    <input type="datetime-local" name="publish_at" class="form-control" value="{{ old('publish_at', $lesson->publish_at ? $lesson->publish_at->format('Y-m-d\TH:i') : '') }}">
                </div>

                <div class="col-md-6">
                    <label class="form-label">Status *</label>
                    <select name="status" class="form-select" required>
                        <option value="draft" {{ old('status', $lesson->status) === 'draft' ? 'selected' : '' }}>Draft</option>
                        <option value="published" {{ old('status', $lesson->status) === 'published' ? 'selected' : '' }}>Published</option>
                    </select>
                </div>

                <div class="col-12">
                    <button class="btn btn-primary">Save</button>
                </div>
            </form>
        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
