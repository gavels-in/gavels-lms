<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Panchayats - Admin Dashboard</title>
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body { font-family: sans-serif; background: #f5f5f5; }
        .header { background: white; padding: 20px; margin-bottom: 20px; }
        .container { max-width: 1200px; margin: 0 auto; padding: 20px; }
        .card { background: white; padding: 20px; border-radius: 4px; }
        table { width: 100%; border-collapse: collapse; }
        th, td { padding: 12px; text-align: left; border-bottom: 1px solid #ddd; }
        th { background: #f8f9fa; }
        .btn { padding: 8px 16px; background: #4a90e2; color: white; text-decoration: none; border-radius: 4px; display: inline-block; }
        .btn-danger { background: #dc3545; }
        .alert { padding: 12px; margin-bottom: 20px; background: #d4edda; color: #155724; border-radius: 4px; }
    </style>
</head>
<body>
    <div class="header">
        <h1>Panchayats Management</h1>
        <a href="{{ route('admin.dashboard') }}" class="btn">Back to Dashboard</a>
        <a href="{{ route('admin.panchayats.create') }}" class="btn">Create Panchayat</a>
    </div>

    <div class="container">
        <div class="card">
            @if(session('success'))
                <div class="alert">{{ session('success') }}</div>
            @endif

            <table>
                <thead>
                    <tr>
                        <th>Name</th>
                        <th>Created By</th>
                        <th>Students Count</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($panchayats as $panchayat)
                        <tr>
                            <td>{{ $panchayat->name }}</td>
                            <td>{{ $panchayat->admin->name }}</td>
                            <td>{{ $panchayat->students->count() }}</td>
                            <td>
                                <a href="{{ route('admin.panchayats.show', $panchayat) }}">View</a>
                                <a href="{{ route('admin.panchayats.edit', $panchayat) }}">Edit</a>
                                <form method="POST" action="{{ route('admin.panchayats.destroy', $panchayat) }}" style="display: inline;">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="btn-danger" onclick="return confirm('Delete?')">Delete</button>
                                </form>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="4">No panchayats found.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</body>
</html>
