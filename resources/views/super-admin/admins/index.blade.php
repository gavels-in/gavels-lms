@extends('super-admin.layouts.app')

@section('title', 'Manage Admins - Super Admin')
@section('topbar_title', 'Manage Admins')
@section('topbar_subtitle', 'Create and manage institute admins')

@section('content')
    <div class="card" style="display:grid; gap:1rem;">
        <div style="display:flex; align-items:center; justify-content:space-between; gap:0.75rem; flex-wrap:wrap;">
            <h1 style="font-size:1.25rem;">Manage Admins</h1>
            <div style="display:flex; gap:0.6rem; flex-wrap:wrap;">
                <a href="{{ route('super-admin.dashboard') }}" class="btn btn-outline">Back to Dashboard</a>
                <a href="{{ route('super-admin.admins.create') }}" class="btn btn-primary">Create Admin</a>
            </div>
        </div>

            @if(session('success'))
                <div class="alert">{{ session('success') }}</div>
            @endif

            <table class="table">
                <thead>
                    <tr>
                        <th>Name</th>
                        <th>Email</th>
                        <th>Login URL</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($admins as $admin)
                        <tr>
                            <td>{{ $admin->name }}</td>
                            <td>{{ $admin->email }}</td>
                            <td>
                                @php
                                    $adminSlug = $slugs[$admin->id]->slug ?? null;
                                    $loginUrl = $adminSlug ? url('/' . $adminSlug . '/login') : null;
                                @endphp
                                @if($loginUrl)
                                    <div class="copy-row">
                                        <input class="form-control" style="min-width: 260px; font-size: 13px;" type="text" readonly value="{{ $loginUrl }}" data-login-url>
                                        <button type="button" class="btn btn-sm btn-outline" data-copy-btn>Copy</button>
                                    </div>
                                @else
                                    -
                                @endif
                            </td>
                            <td>
                                <a href="{{ route('super-admin.admins.edit', $admin) }}" class="btn btn-sm btn-outline">Edit</a>
                                <form method="POST" action="{{ route('super-admin.admins.destroy', $admin) }}" style="display: inline;">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="btn btn-sm btn-danger" onclick="return confirm('Are you sure you want to delete this admin?')">Delete</button>
                                </form>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="4">No admins found.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
    </div>

    <script>
        document.addEventListener('click', function (e) {
            var btn = e.target && e.target.closest('[data-copy-btn]');
            if (!btn) return;

            var row = btn.closest('td');
            if (!row) return;

            var input = row.querySelector('[data-login-url]');
            if (!input) return;

            var text = input.value || '';
            if (!text) return;

            function onSuccess() {
                var oldText = btn.textContent;
                btn.textContent = 'Copied';
                setTimeout(function () { btn.textContent = oldText; }, 1200);
            }

            if (navigator.clipboard && navigator.clipboard.writeText) {
                navigator.clipboard.writeText(text).then(onSuccess).catch(function () {
                    input.select();
                    try {
                        document.execCommand('copy');
                        onSuccess();
                    } catch (err) {}
                    input.setSelectionRange(0, 0);
                });
                return;
            }

            input.select();
            try {
                document.execCommand('copy');
                onSuccess();
            } catch (err) {}
            input.setSelectionRange(0, 0);
        });
    </script>
@endsection
