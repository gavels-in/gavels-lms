@extends('super-admin.layouts.app')

@section('title', 'Edit Admin - Super Admin')
@section('topbar_title', 'Edit Admin')
@section('topbar_subtitle', 'Update admin account details')

@section('content')
    <div class="card" style="max-width: 860px; margin: 0 auto;">
        <div style="display:flex; align-items:center; justify-content:space-between; gap:0.75rem; margin-bottom:1rem;">
            <h1 style="font-size:1.2rem;">Edit Admin</h1>
            <a href="{{ route('super-admin.admins.index') }}" class="btn btn-outline">Back</a>
        </div>

            <form method="POST" action="{{ route('super-admin.admins.update', $admin) }}">
                @csrf
                @method('PUT')

                <div class="form-group">
                    <label>Name *</label>
                    <input class="form-control" type="text" name="name" value="{{ old('name', $admin->name) }}" required>
                    @error('name')<div class="error">{{ $message }}</div>@enderror
                </div>

                <div class="form-group">
                    <label>Email *</label>
                    <input class="form-control" type="email" name="email" value="{{ old('email', $admin->email) }}" required>
                    @error('email')<div class="error">{{ $message }}</div>@enderror
                </div>

                <div class="form-group">
                    <label>Password (leave blank to keep current)</label>
                    <input class="form-control" type="password" name="password">
                    @error('password')<div class="error">{{ $message }}</div>@enderror
                </div>

                <div class="form-group">
                    <label>Confirm Password</label>
                    <input class="form-control" type="password" name="password_confirmation">
                </div>

                <button type="submit" class="btn btn-primary">Update Admin</button>
            </form>
    </div>
@endsection
