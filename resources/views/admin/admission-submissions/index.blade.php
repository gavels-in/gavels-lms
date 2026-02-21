<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admission Forms - Admin Dashboard</title>
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body { font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, Oxygen, Ubuntu, Cantarell, sans-serif; background: #f5f5f5; }
        .header { background: white; padding: 20px; box-shadow: 0 2px 4px rgba(0,0,0,0.1); margin-bottom: 30px; }
        .header-content { max-width: 1200px; margin: 0 auto; display: flex; justify-content: space-between; align-items: center; }
        h1 { color: #333; font-size: 24px; }
        .btn { padding: 10px 20px; background: #4a90e2; color: white; border: none; border-radius: 4px; cursor: pointer; text-decoration: none; display: inline-block; font-size: 14px; }
        .btn:hover { background: #357abd; }
        .btn-sm { padding: 6px 12px; font-size: 12px; }
        .container { max-width: 1200px; margin: 0 auto; padding: 0 20px; }
        .card { background: white; border-radius: 8px; box-shadow: 0 2px 4px rgba(0,0,0,0.1); overflow: hidden; }
        table { width: 100%; border-collapse: collapse; }
        th, td { padding: 15px; text-align: left; border-bottom: 1px solid #eee; }
        th { background: #f8f9fa; color: #666; font-weight: 600; font-size: 14px; }
        td { color: #333; font-size: 14px; }
        tr:hover { background: #f8f9fa; }
        .status-pill { padding: 4px 10px; border-radius: 999px; font-size: 12px; display: inline-block; border: 1px solid #ddd; background: #fff; }
        .status-approved { background: #dcfce7; color: #166534; border-color: #86efac; }
        .status-rejected { background: #fee2e2; color: #991b1b; border-color: #fca5a5; }
        .status-pending { background: #fef3c7; color: #92400e; border-color: #fcd34d; }
        .status-default { background: #e5e7eb; color: #374151; border-color: #d1d5db; }
        .alert { padding: 12px 16px; border-radius: 8px; margin: 0 0 14px; }
        .alert-success { background: #d4edda; color: #155724; }
        .alert-danger { background: #fee; color: #c33; }
    </style>
</head>
<body>
    <div class="header">
        <div class="header-content">
            <h1>Admission Forms</h1>
            <div>
                @include('admin.partials.back-button')
            </div>
        </div>
    </div>

    <div class="container">
        <div class="card">
            @if(session('success'))
                <div class="alert alert-success" style="margin:16px;">{{ session('success') }}</div>
            @endif
            @if(session('error'))
                <div class="alert alert-danger" style="margin:16px;">{{ session('error') }}</div>
            @endif

            <table>
                <thead>
                    <tr>
                        <th>Student</th>
                        <th>Course</th>
                        <th>Mobile</th>
                        <th>Email</th>
                        <th>Status</th>
                        <th>Submitted</th>
                        <th>Action</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($submissions as $submission)
                        <tr>
                            <td>{{ $submission->student?->name ?? ($submission->candidate_name ?? 'N/A') }}</td>
                            <td>{{ $submission->course?->title ?? ($submission->programme_name ?? 'N/A') }}</td>
                            <td>{{ $submission->mobile ?? 'N/A' }}</td>
                            <td>{{ $submission->email ?? 'N/A' }}</td>
                            @php
                                $statusText = (string) ($submission->status ?? 'N/A');
                                $statusNorm = strtolower(trim($statusText));
                                $statusClass = $statusNorm === 'approved'
                                    ? 'status-approved'
                                    : ($statusNorm === 'rejected'
                                        ? 'status-rejected'
                                        : (in_array($statusNorm, ['pending', 'in review', 'under review'], true)
                                            ? 'status-pending'
                                            : 'status-default'));
                            @endphp
                            <td><span class="status-pill {{ $statusClass }}">{{ $statusText }}</span></td>
                            <td>{{ $submission->created_at ? $submission->created_at->format('M d, Y') : 'N/A' }}</td>
                            <td>
                                <a class="btn btn-sm" href="{{ route('admin.admission-submissions.show', $submission) }}">View</a>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" style="text-align:center; padding:40px; color:#666;">No admission forms found.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</body>
</html>
