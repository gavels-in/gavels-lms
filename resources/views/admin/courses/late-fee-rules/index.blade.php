<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Course Late Fee Rules - Admin</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body class="bg-light">
<div class="container py-4">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <h3 class="mb-0">Course Late Fee Rules</h3>
        @include('admin.partials.back-button', ['back' => route('admin.fees.index')])
    </div>

    @if(session('success'))
        <div class="alert alert-success alert-dismissible fade show">
            {{ session('success') }}
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    @endif
    @if($errors->any())
        <div class="alert alert-danger alert-dismissible fade show">
            <ul class="mb-0">
                @foreach($errors->all() as $err)
                    <li>{{ $err }}</li>
                @endforeach
            </ul>
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    @endif

    <form method="POST" action="{{ route('admin.courses.late-fee-rules.store') }}" class="card mb-4">
        @csrf
        <div class="card-body">
            <div class="row g-3 mb-4">
                <div class="col-md-6">
                    <label for="course_id" class="form-label">Select Course</label>
                    <select name="course_id" id="course_id" class="form-select" required>
                        <option value="">-- Select Course --</option>
                        @foreach($courses as $c)
                            <option value="{{ $c->id }}" {{ (old('course_id', $selectedCourseId ?? null) == $c->id) ? 'selected' : '' }}>{{ $c->title }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-6">
                    <label for="plan" class="form-label">Select Plan</label>
                    <select name="plan" id="plan" class="form-select" required>
                        <option value="A" {{ old('plan', 'A') === 'A' ? 'selected' : '' }}>A = Per Installment</option>
                        <option value="B" {{ old('plan') === 'B' ? 'selected' : '' }}>B = Final Installment Only</option>
                    </select>
                </div>
            </div>

            <table class="table table-bordered">
                <thead class="table-light">
                    <tr>
                        <th>From Days</th>
                        <th>To Days</th>
                        <th>Late Fee Amount (₹)</th>
                    </tr>
                </thead>
                <tbody>
                    @for($i = 0; $i < 3; $i++)
                        <tr>
                            <td>
                                <input type="number" name="slabs[{{ $i }}][from_days]" class="form-control"
                                    value="{{ old("slabs.{$i}.from_days", [1, 4, 8][$i]) }}" min="0" required>
                            </td>
                            <td>
                                @if($i === 2)
                                    <input type="number" name="slabs[{{ $i }}][to_days]" class="form-control"
                                        value="{{ old("slabs.{$i}.to_days") }}" min="0" placeholder="Blank = open-ended">
                                @else
                                    <input type="number" name="slabs[{{ $i }}][to_days]" class="form-control"
                                        value="{{ old("slabs.{$i}.to_days", [3, 7, null][$i]) }}" min="0" required>
                                @endif
                            </td>
                            <td>
                                <input type="number" name="slabs[{{ $i }}][amount]" class="form-control"
                                    value="{{ old("slabs.{$i}.amount", [100, 200, 300][$i]) }}" step="0.01" min="0" required>
                            </td>
                        </tr>
                    @endfor
                </tbody>
            </table>
            <p class="text-muted small mb-0">Last slab: leave To Days blank for open-ended (e.g. 8+ days).</p>

            <button type="submit" class="btn btn-primary mt-3">Save Late Fee Rules</button>
        </div>
    </form>

    <h5 class="mb-3">Existing Rules</h5>
    @if(empty($rulesGrouped))
        <p class="text-muted">No late fee rules saved yet.</p>
    @else
        @foreach($rulesGrouped as $courseId => $data)
            @php $course = $data['course'] ?? null; @endphp
            @if($course)
                <div class="card mb-3">
                    <div class="card-header">
                        <strong>{{ $course->title }}</strong>
                    </div>
                    <div class="card-body">
                        @foreach($data['plans'] ?? [] as $plan => $rules)
                            <div class="mb-3">
                                <strong>Plan {{ $plan }}</strong>
                                <ul class="mb-0 mt-1">
                                    @foreach($rules as $rule)
                                        @php
                                            $to = (int) ($rule->to_days ?? 999);
                                            $from = (int) $rule->from_days;
                                            $label = $to >= 999 ? $from . '+ days' : $from . '–' . $to . ' days';
                                        @endphp
                                        <li>{{ $label }} → ₹{{ number_format((float) $rule->amount, 2) }}</li>
                                    @endforeach
                                </ul>
                            </div>
                        @endforeach
                    </div>
                </div>
            @endif
        @endforeach
    @endif
</div>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
