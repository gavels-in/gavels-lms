@extends('admin.layouts.app')

@section('title', 'Edit Panchayat')
@section('topbar_title', 'Edit Panchayat')
@section('topbar_subtitle', 'Update panchayat details')

@section('content')
<div style="max-width:760px; margin:0 auto; display:grid; gap:1rem;">
    <section class="card" style="display:flex; justify-content:space-between; align-items:flex-start; gap:0.75rem; flex-wrap:wrap;">
        <div>
            <h1 style="font-size:1.2rem;">Edit Panchayat</h1>
            <p style="color:var(--lms-muted); margin-top:0.25rem; font-size:0.86rem;">{{ $panchayat->name }}</p>
        </div>
        @include('admin.partials.back-button', ['back' => route('admin.panchayats.index')])
    </section>

    <section class="card">
        <form method="POST" action="{{ route('admin.panchayats.update', $panchayat) }}" style="display:grid; gap:0.95rem;">
            @csrf
            @method('PUT')

            <div class="form-group">
                <label class="label-text" for="name">Name *</label>
                <input id="name" type="text" class="form-control" name="name" value="{{ old('name', $panchayat->name) }}" required>
                @error('name')<div style="color:#dc2626; font-size:0.78rem; margin-top:0.25rem;">{{ $message }}</div>@enderror
            </div>

            <div class="form-group">
                <label class="label-text" for="intro_video_url">Intro Video URL</label>
                <input id="intro_video_url" type="url" class="form-control" name="intro_video_url" value="{{ old('intro_video_url', $panchayat->intro_video_url) }}" placeholder="https://...">
                @error('intro_video_url')<div style="color:#dc2626; font-size:0.78rem; margin-top:0.25rem;">{{ $message }}</div>@enderror
            </div>

            <div style="display:flex; gap:0.5rem; justify-content:flex-end;">
                <a href="{{ route('admin.panchayats.index') }}" class="btn btn-outline">Cancel</a>
                <button type="submit" class="btn btn-primary">Update Panchayat</button>
            </div>
        </form>
    </section>
</div>
@endsection
