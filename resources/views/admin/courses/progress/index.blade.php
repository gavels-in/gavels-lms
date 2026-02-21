<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Course Progress</title>
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body { font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, Oxygen, Ubuntu, Cantarell, sans-serif; background: #f5f5f5; }
        .header { background: white; padding: 20px; box-shadow: 0 2px 4px rgba(0,0,0,0.1); margin-bottom: 30px; }
        .header-content { max-width: 1200px; margin: 0 auto; display: flex; justify-content: space-between; align-items: center; gap: 16px; flex-wrap: wrap; }
        h1 { color: #333; font-size: 22px; }
        .container { max-width: 1200px; margin: 0 auto; padding: 0 20px; }
        .card { background: white; padding: 24px; border-radius: 8px; box-shadow: 0 2px 4px rgba(0,0,0,0.1); }
        .row { display: flex; gap: 12px; align-items: center; flex-wrap: wrap; }
        .btn { padding: 10px 16px; background: #4a90e2; color: white; border: none; border-radius: 4px; cursor: pointer; text-decoration: none; display: inline-block; font-size: 14px; }
        .btn:hover { background: #357abd; }
        .btn-secondary { background: #6c757d; }
        .btn-secondary:hover { background: #5a6268; }
        .link-btn { padding: 8px 12px; font-size: 13px; }
    </style>
</head>
<body>
<div class="header">
    <div class="header-content">
        <div>
            <h1>Progress - {{ $activeCourseTitle ?? $course->title }}</h1>
            <div style="margin-top:6px; color:#666; font-size:13px;">Student wise course completion</div>
        </div>
        <div class="row">
            @include('admin.partials.back-button', ['back' => route('admin.dashboard')])
        </div>
    </div>
</div>

<div class="container">

        <div class="card" style="margin-top: 16px; padding: 16px;">
            <form method="GET" action="{{ route('admin.courses.progress.index', $course) }}" class="row" style="gap:12px; align-items:center; flex-wrap:wrap;" id="progress-filter-form">
                <div style="min-width: 260px;">
                    <select name="course_id" style="padding:10px; border:1px solid #ddd; border-radius:4px; width:100%;" id="course_id">
                        <option value="">All Courses</option>
                        @foreach(($courses ?? collect()) as $c)
                            <option value="{{ $c->id }}" {{ (string) ($courseId ?? '') === (string) $c->id ? 'selected' : '' }}>
                                {{ $c->title }}
                            </option>
                        @endforeach
                    </select>
                </div>
                <div style="min-width: 260px; flex: 1;">
                    <input type="text" name="q" value="{{ $q ?? '' }}" placeholder="Search name/email" style="padding:10px; border:1px solid #ddd; border-radius:4px; width:100%;" id="q">
                </div>
                <a class="btn btn-secondary" href="{{ route('admin.courses.progress.index', $course) }}">Reset</a>
            </form>
        </div>

        <div style="margin-top:16px; display:grid; grid-template-columns: repeat(auto-fit, minmax(280px, 1fr)); gap: 14px;">
            @forelse($rows as $r)
                <div class="card" style="padding:16px;">
                    <div style="display:flex; align-items:flex-start; justify-content:space-between; gap:10px;">
                        <div>
                            <div style="font-weight:800; color:#111;">{{ $r->user?->name ?? ($r->enrollment->user?->name ?? '—') }}</div>
                            <div style="font-size:13px; color:#666; margin-top:4px;">{{ $r->user?->email ?? ($r->enrollment->user?->email ?? '—') }}</div>
                        </div>
                        <div style="font-weight:800; color:#111;">{{ $r->percent }}%</div>
                    </div>

                    <div style="margin-top:12px; height:10px; background:#e5e7eb; border-radius:999px; overflow:hidden;">
                        <div style="height:100%; width: {{ $r->percent }}%; background:#16a34a;"></div>
                    </div>

                    <div style="margin-top:10px; font-size:13px; color:#444;">
                        Completed: <strong>{{ $r->completed }}</strong> / <strong>{{ $r->total }}</strong>
                    </div>
                </div>
            @empty
                <div class="card" style="padding:16px;">No students found.</div>
            @endforelse
        </div>
    </div>
</div>

<script>
    (function () {
        const form = document.getElementById('progress-filter-form');
        if (!form) return;

        const courseSelect = document.getElementById('course_id');
        const qInput = document.getElementById('q');

        const submit = () => {
            if (form.requestSubmit) {
                form.requestSubmit();
                return;
            }
            form.submit();
        };

        if (courseSelect) {
            courseSelect.addEventListener('change', submit);
        }

        if (qInput) {
            let t = null;
            qInput.addEventListener('input', function () {
                if (t) clearTimeout(t);
                t = setTimeout(submit, 350);
            });
        }
    })();
</script>
</body>
</html>
