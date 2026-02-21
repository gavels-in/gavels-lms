<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Students - Admin Dashboard</title>
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body { font-family: sans-serif; background: #f5f5f5; }
        .header { background: white; padding: 20px; margin-bottom: 20px; }
        .container { max-width: 1200px; margin: 0 auto; padding: 20px; }
        .card { background: white; padding: 20px; border-radius: 4px; }
        table { width: 100%; border-collapse: collapse; }
        th, td { padding: 12px; text-align: left; border-bottom: 1px solid #ddd; }
        th { background: #f8f9fa; }
        .btn { padding: 8px 16px; background: #4a90e2; color: white; text-decoration: none; border-radius: 4px; display: inline-block; margin-right: 8px; }
        .btn-danger { background: #dc3545; border: none; cursor: pointer; }
        .btn-danger:hover { background: #c82333; }
        .alert { padding: 12px; margin-bottom: 20px; background: #d4edda; color: #155724; border-radius: 4px; }
    </style>
</head>
<body>
    <div class="header">
        <h1>Students Management</h1>
        @include('admin.partials.back-button')
        <a href="{{ route('admin.students.create') }}" class="btn">Create Student</a>
    </div>

    <div class="container">
        <div class="card">
            @if(session('success'))
                <div class="alert">{{ session('success') }}</div>
            @endif

            <table>
                <thead>
                    <tr>
                        <th>ID</th>
                        <th>Name</th>
                        <th>Course</th>
                        <th>Mobile No.</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($students as $student)
                        <tr>
                            <td>{{ $student->id }}</td>
                            <td>{{ $student->name }}</td>
                            <td>
                                @if($student->enrollments->count() > 0)
                                    {{ $student->enrollments->pluck('course.title')->filter()->join(', ') }}
                                @else
                                    -
                                @endif
                            </td>
                            <td>{{ $student->mobile_number ?? '-' }}</td>
                            <td>
                                @php $hasEnrollment = (int) ($student->enrollments_count ?? 0) > 0; @endphp
                                <a href="{{ route('admin.students.show', $student) }}" class="btn {{ $hasEnrollment ? '' : 'btn-danger' }}">View</a>
                                <a href="{{ route('admin.students.edit', $student) }}" class="btn">Edit</a>
                                <a href="{{ route('admin.students.assign-course', $student) }}" class="btn">Assign Course</a>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5">No students found.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</body>
</html>
