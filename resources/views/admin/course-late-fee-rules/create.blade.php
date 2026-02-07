<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Add Late Fee Rule - {{ $course->title }}</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body class="bg-light">
<div class="container py-4">
    <h3 class="mb-4">Add Late Fee Rule: {{ $course->title }}</h3>
    @include('admin.partials.back-button', ['back' => route('admin.courses.late-fee-rules.index', $course)])

    <div class="card mt-3">
        <div class="card-body">
            <form method="POST" action="{{ route('admin.courses.late-fee-rules.store', $course) }}">
                @csrf
                <div class="mb-3">
                    <label class="form-label">Plan</label>
                    <select name="plan" class="form-select" required>
                        <option value="A">A (per installment)</option>
                        <option value="B">B (last installment only)</option>
                    </select>
                </div>
                <div class="mb-3">
                    <label class="form-label">From Days</label>
                    <input type="number" name="from_days" class="form-control" min="0" required>
                </div>
                <div class="mb-3">
                    <label class="form-label">To Days</label>
                    <input type="number" name="to_days" class="form-control" min="0" required>
                </div>
                <div class="mb-3">
                    <label class="form-label">Amount (₹)</label>
                    <input type="number" name="amount" class="form-control" step="0.01" min="0" required>
                </div>
                <button type="submit" class="btn btn-primary">Create</button>
            </form>
        </div>
    </div>
</div>
</body>
</html>
