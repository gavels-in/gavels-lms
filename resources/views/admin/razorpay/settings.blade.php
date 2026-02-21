<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Razorpay Settings - Admin Dashboard</title>
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body { font-family: sans-serif; background: #f5f5f5; }
        .header { background: white; padding: 20px; margin-bottom: 20px; }
        .container { max-width: 800px; margin: 0 auto; padding: 20px; }
        .card { background: white; padding: 20px; border-radius: 4px; }
        .form-group { margin-bottom: 15px; }
        label { display: block; margin-bottom: 5px; }
        input { width: 100%; padding: 8px; border: 1px solid #ddd; border-radius: 4px; }
        .btn { padding: 10px 20px; background: #4a90e2; color: white; border: none; border-radius: 4px; cursor: pointer; }
        .alert { padding: 12px; margin-bottom: 20px; background: #d4edda; color: #155724; border-radius: 4px; }
        .alert-error { padding: 12px; margin-bottom: 20px; background: #f8d7da; color: #721c24; border-radius: 4px; }
    </style>
</head>
<body>
    <div class="header">
        <h1>Razorpay Settings</h1>
        @include('admin.partials.back-button')
    </div>

    <div class="container">
        <div class="card">
            @if(session('success'))
                <div class="alert">{{ session('success') }}</div>
            @endif

            @if(session('error'))
                <div class="alert-error">{{ session('error') }}</div>
            @endif

            @if ($errors->any())
                <div class="alert-error">
                    @foreach ($errors->all() as $error)
                        <div>{{ $error }}</div>
                    @endforeach
                </div>
            @endif

            <form method="POST" action="{{ route('admin.razorpay.settings.update') }}">
                @csrf

                <div class="form-group">
                    <label>Key ID *</label>
                    <input type="text" name="key_id" value="{{ old('key_id', $settings?->razorpay_key_id) }}" required>
                </div>

                <div class="form-group">
                    <label>Key Secret *</label>
                    <input type="password" name="key_secret" value="" placeholder="{{ $settings ? 'Enter new secret to update' : '' }}" required>
                </div>

                <div class="form-group">
                    <label>Webhook Secret *</label>
                    <input type="password" name="webhook_secret" value="" placeholder="{{ $settings?->razorpay_webhook_secret ? 'Enter new secret to update' : '' }}" required>
                </div>

                <button type="submit" class="btn">Save Settings</button>
            </form>
        </div>
    </div>
</body>
</html>
