<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Enrollments - Admin Dashboard</title>
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }
        body {
            font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, Oxygen, Ubuntu, Cantarell, sans-serif;
            background: #f5f5f5;
        }
        .header {
            background: white;
            padding: 20px;
            box-shadow: 0 2px 4px rgba(0,0,0,0.1);
            margin-bottom: 30px;
        }
        .header-content {
            max-width: 1200px;
            margin: 0 auto;
        }
        h1 {
            color: #333;
            font-size: 24px;
        }
        .btn {
            padding: 10px 20px;
            background: #4a90e2;
            color: white;
            border: none;
            border-radius: 4px;
            cursor: pointer;
            text-decoration: none;
            display: inline-block;
            font-size: 14px;
        }
        .btn:hover {
            background: #357abd;
        }
        .btn-secondary {
            background: #6c757d;
        }
        .btn-secondary:hover {
            background: #5a6268;
        }
        .btn-sm {
            padding: 6px 12px;
            font-size: 12px;
        }
        .btn-danger {
            background: #dc3545;
        }
        .btn-danger:hover {
            background: #c82333;
        }
        .btn-success {
            background: #28a745;
        }
        .btn-success:hover {
            background: #218838;
        }
        .container {
            max-width: 1200px;
            margin: 0 auto;
            padding: 0 20px;
        }
        .card {
            background: white;
            padding: 30px;
            border-radius: 8px;
            box-shadow: 0 2px 4px rgba(0,0,0,0.1);
        }
        table {
            width: 100%;
            border-collapse: collapse;
        }
        th, td {
            padding: 12px;
            text-align: left;
            border-bottom: 1px solid #ddd;
        }
        th {
            background: #f8f9fa;
            font-weight: 600;
            color: #333;
        }
        .status-enrolled {
            color: #28a745;
            font-weight: 500;
        }
        .status-blocked {
            color: #dc3545;
            font-weight: 500;
        }
        .alert {
            padding: 12px;
            margin-bottom: 20px;
            border-radius: 4px;
            background: #d4edda;
            color: #155724;
            border: 1px solid #c3e6cb;
        }
    </style>
</head>
<body>
    <div class="header">
        <div class="header-content">
            <h1>Enrollments Management</h1>
            @include('admin.partials.back-button')
        </div>
    </div>

    <div class="container">
        <div class="card">
            @if(session('success'))
                <div class="alert">{{ session('success') }}</div>
            @endif

            <table>
                <thead>
                    <tr>
                        <th>Student</th>
                        <th>Course</th>
                        <th>Status</th>
                        <th>Enrolled Date</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($enrollments as $enrollment)
                        <tr>
                            <td>{{ $enrollment->user?->name ?? 'N/A' }}</td>
                            <td>{{ $enrollment->course?->title ?? 'N/A' }}</td>
                            <td>
                                <span class="status-{{ $enrollment->status }}">
                                    {{ ucfirst($enrollment->status) }}
                                </span>
                            </td>
                            <td>{{ $enrollment->created_at->format('M d, Y') }}</td>
                            <td>
                                @php
                                    $pairKey = (int) ($enrollment->user_id ?? 0) . '-' . (int) ($enrollment->course_id ?? 0);
                                    $admissionSubmissionId = $submissionIdByPair[$pairKey] ?? null;
                                @endphp
                                @if($admissionSubmissionId)
                                    <a href="{{ route('admin.admission-submissions.show', $admissionSubmissionId) }}" class="btn btn-secondary btn-sm">View Admission</a>
                                @endif

                                <form method="POST" action="{{ route('admin.enrollments.toggle', $enrollment) }}" style="display: inline;">
                                    @csrf
                                    @if($enrollment->status === 'enrolled')
                                        <button type="submit" class="btn btn-danger btn-sm">Block</button>
                                    @else
                                        <button type="submit" class="btn btn-success btn-sm">Unblock</button>
                                    @endif
                                </form>

                                <form method="POST" action="{{ route('admin.enrollments.destroy', $enrollment) }}" style="display: inline;" onsubmit="return confirm('Warning 1/3: This will permanently delete this enrollment. Continue?') && confirm('Warning 2/3: This can remove related fee/installment records (if unpaid). Continue?') && confirm('Warning 3/3: Last confirmation. Delete now?');">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="btn btn-danger btn-sm">Delete</button>
                                </form>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5" style="text-align: center; padding: 40px; color: #666;">
                                No enrollments found.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</body>
</html>
