@extends('super-admin.layouts.app')

@section('title', 'Students - Super Admin')
@section('topbar_title', 'Students (Read Only)')
@section('topbar_subtitle', 'Cross-institute student overview')

@section('content')
    <div class="card" style="display:grid; gap:1rem;">
        <div style="display:flex; align-items:center; justify-content:space-between; gap:0.75rem; flex-wrap:wrap;">
            <h1 style="font-size:1.25rem;">Students (Read Only)</h1>
            <a href="{{ route('super-admin.dashboard') }}" class="btn btn-outline">Back to Dashboard</a>
        </div>

            <table class="table">
                <thead>
                    <tr>
                        <th>Name</th>
                        <th>Email</th>
                        <th>Admin ID</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($students as $student)
                        <tr>
                            <td>{{ $student->name }}</td>
                            <td>{{ $student->email }}</td>
                            <td>{{ (int) ($student->admin_id ?? 0) > 0 ? (int) $student->admin_id : '—' }}</td>
                            <td>
                                <form method="POST" action="{{ route('super-admin.students.destroy', $student) }}" onsubmit="return confirm('Delete this student?');" style="display:inline;">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="btn btn-sm btn-danger">Delete</button>
                                </form>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="4" style="text-align:center; color:#64748b;">No students found.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
    </div>
@endsection
