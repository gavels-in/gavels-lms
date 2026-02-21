@extends('super-admin.layouts.app')

@section('title', 'Super Admin Dashboard')
@section('topbar_title', 'Super Admin Dashboard')
@section('topbar_subtitle', 'System overview and management shortcuts')

@section('content')
    <div class="card" style="display:grid; gap:0.9rem;">
        <h1>Super Admin Dashboard</h1>
        <p style="color:#64748b; margin:0;">Welcome to the Super Admin dashboard.</p>
        <div style="display:flex; flex-wrap:wrap; gap:0.7rem; margin-top:0.2rem;">
            <a href="{{ route('super-admin.admins.index') }}" class="btn btn-primary">Manage Admins</a>
            <a href="{{ route('super-admin.students.index') }}" class="btn btn-outline">View Students</a>
        </div>
    </div>
@endsection
