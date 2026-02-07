<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Add Late Fee Rule - Admin</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body class="bg-light">
<div class="container py-4">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <h3 class="mb-0">Add Late Fee Rule</h3>
        @include('admin.partials.back-button', ['back' => route('admin.late-fee-rules.index')])
    </div>

    @if($errors->any())
        <div class="alert alert-danger">
            <ul class="mb-0">@foreach($errors->all() as $e)<li>{{ $e }}</li>@endforeach</ul>
        </div>
    @endif

    <div class="card">
        <div class="card-body">
            <form method="POST" action="{{ route('admin.late-fee-rules.store') }}">
                @csrf
                <div class="mb-4">
                    <label for="course_id" class="form-label">Course <span class="text-danger">*</span></label>
                    <select name="course_id" id="course_id" class="form-select" required>
                        <option value="">-- Select Course --</option>
                        @foreach($courses as $c)
                            <option value="{{ $c->id }}" {{ old('course_id') == $c->id ? 'selected' : '' }}>{{ $c->title }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="mb-4">
                    <label class="form-label">Plan <span class="text-danger">*</span></label>
                    <div>
                        <div class="form-check form-check-inline">
                            <input class="form-check-input" type="radio" name="plan" id="plan_a" value="A" {{ old('plan', 'A') === 'A' ? 'checked' : '' }}>
                            <label class="form-check-label" for="plan_a">A (Per Installment)</label>
                        </div>
                        <div class="form-check form-check-inline">
                            <input class="form-check-input" type="radio" name="plan" id="plan_b" value="B" {{ old('plan') === 'B' ? 'checked' : '' }}>
                            <label class="form-check-label" for="plan_b">B (Final Installment Only)</label>
                        </div>
                    </div>
                </div>
                <div class="mb-4">
                    <label class="form-label">Slabs (fixed structure)</label>
                    <table class="table table-bordered">
                        <thead class="table-light">
                            <tr>
                                <th>Slab</th>
                                <th>From Days</th>
                                <th>To Days</th>
                                <th>Late Fee Amount (₹)</th>
                            </tr>
                        </thead>
                        <tbody>
                            <tr>
                                <td>1</td>
                                <td>1</td>
                                <td>3</td>
                                <td><input type="number" name="slab_1_amount" class="form-control" value="{{ old('slab_1_amount', 100) }}" step="0.01" min="0" required></td>
                            </tr>
                            <tr>
                                <td>2</td>
                                <td>4</td>
                                <td>7</td>
                                <td><input type="number" name="slab_2_amount" class="form-control" value="{{ old('slab_2_amount', 200) }}" step="0.01" min="0" required></td>
                            </tr>
                            <tr>
                                <td>3</td>
                                <td>8</td>
                                <td>+ (open-ended)</td>
                                <td><input type="number" name="slab_3_amount" class="form-control" value="{{ old('slab_3_amount', 300) }}" step="0.01" min="0" required></td>
                            </tr>
                        </tbody>
                    </table>
                </div>
                <button type="submit" class="btn btn-primary">Save Late Fee Rules</button>
                <a href="{{ route('admin.late-fee-rules.index') }}" class="btn btn-outline-secondary">Cancel</a>
            </form>
        </div>
    </div>
</div>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
