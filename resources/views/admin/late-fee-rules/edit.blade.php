<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Edit Late Fee Rule - Admin</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body class="bg-light">
<div class="container py-4">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <h3 class="mb-0">Edit Late Fee Rule - {{ $course->title }} (Plan {{ $plan }})</h3>
        @include('admin.partials.back-button', ['back' => route('admin.late-fee-rules.index')])
    </div>

    @if($errors->any())
        <div class="alert alert-danger">
            <ul class="mb-0">@foreach($errors->all() as $e)<li>{{ $e }}</li>@endforeach</ul>
        </div>
    @endif

    <div class="card">
        <div class="card-body">
            <form method="POST" action="{{ route('admin.late-fee-rules.update', $course->id) }}">
                @csrf
                @method('PUT')
                <input type="hidden" name="plan" value="{{ $plan }}">
                <div class="mb-4">
                    <label class="form-label">Course</label>
                    <input type="text" class="form-control" value="{{ $course->title }}" readonly disabled>
                </div>
                <div class="mb-4">
                    <label class="form-label">Plan</label>
                    <input type="text" class="form-control" value="Plan {{ $plan }}" readonly disabled>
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
                                <td><input type="number" name="slab_1_amount" class="form-control" value="{{ old('slab_1_amount', $rules[0]->amount ?? 100) }}" step="0.01" min="0" required></td>
                            </tr>
                            <tr>
                                <td>2</td>
                                <td>4</td>
                                <td>7</td>
                                <td><input type="number" name="slab_2_amount" class="form-control" value="{{ old('slab_2_amount', $rules[1]->amount ?? 200) }}" step="0.01" min="0" required></td>
                            </tr>
                            <tr>
                                <td>3</td>
                                <td>8</td>
                                <td>+ (open-ended)</td>
                                <td><input type="number" name="slab_3_amount" class="form-control" value="{{ old('slab_3_amount', $rules[2]->amount ?? 300) }}" step="0.01" min="0" required></td>
                            </tr>
                        </tbody>
                    </table>
                </div>
                <button type="submit" class="btn btn-primary">Update Late Fee Rules</button>
                <a href="{{ route('admin.late-fee-rules.index') }}" class="btn btn-outline-secondary">Cancel</a>
            </form>
        </div>
    </div>
</div>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
