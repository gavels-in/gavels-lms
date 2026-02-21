<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Edit Section - {{ $course->title }}</title>
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body { font-family: sans-serif; background: #f5f5f5; }
        .header { background: white; padding: 20px; margin-bottom: 20px; }
        .container { max-width: 800px; margin: 0 auto; padding: 20px; }
        .card { background: white; padding: 20px; border-radius: 4px; }
        .form-group { margin-bottom: 15px; }
        label { display: block; margin-bottom: 5px; }
        input { width: 100%; padding: 8px; border: 1px solid #ddd; border-radius: 4px; }
        .btn { padding: 10px 20px; background: #4a90e2; color: white; border: none; border-radius: 4px; cursor: pointer; }
        .alert-error { padding: 12px; margin-bottom: 20px; background: #f8d7da; color: #721c24; border-radius: 4px; }
    </style>
</head>
<body>
    <div class="header">
        <h1>Edit Section - {{ $course->title }}</h1>
        @include('admin.partials.back-button', ['back' => route('admin.courses.sections.index', $course)])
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
                    <label>Title *</label>
                    <input type="text" name="title" value="{{ old('title', $section->title) }}" required>
                </div>

                <div class="form-group">
                    <label>Sort Order *</label>
                    <input type="number" name="sort_order" value="{{ old('sort_order', $section->sort_order) }}" required>
                </div>

                <button type="submit" class="btn">Save</button>
            </form>
        </div>
    </div>
</body>
</html>
