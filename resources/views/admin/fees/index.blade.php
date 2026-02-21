<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Fees</title>
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body { font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, Oxygen, Ubuntu, Cantarell, sans-serif; background: #f5f5f5; }
        .header { background: white; padding: 20px; box-shadow: 0 2px 4px rgba(0,0,0,0.1); margin-bottom: 30px; }
        .header-content { max-width: 1200px; margin: 0 auto; display:flex; align-items:center; justify-content:space-between; gap:16px; flex-wrap:wrap; }
        h1 { color: #333; font-size: 22px; }
        .container { max-width: 1200px; margin: 0 auto; padding: 0 20px; }
        .card { background: white; padding: 24px; border-radius: 8px; box-shadow: 0 2px 4px rgba(0,0,0,0.1); }
        .row { display:flex; gap: 12px; align-items:center; flex-wrap:wrap; }
        .btn { padding: 10px 16px; background: #4a90e2; color: white; border: none; border-radius: 4px; cursor: pointer; text-decoration: none; display: inline-block; font-size: 14px; }
        .btn:hover { background: #357abd; }
        .btn-secondary { background: #6c757d; }
        .btn-secondary:hover { background: #5a6268; }
        .btn-danger { background: #dc3545; }
        .btn-danger:hover { background: #c82333; }
        .table { width: 100%; border-collapse: collapse; margin-top: 16px; }
        .table th, .table td { padding: 12px; text-align: left; border-bottom: 1px solid #ddd; }
        .table th { background: #f8f9fa; font-weight: 600; color: #333; }
        input[type="number"] { padding:10px; border:1px solid #ddd; border-radius:4px; width: 220px; }
        .muted { color:#666; font-size:13px; }
        .alert { padding: 12px; margin-bottom: 16px; border-radius: 4px; background: #d4edda; color: #155724; border: 1px solid #c3e6cb; }
    </style>
</head>
<body>
<div class="header">
    <div class="header-content">
        <div>
            <h1>Fees - {{ $course->title }}</h1>
            <div class="muted" style="margin-top:6px;">Set course fee template</div>
        </div>
        <div class="row">
            @include('admin.partials.back-button', ['back' => route('admin.courses.index')])
        </div>
    </div>
</div>

<div class="container">
    <div class="card">
        @if(session('success'))
            <div class="alert">{{ session('success') }}</div>
        @endif

        <div class="row" style="justify-content:space-between;">
            <div>
                <div style="font-weight:700; color:#111;">Course Fee</div>
                <div class="muted" style="margin-top:4px;">Amount students will be charged for this course</div>
            </div>
        </div>

        <form method="POST" action="{{ route('admin.courses.fees.store', $course) }}" class="row" style="margin-top:14px;">
            @csrf
            <input type="number" name="total_fee" step="0.01" min="0" value="{{ old('total_fee', $fee?->total_fee ?? '') }}" required>
            <button type="submit" class="btn">{{ $fee ? 'Update Fee' : 'Create Fee' }}</button>
        </form>

        <table class="table">
            <thead>
                <tr>
                    <th>ID</th>
                    <th>Course</th>
                    <th>Amount</th>
                </tr>
            </thead>
            <tbody>
                @if($fee)
                    <tr>
                        <td>{{ $fee->id }}</td>
                        <td>{{ $course->title }}</td>
                        <td>{{ $fee->total_fee ?? '-' }}</td>
                    </tr>
                @else
                    <tr>
                        <td colspan="3" style="text-align:center; padding: 24px; color:#666;">No fee set for this course.</td>
                    </tr>
                @endif
            </tbody>
        </table>

        <div style="margin-top:22px;">
            <div style="font-weight:700; color:#111;">Other Approved Courses</div>
            <div class="muted" style="margin-top:4px;">Quick links to manage fee for other approved courses</div>

            <table class="table">
                <thead>
                    <tr>
                        <th>Course</th>
                        <th>Fee Amount</th>
                        <th>Action</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse(($otherApprovedCourses ?? collect()) as $c)
                        <tr>
                            <td>{{ $c->title }}</td>
                            <td>{{ $c->fee ? ($c->fee->total_fee ?? '-') : '-' }}</td>
                            <td><a class="btn btn-secondary link-btn" href="{{ route('admin.courses.fees.index', $c) }}">Open</a></td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="3" style="text-align:center; padding: 18px; color:#666;">No other courses found.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

    @if($fee && $installments->count() > 0)
        <h2>Installments</h2>
        <table class="table">
            <thead>
                <tr>
                    <th>Installment No</th>
                    <th>Amount</th>
                    <th>Due Date</th>
                    <th>Status</th>
                    <th>Payment Action</th>
                </tr>
            </thead>
            <tbody>
                @foreach($installments as $installment)
                    <tr>
                        <td>{{ $installment->installment_no }}</td>
                        <td>{{ number_format($installment->amount, 2) }}</td>
                        <td>{{ $installment->due_date ? $installment->due_date->format('M d, Y') : '-' }}</td>
                        <td>{{ ucfirst($installment->status ?? 'pending') }}</td>
                        <td>
                            @if($installment->status === 'pending')
                                <form method="POST" action="{{ route('admin.installments.mark_paid', $installment) }}" style="display: inline;">
                                    @csrf
                                    <input type="number" name="paid_amount" step="0.01" min="1" max="{{ $installment->amount }}" required style="width: 100px; margin-right: 5px;" placeholder="Amount">
                                    <button type="submit">Mark Paid</button>
                                </form>
                            @else
                                <span>Paid</span>
                                <form method="POST" action="{{ route('admin.installments.mark_unpaid', $installment) }}" style="display: inline; margin-left: 5px;">
                                    @csrf
                                    <button type="submit">Mark Unpaid</button>
                                </form>
                            @endif
                        </td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    @elseif($fee)
        <p>No installments found for this fee.</p>
    @endif
</div>
</body>
</html>
