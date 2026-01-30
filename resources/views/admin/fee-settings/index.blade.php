<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Fee Settings - Admin</title>
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body { font-family: sans-serif; background: #f5f5f5; }
        .header { background: white; padding: 20px; margin-bottom: 20px; }
        .container { max-width: 800px; margin: 0 auto; padding: 20px; }
        .card { background: white; padding: 20px; border-radius: 4px; }
        .form-group { margin-bottom: 15px; }
        label { display: block; margin-bottom: 5px; }
        .radio-group { margin-top: 8px; }
        .radio-option { margin-bottom: 10px; display: flex; align-items: flex-start; gap: 8px; }
        .radio-option input { width: auto; margin-top: 3px; }
        .radio-option span { line-height: 1.4; }
        .btn { padding: 10px 20px; background: #4a90e2; color: white; border: none; border-radius: 4px; cursor: pointer; }
        .alert { padding: 12px; margin-bottom: 20px; background: #d4edda; color: #155724; border-radius: 4px; }
        .alert-danger { background: #f8d7da; color: #721c24; }
    </style>
</head>
<body>
    <div class="header">
        <h1>Fee Settings</h1>
        <a href="{{ route('admin.dashboard') }}">Back to Dashboard</a>
    </div>

    <div class="container">
        <div class="card">
            @if(session('success'))
                <div class="alert">{{ session('success') }}</div>
            @endif
            @if($errors->any())
                <div class="alert alert-danger">
                    <ul class="mb-0">@foreach($errors->all() as $e)<li>{{ $e }}</li>@endforeach</ul>
                </div>
            @endif

            <form method="POST" action="{{ route('admin.fee-settings.update') }}">
                @csrf

                <div class="form-group">
                    <label><strong>Late fee charging</strong></label>
                    <p style="margin-bottom:8px;color:#666;">Choose when late fee is added to payments.</p>
                    <div class="radio-group">
                        <label class="radio-option">
                            <input type="radio" name="late_fee_mode" value="per_installment" {{ old('late_fee_mode', $lateFeeMode) === 'per_installment' ? 'checked' : '' }}>
                            <span>( ) Apply late fee on each installment</span>
                        </label>
                        <label class="radio-option">
                            <input type="radio" name="late_fee_mode" value="last_installment" {{ old('late_fee_mode', $lateFeeMode) === 'last_installment' ? 'checked' : '' }}>
                            <span>( ) Add total late fee to last installment only</span>
                        </label>
                    </div>
                </div>

                <button type="submit" class="btn">Save</button>
            </form>
        </div>
    </div>
</body>
</html>
