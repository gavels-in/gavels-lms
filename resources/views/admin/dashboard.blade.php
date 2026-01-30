<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Dashboard</title>
</head>
<body>
    <h1>Admin Dashboard</h1>
    
    <p>Welcome, {{ auth()->user()->name }}</p>
    
    <h2>Menu</h2>
    <ul>
    <li><a href="{{ route('admin.students.index') }}">Students</a></li>
    <li><a href="{{ route('admin.courses.index') }}">Courses</a></li>
    <li><a href="{{ route('admin.fees.index') }}">Fees</a></li>
    <li><a href="{{ route('admin.fee-settings.index') }}">Fee Settings</a></li>
    <li><a href="#">Videos</a></li>
    <li><a href="#">Payments</a></li>
</ul>
    
    <form method="POST" action="{{ route('logout') }}">
        @csrf
        <button type="submit">Logout</button>
    </form>
</body>
</html>
