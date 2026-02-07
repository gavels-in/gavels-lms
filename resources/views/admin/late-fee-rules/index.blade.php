<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Late Fee Rules - Admin</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body class="bg-light">
<div class="container py-4">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <h3 class="mb-0">Late Fee Rules</h3>
        <div class="d-flex gap-2">
            <a href="{{ route('admin.late-fee-rules.create') }}" class="btn btn-primary">Add Late Fee Rule</a>
            @include('admin.partials.back-button', ['back' => route('admin.dashboard')])
        </div>
    </div>

    @if(session('success'))
        <div class="alert alert-success alert-dismissible fade show">
            {{ session('success') }}
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    @endif
    @if(session('info'))
        <div class="alert alert-info alert-dismissible fade show">
            {{ session('info') }}
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    @endif
    @if(session('error'))
        <div class="alert alert-danger alert-dismissible fade show">
            {{ session('error') }}
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    @endif

    <div class="card">
        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="table table-hover mb-0">
                    <thead class="table-light">
                        <tr>
                            <th>Course</th>
                            <th>Plan</th>
                            <th>Slab</th>
                            <th>Amount</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($rulesGrouped as $courseId => $data)
                            @php $course = $data['course'] ?? null; @endphp
                            @if($course)
                                @foreach($data['plans'] ?? [] as $plan => $rules)
                                    <tr>
                                        <td>{{ $course->title }}</td>
                                        <td>Plan {{ $plan }}</td>
                                        <td>
                                            @foreach($rules as $rule)
                                                @php
                                                    $to = (int) ($rule->to_days ?? 999);
                                                    $from = (int) $rule->from_days;
                                                    $label = $to >= 999 ? $from . '+' : $from . '–' . $to;
                                                @endphp
                                                {{ $label }} days
                                                @if(!$loop->last)<br>@endif
                                            @endforeach
                                        </td>
                                        <td>
                                            @foreach($rules as $rule)
                                                ₹{{ number_format((float) $rule->amount, 2) }}
                                                @if(!$loop->last)<br>@endif
                                            @endforeach
                                        </td>
                                        <td>
                                            <a href="{{ route('admin.late-fee-rules.edit', ['id' => $courseId, 'plan' => $plan]) }}" class="btn btn-sm btn-outline-primary">Edit</a>
                                            <form method="POST" action="{{ route('admin.late-fee-rules.destroy', $courseId) }}" class="d-inline" onsubmit="return confirm('Delete these rules?');">
                                                @csrf
                                                @method('DELETE')
                                                <input type="hidden" name="plan" value="{{ $plan }}">
                                                <button type="submit" class="btn btn-sm btn-outline-danger">Delete</button>
                                            </form>
                                        </td>
                                    </tr>
                                @endforeach
                            @endif
                        @empty
                            <tr>
                                <td colspan="5" class="text-muted py-4">No late fee rules. Click "Add Late Fee Rule" to create.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
