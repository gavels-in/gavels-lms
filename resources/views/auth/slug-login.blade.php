<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login</title>
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body {
            font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, Oxygen, Ubuntu, Cantarell, sans-serif;
            background: #f5f5f5;
            display: flex;
            justify-content: center;
            align-items: center;
            min-height: 100vh;
            padding: 20px;
        }
        .container {
            background: white;
            padding: 40px;
            border-radius: 8px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
            width: 100%;
            max-width: 420px;
        }
        .brand { display:flex; justify-content:center; margin-bottom: 14px; }
        h1 { margin-bottom: 10px; color: #333; font-size: 24px; text-align:center; }
        .subtitle { color: #666; margin-bottom: 26px; font-size: 14px; text-align:center; }
        .form-group { margin-bottom: 20px; }
        label { display: block; margin-bottom: 5px; color: #333; font-weight: 500; font-size: 14px; }
        input[type="email"], input[type="password"] {
            width: 100%; padding: 10px; border: 1px solid #ddd; border-radius: 4px; font-size: 14px;
        }
        input[type="email"]:focus, input[type="password"]:focus { outline: none; border-color: #4a90e2; }
        .checkbox-group { display: flex; align-items: center; margin-bottom: 20px; }
        .checkbox-group input[type="checkbox"] { margin-right: 8px; }
        .checkbox-group label { margin: 0; font-weight: normal; }
        .btn { width: 100%; padding: 12px; background: #4a90e2; color: white; border: none; border-radius: 4px; font-size: 16px; cursor: pointer; }
        .btn:hover { background: #357abd; }
        .error { color: #dc2626; font-size: 13px; margin-top: 6px; }
        .links { margin-top: 20px; text-align: center; font-size: 14px; color: #666; }
        .links a { color: #4a90e2; text-decoration: none; }
        .links a:hover { text-decoration: underline; }
    </style>
</head>
<body>
    <div class="container">
        <div class="brand">
            @include('partials.brand-header', ['brandName' => $brandName ?? null, 'brandLogo' => $brandLogo ?? null])
        </div>

        <h1>Login</h1>
        <div class="subtitle">Sign in to continue</div>

        <form method="POST" action="/{{ $slug }}/login">
            @csrf

            <div class="form-group">
                <label for="email">Email</label>
                <input type="email" id="email" name="email" value="{{ old('email') }}" required>
                @error('email')<div class="error">{{ $message }}</div>@enderror
            </div>

            <div class="form-group">
                <label for="password">Password</label>
                <input type="password" id="password" name="password" required>
                @error('password')<div class="error">{{ $message }}</div>@enderror
            </div>

            <div class="checkbox-group">
                <input type="checkbox" id="remember" name="remember" value="1">
                <label for="remember">Remember me</label>
            </div>

            <button type="submit" class="btn">Login</button>
        </form>

        <div class="links">
            Don't have an account? <a href="/{{ $slug }}/register">Register here</a>
        </div>
    </div>
</body>
</html>
