<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>{{ $lesson->title }} - Locked</title>
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body { font-family: sans-serif; background: #f5f5f5; }
        .header { background: white; padding: 20px; margin-bottom: 20px; }
        .container { max-width: 800px; margin: 0 auto; padding: 20px; }
        .card { background: white; padding: 40px; border-radius: 4px; text-align: center; }
        .btn { padding: 10px 20px; background: #4a90e2; color: white; text-decoration: none; border-radius: 4px; display: inline-block; }
    </style>
</head>
<body>
    <div class="header">
        <h1>{{ $lesson->title }}</h1>
    </div>

    <div class="container">
        <div class="card">
            <h2>Enroll to access</h2>
            <p>This lesson requires enrollment in the course.</p>
            <a href="{{ route('student.courses.show', $lesson->course) }}" class="btn">Go to Course</a>
        </div>
    </div>
</body>
</html>
