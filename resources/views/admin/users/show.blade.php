<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>{{ $user->name }} - Admin Dashboard</title>
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body { font-family: sans-serif; background: #f5f5f5; }
        .header { background: white; padding: 20px; margin-bottom: 20px; }
        .container { max-width: 800px; margin: 0 auto; padding: 20px; }
        .card { background: white; padding: 20px; border-radius: 4px; }
        .btn { padding: 8px 16px; background: #4a90e2; color: white; text-decoration: none; border-radius: 4px; }
    </style>
</head>
<body>
    <div class="header">
        <h1>User Details</h1>
        @include('admin.partials.back-button', ['back' => route('admin.users.index')])
    </div>

    <div class="container">
        <div class="card">
            <p><strong>Name:</strong> {{ $user->name }}</p>
            <p><strong>Email:</strong> {{ $user->email }}</p>
            <p><strong>Role:</strong> {{ ucfirst($user->role) }}</p>
            <p><strong>Panchayat:</strong> {{ $user->panchayat ? $user->panchayat->name : 'Not assigned' }}</p>
            <p><strong>Created:</strong> {{ $user->created_at->format('M d, Y') }}</p>
            @if($user->role === 'student')
                <form method="POST" action="{{ route('admin.students.assign-panchayat', $user) }}" style="margin-top: 20px;">
                    @csrf
                    <select name="panchayat_id">
                        <option value="">No Panchayat</option>
                        @foreach(\App\Models\Panchayat::all() as $panchayat)
                            <option value="{{ $panchayat->id }}" {{ $user->panchayat_id === $panchayat->id ? 'selected' : '' }}>
                                {{ $panchayat->name }}
                            </option>
                        @endforeach
                    </select>
                    <button type="submit" class="btn">Assign Panchayat</button>
                </form>
            @endif
            <a href="{{ route('admin.users.edit', $user) }}" class="btn">Edit</a>
        </div>
    </div>
</body>
</html>
