<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Edit Installment - Admin</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body class="bg-light">
    <div class="container py-4">
        <div class="d-flex justify-content-between align-items-center mb-4">
            <h1 class="h3 mb-0">Edit Installment #{{ $installment->installment_no }}</h1>
            <a href="{{ route('admin.student-fees.installments.index', $studentFee) }}" class="btn btn-outline-secondary btn-sm">Back to Installments</a>
        </div>

        @if(session('success'))
            <div class="alert alert-success alert-dismissible fade show" role="alert">{{ session('success') }}
                <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
            </div>
        @endif
        @if(session('error'))
            <div class="alert alert-danger alert-dismissible fade show" role="alert">{{ session('error') }}
                <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
            </div>
        @endif
        @if($errors->any())
            <div class="alert alert-danger alert-dismissible fade show" role="alert">
                <ul class="mb-0">@foreach($errors->all() as $e)<li>{{ $e }}</li>@endforeach</ul>
                <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
            </div>
        @endif

        <div class="card">
            <div class="card-header"><strong>Installment details</strong></div>
            <div class="card-body">
                <form action="{{ route('admin.student-installments.update', $installment) }}" method="POST">
                    @csrf
                    @method('PUT')
                    <div class="row g-3">
                        <div class="col-md-4">
                            <label for="amount" class="form-label">Amount (₹) <span class="text-danger">*</span></label>
                            <input type="number" name="amount" id="amount" class="form-control" step="0.01" min="0.01" required
                                   value="{{ old('amount', $installment->amount) }}">
                        </div>
                        <div class="col-md-4">
                            <label for="due_date" class="form-label">Due Date <span class="text-danger">*</span></label>
                            <input type="date" name="due_date" id="due_date" class="form-control" required
                                   value="{{ old('due_date', $installment->due_date ? $installment->due_date->format('Y-m-d') : '') }}">
                        </div>
                        <div class="col-12"><hr class="my-2"><strong>Late fee slabs</strong></div>
                        <div class="col-md-4">
                            <label for="late_fee_1_3" class="form-label">Late Fee 1–3 days (₹)</label>
                            <input type="number" name="late_fee_1_3" id="late_fee_1_3" class="form-control" step="0.01" min="0" value="{{ old('late_fee_1_3', $installment->lateFees->firstWhere('days_from', 1)?->late_amount ?? 0) }}">
                        </div>
                        <div class="col-md-4">
                            <label for="late_fee_4_7" class="form-label">Late Fee 4–7 days (₹)</label>
                            <input type="number" name="late_fee_4_7" id="late_fee_4_7" class="form-control" step="0.01" min="0" value="{{ old('late_fee_4_7', $installment->lateFees->firstWhere('days_from', 4)?->late_amount ?? 0) }}">
                        </div>
                        <div class="col-md-4">
                            <label for="late_fee_8_plus" class="form-label">Late Fee 8+ days (₹)</label>
                            <input type="number" name="late_fee_8_plus" id="late_fee_8_plus" class="form-control" step="0.01" min="0" value="{{ old('late_fee_8_plus', $installment->lateFees->firstWhere('days_from', 8)?->late_amount ?? 0) }}">
                        </div>
                        <div class="col-12 d-flex gap-2">
                            <button type="submit" class="btn btn-primary">Update Installment</button>
                            <a href="{{ route('admin.student-fees.installments.index', $studentFee) }}" class="btn btn-outline-secondary">Cancel</a>
                        </div>
                    </div>
                </form>
            </div>
        </div>
    </div>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
