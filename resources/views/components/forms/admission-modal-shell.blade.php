@props([
    'overlayId' => 'admissionOverlay',
    'ariaLabel' => 'Admission Form',
    'title' => 'Admission Required',
    'subtitle' => 'Complete your admission form to continue',
    'showCloseButton' => false,
    'closeButtonId' => 'dismissAdmissionPopup',
    'showToast' => true,
    'toastMessage' => 'Admission form submitted successfully.',
])

<div id="{{ $overlayId }}" class="intro-overlay" style="display:flex;" aria-hidden="false">
    <div class="intro-modal" role="dialog" aria-modal="true" aria-label="{{ $ariaLabel }}">
        <div class="intro-modal-head">
            <div>
                <div class="intro-modal-title">{{ $title }}</div>
                <div class="intro-modal-sub">{{ $subtitle }}</div>
            </div>
            @if($showCloseButton)
                <button
                    type="button"
                    id="{{ $closeButtonId }}"
                    class="btn btn-outline"
                    style="margin-left:auto; border-color:rgba(226,232,240,0.35); color:#e2e8f0;"
                >
                    Close
                </button>
            @endif
        </div>

        <div class="intro-modal-body" style="background:#0b1220; padding:16px; max-height:72vh; overflow:auto;">
            @if($showToast)
                <div id="admissionToast" style="display:none; margin-bottom:12px; padding:10px 12px; border-radius:10px; background:rgba(22,163,74,0.15); border:1px solid rgba(22,163,74,0.35); color:#bbf7d0;">
                    {{ $toastMessage }}
                </div>
            @endif

            {{ $slot }}
        </div>
    </div>
</div>

@if($showCloseButton)
    <script>
        (function () {
            var btn = document.getElementById(@json($closeButtonId));
            var overlay = document.getElementById(@json($overlayId));
            if (!btn || !overlay) return;
            btn.addEventListener('click', function () {
                overlay.style.display = 'none';
                overlay.setAttribute('aria-hidden', 'true');
            });
        })();
    </script>
@endif
