<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Student Details - Admin Dashboard</title>
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body { font-family: sans-serif; background: #f5f5f5; }
        .header { background: white; padding: 20px; margin-bottom: 20px; }
        .container { max-width: 1200px; margin: 0 auto; padding: 20px; }
        .card { background: white; padding: 30px; border-radius: 4px; margin-bottom: 20px; }
        table { width: 100%; border-collapse: collapse; margin-top: 20px; }
        th, td { padding: 12px; text-align: left; border-bottom: 1px solid #ddd; }
        th { background: #f8f9fa; }
        .btn { padding: 8px 16px; background: #4a90e2; color: white; text-decoration: none; border-radius: 4px; display: inline-block; margin-right: 8px; }
        .btn-secondary { background: #6c757d; }
        .alert { padding: 12px; margin-bottom: 20px; border-radius: 4px; }
        .alert-success { background: #d4edda; color: #155724; }
        .info-row { margin-bottom: 15px; }
        .info-label { font-weight: bold; display: inline-block; width: 150px; }
    </style>
</head>
<body>
    <div class="header">
        <h1>Student Details</h1>
        <a href="{{ route('admin.students.index') }}" class="btn btn-secondary">Back to Students</a>
    </div>

    <div class="container">
        @if(session('success'))
            <div class="alert alert-success">{{ session('success') }}</div>
        @endif

        <div class="card">
            <h2>Student Information</h2>
            <div class="info-row">
                <span class="info-label">ID:</span>
                <span>{{ $student->id }}</span>
            </div>
            <div class="info-row">
                <span class="info-label">Name:</span>
                <span>{{ $student->name }}</span>
            </div>
            <div class="info-row">
                <span class="info-label">Email:</span>
                <span>{{ $student->email }}</span>
            </div>
        </div>

        <div class="card">
            <h2>Enrolled Courses</h2>
            @if($student->enrollments->count() > 0)
                <table>
                    <thead>
                        <tr>
                            <th>Course</th>
                            <th>Status</th>
                            <th>Fee Amount</th>
                            <th>Fee Status</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($student->enrollments as $enrollment)
                            <tr>
                                <td>{{ $enrollment->course?->title ?? '-' }}</td>
                                <td>{{ ucfirst($enrollment->status) }}</td>
                                <td>{{ $enrollment->studentFee?->total_fee !== null ? number_format($enrollment->studentFee->total_fee, 2) : '-' }}</td>
                                <td>
                                    @if($enrollment->studentFee)
                                        {{ ucfirst($enrollment->studentFee->status) }}
                                    @else
                                        No fee assigned
                                    @endif
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            @else
                <p>No courses enrolled.</p>
            @endif
        </div>
    </div>
</body>
</html>
