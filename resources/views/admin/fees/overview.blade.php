<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Fees Overview</title>
</head>
<body>
    <h1>Fees Overview</h1>

    <p><a href="{{ route('admin.dashboard') }}">Back to Dashboard</a></p>

    <table border="1" cellpadding="8" cellspacing="0">
        <thead>
            <tr>
                <th>Course</th>
                <th>Fee Amount</th>
                <th>Status</th>
                <th>Actions</th>
            </tr>
        </thead>
        <tbody>
            @forelse($courses as $course)
                <tr>
                    <td>{{ $course->title }}</td>
                    <td>{{ $course->fee ? number_format($course->fee->total_amount, 2) : '-' }}</td>
                    <td>{{ $course->fee && isset($course->fee->status) ? ucfirst($course->fee->status) : ($course->fee ? 'Pending' : 'No Fee') }}</td>
                    <td>
                        <a href="{{ route('admin.courses.fees.index', $course) }}">Manage Fees</a>
                    </td>
                </tr>
            @empty
                <tr>
                    <td colspan="4">No courses found.</td>
                </tr>
            @endforelse
        </tbody>
    </table>
</body>
</html>
