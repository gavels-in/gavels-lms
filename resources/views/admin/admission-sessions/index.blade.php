@extends('admin.layouts.app')

@section('title', 'Admission Sessions')

@section('content')
    <div class="container">
        <div class="card" style="margin-bottom: 1rem;">
            <div class="card-body">
                <h2 style="margin-bottom: 0.75rem;">Settings - Admission Sessions</h2>

                @if(session('success'))
                    <div class="alert alert-success">{{ session('success') }}</div>
                @endif
                @if(session('error'))
                    <div class="alert alert-danger">{{ session('error') }}</div>
                @endif

                <form method="POST" action="{{ route('admin.admission-sessions.store') }}" style="display:grid; grid-template-columns:repeat(auto-fit, minmax(220px, 1fr)); gap:0.75rem; align-items:end;">
                    @csrf
                    <div>
                        <label style="display:block; font-size:0.82rem; margin-bottom:0.3rem; color:#475569;">Session Name *</label>
                        <select class="form-control" name="session_name" required>
                            <option value="">Select Session</option>
                            <option value="July" @selected(old('session_name') === 'July')>July</option>
                            <option value="January" @selected(old('session_name') === 'January')>January</option>
                        </select>
                    </div>
                    <div>
                        <label style="display:block; font-size:0.82rem; margin-bottom:0.3rem; color:#475569;">Start Date</label>
                        <input class="form-control" type="date" name="start_date" value="{{ old('start_date') }}" />
                    </div>
                    <div>
                        <label style="display:block; font-size:0.82rem; margin-bottom:0.3rem; color:#475569;">End Date</label>
                        <input class="form-control" type="date" name="end_date" value="{{ old('end_date') }}" />
                    </div>
                    <div>
                        <label style="display:block; font-size:0.82rem; margin-bottom:0.3rem; color:#475569;">Late Fee Start Day</label>
                        <input class="form-control" type="number" min="0" name="late_fee_after_days" value="{{ old('late_fee_after_days') }}" placeholder="e.g. 10" />
                    </div>
                    <div>
                        <label style="display:block; font-size:0.82rem; margin-bottom:0.3rem; color:#475569;">Late Admission Fee</label>
                        <input class="form-control" type="number" min="0" step="0.01" name="late_admission_fee" value="{{ old('late_admission_fee', '0') }}" placeholder="e.g. 250" />
                    </div>
                    <div>
                        <label style="display:block; font-size:0.82rem; margin-bottom:0.3rem; color:#475569;">Status</label>
                        <select class="form-control" name="is_active">
                            <option value="1" selected>Active</option>
                            <option value="0">Inactive</option>
                        </select>
                    </div>
                    <div>
                        <button class="btn btn-primary" type="submit">Create Session</button>
                    </div>
                </form>

                @if($errors->any())
                    <div class="alert alert-danger" style="margin-top:0.75rem;">
                        <ul style="margin:0; padding-left:1rem;">
                            @foreach($errors->all() as $error)
                                <li>{{ $error }}</li>
                            @endforeach
                        </ul>
                    </div>
                @endif
            </div>
        </div>

        <div class="card">
            <div class="card-body">
                <h3 style="margin-bottom:0.75rem;">Your Sessions</h3>

                <form method="GET" action="{{ route('admin.admission-sessions.index') }}" style="display:grid; grid-template-columns:repeat(auto-fit, minmax(200px, 1fr)); gap:0.65rem; align-items:end; margin-bottom:0.85rem;">
                    <div>
                        <label style="display:block; font-size:0.82rem; margin-bottom:0.3rem; color:#475569;">Search</label>
                        <input class="form-control" type="text" name="search" value="{{ $filters['search'] ?? '' }}" maxlength="120" placeholder="Search by session name" />
                    </div>
                    <div>
                        <label style="display:block; font-size:0.82rem; margin-bottom:0.3rem; color:#475569;">Status</label>
                        <select class="form-control" name="status">
                            <option value="all" @selected(($filters['status'] ?? 'all') === 'all')>All</option>
                            <option value="active" @selected(($filters['status'] ?? 'all') === 'active')>Active</option>
                            <option value="inactive" @selected(($filters['status'] ?? 'all') === 'inactive')>Inactive</option>
                        </select>
                    </div>
                    <div>
                        <label style="display:block; font-size:0.82rem; margin-bottom:0.3rem; color:#475569;">Sort</label>
                        <select class="form-control" name="sort">
                            <option value="latest" @selected(($filters['sort'] ?? 'latest') === 'latest')>Latest</option>
                            <option value="oldest" @selected(($filters['sort'] ?? 'latest') === 'oldest')>Oldest</option>
                            <option value="name_asc" @selected(($filters['sort'] ?? 'latest') === 'name_asc')>Name (A-Z)</option>
                            <option value="name_desc" @selected(($filters['sort'] ?? 'latest') === 'name_desc')>Name (Z-A)</option>
                            <option value="start_date_desc" @selected(($filters['sort'] ?? 'latest') === 'start_date_desc')>Start Date (Newest)</option>
                            <option value="start_date_asc" @selected(($filters['sort'] ?? 'latest') === 'start_date_asc')>Start Date (Oldest)</option>
                        </select>
                    </div>
                    <div style="display:flex; gap:0.5rem;">
                        <button type="submit" class="btn btn-primary">Apply</button>
                        <a href="{{ route('admin.admission-sessions.index') }}" class="btn" style="background:#475569;">Reset</a>
                    </div>
                </form>

                <div style="overflow:auto;">
                    <table class="table">
                        <thead>
                            <tr>
                                <th>Session</th>
                                <th>Start</th>
                                <th>End</th>
                                <th>Total Days</th>
                                <th>Late Fee Rule</th>
                                <th>Status</th>
                                <th>Linked Students</th>
                                <th style="min-width:420px;">Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse($sessions as $session)
                                @php
                                    $linkedCount = (int) ($linkedCounts[(int) $session->id] ?? 0);
                                    $totalDays = ($session->start_date && $session->end_date)
                                        ? ($session->start_date->copy()->startOfDay()->diffInDays($session->end_date->copy()->startOfDay()) + 1)
                                        : null;
                                    $lateRuleText = ((int) ($session->late_fee_after_days ?? 0) >= 0 && (float) ($session->late_admission_fee ?? 0) > 0)
                                        ? 'After Day ' . (int) ($session->late_fee_after_days ?? 0) . ' => ₹' . number_format((float) ($session->late_admission_fee ?? 0), 2)
                                        : 'No late fee';
                                @endphp
                                <tr>
                                    <td>{{ $session->session_name }}</td>
                                    <td>{{ $session->start_date ? $session->start_date->format('d M Y') : '-' }}</td>
                                    <td>{{ $session->end_date ? $session->end_date->format('d M Y') : '-' }}</td>
                                    <td>{{ $totalDays !== null ? $totalDays : '-' }}</td>
                                    <td>{{ $lateRuleText }}</td>
                                    <td>{{ $session->is_active ? 'Active' : 'Inactive' }}</td>
                                    <td>{{ $linkedCount }}</td>
                                    <td>
                                        <div style="display:flex; gap:0.5rem; flex-wrap:wrap; margin-bottom:0.5rem;">
                                            <form method="POST" action="{{ route('admin.admission-sessions.toggle-status', $session) }}">
                                                @csrf
                                                <input type="hidden" name="is_active" value="{{ $session->is_active ? 0 : 1 }}" />
                                                <button type="submit" class="btn btn-sm" style="background:#0f766e;">{{ $session->is_active ? 'Deactivate' : 'Activate' }}</button>
                                            </form>

                                            <form method="POST" action="{{ route('admin.admission-sessions.destroy', $session) }}" onsubmit="return confirm('Delete this session?');">
                                                @csrf
                                                @method('DELETE')
                                                <button type="submit" class="btn btn-sm btn-danger" {{ $linkedCount > 0 ? 'disabled' : '' }}>Delete</button>
                                            </form>
                                        </div>

                                        <form method="POST" action="{{ route('admin.admission-sessions.update', $session) }}" style="display:grid; grid-template-columns:repeat(auto-fit,minmax(130px,1fr)); gap:0.5rem;">
                                            @csrf
                                            @method('PUT')
                                            <select class="form-control" name="session_name" required>
                                                @if(!in_array($session->session_name, ['July', 'January'], true))
                                                    <option value="{{ $session->session_name }}" selected>{{ $session->session_name }}</option>
                                                @endif
                                                <option value="July" {{ $session->session_name === 'July' ? 'selected' : '' }}>July</option>
                                                <option value="January" {{ $session->session_name === 'January' ? 'selected' : '' }}>January</option>
                                            </select>
                                            <input class="form-control" type="date" name="start_date" value="{{ $session->start_date ? $session->start_date->format('Y-m-d') : '' }}" />
                                            <input class="form-control" type="date" name="end_date" value="{{ $session->end_date ? $session->end_date->format('Y-m-d') : '' }}" />
                                            <input class="form-control" type="number" min="0" name="late_fee_after_days" value="{{ old('late_fee_after_days', $session->late_fee_after_days) }}" placeholder="Late day" />
                                            <input class="form-control" type="number" min="0" step="0.01" name="late_admission_fee" value="{{ old('late_admission_fee', number_format((float) ($session->late_admission_fee ?? 0), 2, '.', '')) }}" placeholder="Late fee" />
                                            <select class="form-control" name="is_active">
                                                <option value="1" {{ $session->is_active ? 'selected' : '' }}>Active</option>
                                                <option value="0" {{ !$session->is_active ? 'selected' : '' }}>Inactive</option>
                                            </select>
                                            <button type="submit" class="btn btn-sm btn-primary">Save</button>
                                        </form>
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="8">No admission sessions created yet.</td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>

                <div style="margin-top:0.85rem;">
                    {{ $sessions->links() }}
                </div>
            </div>
        </div>
    </div>
@endsection
