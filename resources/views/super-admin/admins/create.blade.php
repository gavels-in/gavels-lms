@extends('super-admin.layouts.app')

@section('title', 'Create Admin - Super Admin')
@section('topbar_title', 'Create Admin')
@section('topbar_subtitle', 'Add a new admin account for institute management')

@section('content')
    <div class="card" style="max-width: 860px; margin: 0 auto;">
        <div style="display:flex; align-items:center; justify-content:space-between; gap:0.75rem; margin-bottom:1rem;">
            <h1 style="font-size:1.2rem;">Create Admin</h1>
            <a href="{{ route('super-admin.admins.index') }}" class="btn btn-outline">Back</a>
        </div>

            <form method="POST" action="{{ route('super-admin.admins.store') }}">
                @csrf

                <div class="form-group">
                    <label>Name *</label>
                    <input class="form-control" type="text" name="name" value="{{ old('name') }}" required>
                    @error('name')<div class="error">{{ $message }}</div>@enderror
                </div>

                <div class="form-group">
                    <label>Email *</label>
                    <input class="form-control" type="email" name="email" value="{{ old('email') }}" required>
                    @error('email')<div class="error">{{ $message }}</div>@enderror
                </div>

                <div class="form-group">
                    <label>Password *</label>
                    <input class="form-control" type="password" name="password" required>
                    @error('password')<div class="error">{{ $message }}</div>@enderror
                </div>

                <div class="form-group">
                    <label>Confirm Password *</label>
                    <input class="form-control" type="password" name="password_confirmation" required>
                </div>

                <button type="submit" class="btn btn-primary">Create Admin</button>
            </form>
    </div>
@endsection
