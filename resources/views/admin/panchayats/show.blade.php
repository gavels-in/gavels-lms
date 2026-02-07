<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>{{ $panchayat->name }} - Admin Dashboard</title>
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body { font-family: sans-serif; background: #f5f5f5; }
        .header { background: white; padding: 20px; margin-bottom: 20px; }
        .container { max-width: 1200px; margin: 0 auto; padding: 20px; }
        .card { background: white; padding: 20px; border-radius: 4px; margin-bottom: 20px; }
        table { width: 100%; border-collapse: collapse; }
        th, td { padding: 12px; text-align: left; border-bottom: 1px solid #ddd; }
        th { background: #f8f9fa; }
        .btn { padding: 8px 16px; background: #4a90e2; color: white; text-decoration: none; border-radius: 4px; display: inline-block; }
        select { padding: 8px; border: 1px solid #ddd; border-radius: 4px; }
    </style>
</head>
<body>
    <div class="header">
        <h1>{{ $panchayat->name }}</h1>
        @include('admin.partials.back-button', ['back' => route('admin.panchayats.index')])
        <a href="{{ route('admin.panchayats.edit', $panchayat) }}" class="btn">Edit</a>
    </div>

    <div class="container">
        <div class="card">
            <p><strong>Created by:</strong> {{ $panchayat->admin->name }}</p>
            <p><strong>Created:</strong> {{ $panchayat->created_at->format('M d, Y') }}</p>
            <p><strong>Students:</strong> {{ $panchayat->students->count() }}</p>
        </div>

        <div class="card">
            <h2>Assign Student to Panchayat</h2>
            <form method="POST" action="" id="assignForm">
                @csrf
                <select name="student_id" id="studentSelect" required>
                    <option value="">Select Student</option>
                    @foreach(\App\Models\User::where('role', 'student')->get() as $student)
                        <option value="{{ $student->id }}">{{ $student->name }} ({{ $student->email }})</option>
                    @endforeach
                </select>
                <input type="hidden" name="panchayat_id" value="{{ $panchayat->id }}">
                <button type="submit" class="btn">Assign</button>
            </form>
        </div>

        <div class="card">
            <h2>Students</h2>
            <table>
                <thead>
                    <tr>
                        <th>Name</th>
                        <th>Email</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($panchayat->students as $student)
                        <tr>
                            <td>{{ $student->name }}</td>
                            <td>{{ $student->email }}</td>
                            <td>
                                <form method="POST" action="{{ route('admin.students.assign-panchayat', $student) }}" style="display: inline;">
                                    @csrf
                                    <input type="hidden" name="panchayat_id" value="">
                                    <button type="submit" onclick="return confirm('Remove from panchayat?')">Remove</button>
                                </form>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="3">No students assigned.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    <script>
        document.getElementById('assignForm').addEventListener('submit', function(e) {
            e.preventDefault();
            const studentId = document.getElementById('studentSelect').value;
            if (!studentId) {
                alert('Please select a student');
                return;
            }
            const form = this;
            form.action = '{{ route("admin.students.assign-panchayat", ["student" => ":id"]) }}'.replace(':id', studentId);
            form.submit();
        });
    </script>
</body>
</html>
