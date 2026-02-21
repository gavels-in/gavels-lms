@extends('admin.layouts.app')

@section('title', $panchayat->name . ' - Panchayat')
@section('topbar_title', 'Panchayat Details')
@section('topbar_subtitle', 'Manage students under this panchayat')

@section('content')
<div style="display:grid; gap:1rem;">
    <section class="card" style="display:flex; justify-content:space-between; align-items:flex-start; gap:0.75rem; flex-wrap:wrap;">
        <div>
            <h1 style="font-size:1.2rem;">{{ $panchayat->name }}</h1>
            <p style="color:var(--lms-muted); margin-top:0.25rem; font-size:0.86rem;">Created by {{ $panchayat->admin->name ?? '—' }}</p>
        </div>
        <div style="display:flex; gap:0.5rem; align-items:center;">
            @include('admin.partials.back-button', ['back' => route('admin.panchayats.index')])
            <a href="{{ route('admin.panchayats.edit', $panchayat) }}" class="btn btn-primary">Edit</a>
        </div>
    </section>

    <section class="kpi-grid" style="display:grid; grid-template-columns:repeat(3,minmax(0,1fr)); gap:0.75rem;">
        <article class="card"><div class="label-text">Created On</div><div style="margin-top:0.35rem; font-weight:700;">{{ optional($panchayat->created_at)->format('d M Y') ?? '—' }}</div></article>
        <article class="card"><div class="label-text">Total Students</div><div style="margin-top:0.35rem; font-weight:700;">{{ $panchayat->students->count() }}</div></article>
        <article class="card"><div class="label-text">Intro Video</div><div style="margin-top:0.35rem; font-weight:700; font-size:0.88rem;">{{ $panchayat->intro_video_url ? 'Configured' : 'Not Set' }}</div></article>
    </section>

    <section class="card">
        <h2 style="font-size:1rem; margin-bottom:0.75rem;">Assign Student to Panchayat</h2>
        <form method="POST" action="" id="assignForm" style="display:flex; gap:0.6rem; flex-wrap:wrap; align-items:flex-end;">
            @csrf
            <div class="form-group" style="min-width:300px; flex:1; margin:0;">
                <label class="label-text" for="studentSelect">Student</label>
                <select name="student_id" id="studentSelect" class="form-control" required>
                    <option value="">Select Student</option>
                    @foreach(\App\Models\User::where('role', 'student')->orderBy('name')->get() as $student)
                        <option value="{{ $student->id }}">{{ $student->name }} ({{ $student->email }})</option>
                    @endforeach
                </select>
            </div>
            <input type="hidden" name="panchayat_id" value="{{ $panchayat->id }}">
            <button type="submit" class="btn btn-primary">Assign</button>
        </form>
    </section>

    <section class="table-card">
        <h2 style="font-size:1rem; margin-bottom:0.75rem;">Assigned Students</h2>
        <div style="overflow-x:auto;">
            <table class="table">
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
                                <form method="POST" action="{{ route('admin.students.assign-panchayat', $student) }}" style="display:inline;">
                                    @csrf
                                    <input type="hidden" name="panchayat_id" value="">
                                    <button type="submit" class="btn btn-sm btn-outline" onclick="return confirm('Remove from panchayat?')">Remove</button>
                                </form>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="3" class="text-muted">No students assigned.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </section>
</div>
@endsection

@section('scripts')
<script>
    (function () {
        var assignForm = document.getElementById('assignForm');
        if (!assignForm) return;

        assignForm.addEventListener('submit', function (e) {
            e.preventDefault();
            var studentSelect = document.getElementById('studentSelect');
            var studentId = studentSelect ? studentSelect.value : '';

            if (!studentId) {
                alert('Please select a student');
                return;
            }

            assignForm.action = '{{ route("admin.students.assign-panchayat", ["student" => ":id"]) }}'.replace(':id', studentId);
            assignForm.submit();
        });
    })();
</script>
@endsection
