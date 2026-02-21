<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Edit Course Notice Block</title>
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body { font-family: sans-serif; background: #f5f5f5; }
        .header { background: white; padding: 20px; margin-bottom: 20px; }
        .container { max-width: 900px; margin: 0 auto; padding: 20px; }
        .card { background: white; padding: 20px; border-radius: 4px; }
        .form-group { margin-bottom: 15px; }
        label { display:block; margin-bottom: 5px; }
        input, select, textarea { width: 100%; padding: 8px; border: 1px solid #ddd; border-radius: 4px; }
        textarea { min-height: 90px; resize: vertical; }
        .btn { padding: 10px 20px; background: #4a90e2; color: white; border: none; border-radius: 4px; cursor: pointer; text-decoration: none; display: inline-block; }
        .error { color: #dc3545; font-size: 12px; margin-top: 4px; }
    </style>
</head>
<body>
    <div class="header">
        <h1>Edit Course Notice Block</h1>
        <a href="{{ route('admin.course-notice-blocks.index') }}" class="btn">Back</a>
    </div>

    <div class="container">
        <div class="card">
            <form method="POST" action="{{ route('admin.course-notice-blocks.update', $block) }}">
                @csrf
                @method('PUT')

                <div class="form-group">
                    <label>Course *</label>
                    <select name="course_id" required>
                        @foreach($courses as $c)
                            <option value="{{ $c->id }}" {{ (string) old('course_id', $block->course_id) === (string) $c->id ? 'selected' : '' }}>{{ $c->title }}</option>
                        @endforeach
                    </select>
                    @error('course_id')<div class="error">{{ $message }}</div>@enderror
                </div>

                <div class="form-group">
                    <label>Block Position (1-4) *</label>
                    <select name="block_position" required>
                        @for($i=1;$i<=4;$i++)
                            <option value="{{ $i }}" {{ (string) old('block_position', $block->block_position) === (string) $i ? 'selected' : '' }}>{{ $i }}</option>
                        @endfor
                    </select>
                    @error('block_position')<div class="error">{{ $message }}</div>@enderror
                </div>

                <div class="form-group">
                    <label>Title *</label>
                    <input type="text" name="title" maxlength="60" value="{{ old('title', $block->title) }}" required>
                    @error('title')<div class="error">{{ $message }}</div>@enderror
                </div>

                <div class="form-group">
                    <label>Short Description *</label>
                    <textarea name="short_description" maxlength="200" required>{{ old('short_description', $block->short_description) }}</textarea>
                    @error('short_description')<div class="error">{{ $message }}</div>@enderror
                </div>

                <div class="form-group">
                    <label>Background Color (optional)</label>
                    @php
                        $selectedBg = old('bg_color', $block->bg_color);
                        $presetBg = ['#FDE68A', 'red', 'green', 'blue'];
                    @endphp
                    <select name="bg_color">
                        <option value="">Default</option>
                        @if(!empty($selectedBg) && !in_array($selectedBg, $presetBg, true))
                            <option value="{{ $selectedBg }}" selected>Current ({{ $selectedBg }})</option>
                        @endif
                        <option value="#FDE68A" {{ $selectedBg === '#FDE68A' ? 'selected' : '' }}>Current Theme Gold (#FDE68A)</option>
                        <option value="red" {{ $selectedBg === 'red' ? 'selected' : '' }}>Red</option>
                        <option value="green" {{ $selectedBg === 'green' ? 'selected' : '' }}>Green</option>
                        <option value="blue" {{ $selectedBg === 'blue' ? 'selected' : '' }}>Blue</option>
                    </select>
                    @error('bg_color')<div class="error">{{ $message }}</div>@enderror
                </div>

                <div class="form-group">
                    <label>Text Color</label>
                    <select name="text_color">
                        <option value="gold" {{ old('text_color', $block->text_color ?? 'gold') === 'gold' ? 'selected' : '' }}>Golden</option>
                        <option value="red" {{ old('text_color', $block->text_color) === 'red' ? 'selected' : '' }}>Red</option>
                        <option value="green" {{ old('text_color', $block->text_color) === 'green' ? 'selected' : '' }}>Green</option>
                        <option value="blue" {{ old('text_color', $block->text_color) === 'blue' ? 'selected' : '' }}>Blue</option>
                    </select>
                    @error('text_color')<div class="error">{{ $message }}</div>@enderror
                </div>

                <div class="form-group">
                    <label>Status *</label>
                    <select name="status" required>
                        <option value="active" {{ old('status', $block->status) === 'active' ? 'selected' : '' }}>Active</option>
                        <option value="inactive" {{ old('status', $block->status) === 'inactive' ? 'selected' : '' }}>Inactive</option>
                    </select>
                    @error('status')<div class="error">{{ $message }}</div>@enderror
                </div>

                <button type="submit" class="btn">Update</button>
            </form>
        </div>
    </div>
</body>
</html>
