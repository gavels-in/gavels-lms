@extends('student.layouts.app')

@section('title', 'Intro Video')

@section('styles')
        .intro-wrap { position: fixed; inset: 0; background: #000; z-index: 99999; display: grid; place-items: center; padding: 0; }
        .intro-inner { width: 100%; height: 100%; }
        .intro-video { width: 100%; height: 100%; object-fit: contain; background: #000; }
        .intro-overlay { position: fixed; top: 0; left: 0; right: 0; padding: 12px 16px; z-index: 100000; color: #fff; font-weight: 600; background: linear-gradient(180deg, rgba(0,0,0,0.65), rgba(0,0,0,0)); pointer-events: none; }
@endsection

@section('content')
    <div class="intro-wrap">
        <div class="intro-overlay">
            @if(!empty($panchayatName))
                {{ $panchayatName }} Intro Video
            @else
                Intro Video
            @endif
        </div>

        <div class="intro-inner">
            <video
                class="intro-video"
                id="introVideo"
                autoplay
                muted
                playsinline
                preload="auto"
                controlslist="nodownload noplaybackrate"
                disablepictureinpicture
                controls
            >
                <source src="{{ $introUrl }}">
            </video>
        </div>
    </div>

    <script>
        (function () {
            var video = document.getElementById('introVideo');
            if (!video) return;

            function lock() {
                try {
                    video.controls = true;
                    video.muted = true;
                    video.setAttribute('muted', 'muted');
                    video.currentTime = 0;
                    var p = video.play();
                    if (p && typeof p.catch === 'function') {
                        p.catch(function () {});
                    }
                } catch (e) {}
            }

            // Prevent skipping
            video.addEventListener('seeking', function () {
                if (video.currentTime > 0 && video.currentTime < (video.duration || Infinity)) {
                    // Allow only small seeks backwards (buffer quirks)
                    if (video.currentTime > (video.__lastTime || 0) + 1) {
                        video.currentTime = video.__lastTime || 0;
                    }
                }
            });

            video.addEventListener('timeupdate', function () {
                video.__lastTime = video.currentTime;
            });

            // Block leaving page
            var beforeUnloadHandler = function (e) {
                e.preventDefault();
                e.returnValue = '';
            };
            window.addEventListener('beforeunload', beforeUnloadHandler);

            video.addEventListener('ended', function () {
                window.removeEventListener('beforeunload', beforeUnloadHandler);
                fetch("{{ route('student.intro-video.complete') }}", {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'X-CSRF-TOKEN': "{{ csrf_token() }}",
                        'X-Requested-With': 'XMLHttpRequest'
                    },
                    credentials: 'same-origin',
                    body: JSON.stringify({ done: true })
                }).finally(function () {
                    window.location.href = "{{ route('student.dashboard') }}";
                });
            });

            video.addEventListener('loadedmetadata', lock, { once: true });
            video.addEventListener('canplay', lock, { once: true });

            lock();
        })();
    </script>
@endsection
