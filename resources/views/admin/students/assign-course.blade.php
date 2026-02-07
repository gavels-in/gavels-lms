<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Assign Course - Admin Dashboard</title>
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body { font-family: sans-serif; background: #f5f5f5; }
        .header { background: white; padding: 20px; margin-bottom: 20px; }
        .container { max-width: 800px; margin: 0 auto; padding: 20px; }
        .card { background: white; padding: 30px; border-radius: 4px; }
        .form-group { margin-bottom: 20px; }
        label { display: block; margin-bottom: 5px; font-weight: bold; }
        select, input { width: 100%; padding: 8px; border: 1px solid #ddd; border-radius: 4px; }
        .btn { padding: 10px 20px; background: #4a90e2; color: white; text-decoration: none; border-radius: 4px; border: none; cursor: pointer; display: inline-block; margin-right: 8px; }
        .btn-secondary { background: #6c757d; }
        .alert { padding: 12px; margin-bottom: 20px; border-radius: 4px; }
        .alert-error { background: #f8d7da; color: #721c24; }
        .info-row { margin-bottom: 15px; }
        .info-label { font-weight: bold; display: inline-block; width: 150px; }
    </style>
</head>
<body>
    <div class="header">
        <h1>Assign Course to {{ $student->name }}</h1>
        @include('admin.partials.back-button', ['back' => route('admin.students.show', $student)])
        {{-- Enrollment is decoupled from fee: proceed to fee management even if already enrolled --}}
        <a href="{{ route('admin.students.fees.index', $student) }}" class="btn">Proceed to Fee / Manage Installments</a>
    </div>

    <div class="container">
        <div class="card">
            @if(session('error'))
                <div class="alert alert-error">{{ session('error') }}</div>
            @endif
            @if(session('success'))
                <div class="alert" style="background: #d4edda; color: #155724;">{{ session('success') }}</div>
            @endif

            <div class="info-row">
                <span class="info-label">Student:</span>
                <span>{{ $student->name }} ({{ $student->email }})</span>
            </div>

            <form method="POST" action="{{ route('admin.students.store-course-assignment', $student) }}">
                @csrf
                
                <div class="form-group">
                    <label for="course_id">Select Course:</label>
                    <select name="course_id" id="course_id" required>
                        <option value="">-- Select a Course --</option>
                        @foreach($courses as $course)
                            <option value="{{ $course->id }}">{{ $course->title }}</option>
                        @endforeach
                    </select>
                </div>

                <button type="submit" class="btn">Assign Course</button>
            </form>
        </div>
    </div>
</body>
</html>
