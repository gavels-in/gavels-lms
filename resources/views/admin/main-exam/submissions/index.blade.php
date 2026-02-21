@extends('admin.layouts.app')

@section('title', 'Main Exam Submissions')

@section('content')
    <div class="container">
        <h2>Main Exam Submissions</h2>

        @if(session('success'))
            <div class="alert alert-success">{{ session('success') }}</div>
        @endif
        @if(session('error'))
            <div class="alert alert-danger">{{ session('error') }}</div>
        @endif

        <div class="card" style="margin-bottom:16px;">
            <div class="card-body">
                <form method="POST" action="{{ route('admin.main-exam.submissions.credentials.upload') }}" enctype="multipart/form-data">
                    @csrf
                    <div>
                        <label>Upload Credentials CSV (columns: student_name,father_name,mother_name,exam_login_id,exam_login_password,exam_link)</label>
                        <input type="file" name="csv" required />
                        <button class="btn btn-primary" type="submit">Upload</button>
                    </div>
                </form>
            </div>
        </div>

        <div class="card">
            <div class="card-body">
                <table class="table">
                    <thead>
                    <tr>
                        <th>ID</th>
                        <th>Student</th>
                        <th>Course</th>
                        <th>Status</th>
                        <th>Mode</th>
                        <th>Fee</th>
                        <th>Signature</th>
                        <th>Credentials</th>
                        <th>Actions</th>
                    </tr>
                    </thead>
                    <tbody>
                    @foreach($submissions as $s)
                        <tr>
                            <td>{{ $s->id }}</td>
                            <td>{{ $s->student?->name ?? $s->student_id }}</td>
                            <td>{{ $s->course?->title ?? $s->course_id }}</td>
                            <td>{{ $s->status }}</td>
                            <td>{{ $s->exam_mode }}</td>
                            <td>{{ (int) $s->exam_fee }}</td>
                            <td>
                                @if(!empty($s->signature_path))
                                    <img
                                        src="{{ route('admin.main-exam.submissions.signature', $s) }}"
                                        alt="Signature"
                                        style="width:180px; height:64px; object-fit:contain; border:1px solid #e5e7eb; border-radius:8px; background:#f8fafc;"
                                    >
                                    <div style="margin-top:6px; display:flex; gap:8px; flex-wrap:wrap;">
                                        <a href="{{ route('admin.main-exam.submissions.signature', $s) }}" target="_blank" rel="noopener">View</a>
                                        <a href="{{ route('admin.main-exam.submissions.signature.download', $s) }}">Download</a>
                                    </div>
                                @else
                                    -
                                @endif
                            </td>
                            <td>{{ $s->credentials_released ? 'Released' : 'No' }}</td>
                            <td>
                                <form method="POST" action="{{ route('admin.main-exam.submissions.approve', $s) }}" style="display:inline;">
                                    @csrf
                                    <button class="btn btn-sm btn-success" type="submit">Approve</button>
                                </form>
                                <form method="POST" action="{{ route('admin.main-exam.submissions.reject', $s) }}" style="display:inline;">
                                    @csrf
                                    <button class="btn btn-sm btn-danger" type="submit">Reject</button>
                                </form>
                                <form method="POST" action="{{ route('admin.main-exam.submissions.destroy', $s) }}" style="display:inline;" onsubmit="return confirm('Delete this submission?');">
                                    @csrf
                                    @method('DELETE')
                                    <button class="btn btn-sm btn-outline-danger" type="submit">Delete</button>
                                </form>
                            </td>
                        </tr>
                    @endforeach
                    </tbody>
                </table>
            </div>
        </div>
    </div>
@endsection
