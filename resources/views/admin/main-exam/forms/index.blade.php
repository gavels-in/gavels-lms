@extends('admin.layouts.app')

@section('title', 'Main Exam Forms')

@section('content')
    <div class="container">
        <h2>Main University Exam Forms</h2>

        @if(session('success'))
            <div class="alert alert-success">{{ session('success') }}</div>
        @endif
        @if(session('error'))
            <div class="alert alert-danger">{{ session('error') }}</div>
        @endif

        <div class="card" style="margin-bottom: 16px;">
            <div class="card-body">
                <form method="POST" action="{{ route('admin.main-exam.forms.store') }}">
                    @csrf
                    <div style="display:grid; grid-template-columns: 1fr 1fr; gap: 12px; max-width: 900px;">
                        <div>
                            <label>Course</label>
                            <select name="course_id" required class="form-control">
                                <option value="">Select</option>
                                @foreach($courses as $c)
                                    <option value="{{ $c->id }}">{{ $c->title }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div>
                            <label>Enabled</label>
                            <select name="is_enabled" class="form-control">
                                <option value="0">No</option>
                                <option value="1">Yes</option>
                            </select>
                        </div>
                        <div>
                            <label>Start date</label>
                            <input type="date" name="start_date" required class="form-control" />
                        </div>
                        <div>
                            <label>End date</label>
                            <input type="date" name="end_date" required class="form-control" />
                        </div>
                        <div>
                            <label>Open mode fee</label>
                            <input type="number" name="open_mode_fee" required class="form-control" min="0" />
                        </div>
                        <div>
                            <label>Center mode fee</label>
                            <input type="number" name="center_mode_fee" required class="form-control" min="0" />
                        </div>
                    </div>

                    <div style="margin-top: 12px;">
                        <button class="btn btn-primary" type="submit">Create</button>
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
                        <th>Course</th>
                        <th>Window</th>
                        <th>Fees</th>
                        <th>Enabled</th>
                        <th>Actions</th>
                    </tr>
                    </thead>
                    <tbody>
                    @foreach($forms as $f)
                        <tr>
                            <td>{{ $f->id }}</td>
                            <td>{{ $f->course?->title ?? $f->course_id }}</td>
                            <td>{{ $f->start_date }} to {{ $f->end_date }}</td>
                            <td>Open: {{ (int) $f->open_mode_fee }} / Center: {{ (int) $f->center_mode_fee }}</td>
                            <td>{{ $f->is_enabled ? 'Yes' : 'No' }}</td>
                            <td>
                                <form method="POST" action="{{ route('admin.main-exam.forms.update', $f) }}">
                                    @csrf
                                    @method('PUT')
                                    <input type="date" name="start_date" value="{{ $f->start_date }}" required />
                                    <input type="date" name="end_date" value="{{ $f->end_date }}" required />
                                    <input type="number" name="open_mode_fee" value="{{ (int) $f->open_mode_fee }}" required min="0" style="width:100px;" />
                                    <input type="number" name="center_mode_fee" value="{{ (int) $f->center_mode_fee }}" required min="0" style="width:100px;" />
                                    <select name="is_enabled">
                                        <option value="0" @selected(!$f->is_enabled)>No</option>
                                        <option value="1" @selected($f->is_enabled)>Yes</option>
                                    </select>
                                    <button class="btn btn-sm btn-primary" type="submit">Save</button>
                                </form>
                                <form method="POST" action="{{ route('admin.main-exam.forms.destroy', $f) }}" style="margin-top:8px;" onsubmit="return confirm('Delete this exam form window?');">
                                    @csrf
                                    @method('DELETE')
                                    <button class="btn btn-sm btn-danger" type="submit">Delete</button>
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
