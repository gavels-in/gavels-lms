<!DOCTYPE html>
<html>
<head>
    <title>Panchayat Dashboard</title>
</head>
<body>
    <h1>Panchayat Dashboard</h1>
    <p>Welcome, {{ auth()->user()->name }}</p>
    <form method="POST" action="{{ route('logout') }}" style="display: inline;">
        @csrf
        <button type="submit">Logout</button>
    </form>
</body>
</html>
