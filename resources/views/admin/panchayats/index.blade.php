@extends('admin.layouts.app')

@section('title', 'Panchayats')
@section('topbar_title', 'Panchayats')
@section('topbar_subtitle', 'Manage panchayat master records')

@section('content')
<div style="display:grid; gap:1rem;">
    <section class="card" style="display:flex; justify-content:space-between; align-items:flex-start; gap:0.75rem; flex-wrap:wrap;">
        <div>
            <h1 style="font-size:1.2rem;">Panchayats Management</h1>
            <p class="text-muted" style="margin-top:0.25rem; font-size:0.86rem;">Dashboard ke design ke saath aligned listing.</p>
        </div>
        <div style="display:flex; gap:0.5rem; align-items:center;">
            @include('admin.partials.back-button')
            <a href="{{ route('admin.panchayats.create') }}" class="btn btn-primary">+ Create Panchayat</a>
        </div>
    </section>

    <section class="table-card">
        @if(session('success'))
            <div class="alert alert-success" style="margin-bottom:0.75rem;">{{ session('success') }}</div>
        @endif

        <div style="overflow-x:auto;">
            <table class="table">
                <thead>
                    <tr>
                        <th>Name</th>
                        <th>Created By</th>
                        <th>Students</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($panchayats as $panchayat)
                        <tr>
                            <td>{{ $panchayat->name }}</td>
                            <td>{{ $panchayat->admin->name ?? '—' }}</td>
                            <td>{{ $panchayat->students->count() }}</td>
                            <td>
                                <div style="display:flex; gap:0.4rem; flex-wrap:wrap;">
                                    <a href="{{ route('admin.panchayats.show', $panchayat) }}" class="btn btn-sm btn-outline">View</a>
                                    <a href="{{ route('admin.panchayats.edit', $panchayat) }}" class="btn btn-sm btn-primary">Edit</a>
                                    <form method="POST" action="{{ route('admin.panchayats.destroy', $panchayat) }}" style="display:inline;">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="btn btn-sm btn-danger" onclick="return confirm('Delete this panchayat?')">Delete</button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="4" class="text-muted">No panchayats found.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </section>
</div>
@endsection
