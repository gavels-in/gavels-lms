<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Profile</title>
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body { font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, Oxygen, Ubuntu, sans-serif; background: #f5f5f5; }
        .header { background: white; padding: 20px; margin-bottom: 20px; }
        .container { max-width: 900px; margin: 0 auto; padding: 20px; }
        .card { background: white; padding: 20px; border-radius: 4px; }
        .form-group { margin-bottom: 15px; }
        label { display: block; margin-bottom: 5px; }
        input { width: 100%; padding: 8px; border: 1px solid #ddd; border-radius: 4px; }
        .btn { padding: 10px 20px; background: #4a90e2; color: white; border: none; border-radius: 4px; cursor: pointer; }
        .error { color: #dc3545; font-size: 12px; }
        .success { color: #16a34a; font-size: 14px; margin-bottom: 10px; }
        .logo-preview { margin-top: 10px; display: flex; align-items: center; gap: 12px; }
        .logo-preview img { width: 64px; height: 64px; object-fit: contain; border: 1px solid #e5e7eb; border-radius: 8px; background: #fff; }
        .muted { color: #6b7280; font-size: 12px; }
        .section-title { font-weight: 700; margin-bottom: 10px; }
        .divider { height: 1px; background: #eee; margin: 18px 0; }
    </style>
</head>
<body>
    <div class="header">
        <h1>Admin Profile</h1>
        @include('admin.partials.back-button', ['back' => route('admin.dashboard')])
    </div>

    <div class="container">
        <div class="card">
            @if(session('success'))
                <div class="success">{{ session('success') }}</div>
            @endif

            <div class="section-title">Brand Settings</div>
            <form method="POST" action="{{ route('admin.profile.update') }}" enctype="multipart/form-data">
                @csrf
                @method('PUT')

                <div class="form-group">
                    <label>Brand Name</label>
                    <input type="text" name="brand_name" value="{{ old('brand_name', $brand->brand_name ?? '') }}" maxlength="150">
                    @error('brand_name')<div class="error">{{ $message }}</div>@enderror
                </div>

                <div class="form-group">
                    <label>Logo Upload (jpg/jpeg/png, max 1MB)</label>
                    <input type="file" name="brand_logo" accept="image/png,image/jpeg">
                    @error('brand_logo')<div class="error">{{ $message }}</div>@enderror

                    <div class="logo-preview">
                        @if(!empty($brand?->brand_logo))
                            <img src="/{{ ltrim($brand->brand_logo, '/') }}" alt="Logo">
                        @else
                            <div class="muted">No logo uploaded</div>
                        @endif
                    </div>
                </div>

                <button type="submit" class="btn">Save Brand Settings</button>
            </form>
        </div>
    </div>
</body>
</html>
