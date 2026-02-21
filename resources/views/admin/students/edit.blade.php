<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Edit Student - Admin Dashboard</title>
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body { font-family: sans-serif; background: #f5f5f5; }
        .header { background: white; padding: 20px; margin-bottom: 20px; }
        .container { max-width: 800px; margin: 0 auto; padding: 20px; }
        .card { background: white; padding: 20px; border-radius: 4px; }
        .form-group { margin-bottom: 15px; }
        label { display: block; margin-bottom: 5px; }
        input { width: 100%; padding: 8px; border: 1px solid #ddd; border-radius: 4px; }
        select { width: 100%; padding: 8px; border: 1px solid #ddd; border-radius: 4px; }
        .btn { padding: 10px 20px; background: #4a90e2; color: white; border: none; border-radius: 4px; cursor: pointer; text-decoration: none; display: inline-block; }
        .error { color: #dc3545; font-size: 12px; }
    </style>
</head>
<body>
    <div class="header">
        <h1>Edit Student</h1>
        @include('admin.partials.back-button', ['back' => route('admin.students.index')])
    </div>

    <div class="container">
        <div class="card">
            <form method="POST" action="{{ route('admin.students.update', $student) }}">
                @csrf
                @method('PUT')

                <div class="form-group">
                    <label>Name *</label>
                    <input type="text" name="name" value="{{ old('name', $student->name) }}" required>
                    @error('name')<div class="error">{{ $message }}</div>@enderror
                </div>

                <div class="form-group">
                    <label>Email *</label>
                    <input type="email" name="email" value="{{ old('email', $student->email) }}" required>
                    @error('email')<div class="error">{{ $message }}</div>@enderror
                </div>

                <div class="form-group">
                    <label>Password (leave blank to keep current)</label>
                    <input type="password" name="password">
                    @error('password')<div class="error">{{ $message }}</div>@enderror
                </div>

                <div class="form-group">
                    <label>Confirm Password</label>
                    <input type="password" name="password_confirmation">
                </div>

                <div class="form-group">
                    <label>Panchayat</label>
                    <select name="panchayat_id">
                        <option value="">-- Select Panchayat --</option>
                        @foreach(($panchayats ?? []) as $p)
                            <option value="{{ $p->id }}" {{ (string) old('panchayat_id', $student->panchayat_id) === (string) $p->id ? 'selected' : '' }}>{{ $p->name }}</option>
                        @endforeach
                    </select>
                    @error('panchayat_id')<div class="error">{{ $message }}</div>@enderror
                </div>

                <div class="form-group">
                    <label>Admission Session</label>
                    <select name="admission_session_id">
                        <option value="">-- Select Admission Session --</option>
                        @foreach(($admissionSessions ?? []) as $session)
                            <option value="{{ $session->id }}" {{ (string) old('admission_session_id', $student->admission_session_id) === (string) $session->id ? 'selected' : '' }}>
                                {{ $session->session_name }}{{ $session->is_active ? '' : ' (Inactive)' }}
                            </option>
                        @endforeach
                    </select>
                    @error('admission_session_id')<div class="error">{{ $message }}</div>@enderror
                </div>

                <button type="submit" class="btn">Update Student</button>
            </form>
        </div>
    </div>
</body>
</html>
