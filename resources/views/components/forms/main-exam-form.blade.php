@props([
    'preview' => false,
    'examForm' => null,
    'examSubmission' => null,
    'action' => null,
    'studentName' => '',
    'showPreviewBanner' => true,
])

@php
    $isPreview = (bool) $preview;
    $resolvedAction = $action ?: ($isPreview || !$examForm ? '#' : route('student.main-exam.submit', $examForm));
    $selectedMode = old('exam_mode', $examSubmission->exam_mode ?? '');
    $isResubmission = $examSubmission && (string)$examSubmission->status === 'rejected';
@endphp

@if($isPreview && $showPreviewBanner)
    <div class="fee-alert-banner" style="margin-bottom:12px; background:#fef3c7; border:1px solid #fcd34d; color:#92400e;">
        PREVIEW MODE: Validation UI only. No DB save, no payment, no status update.
    </div>
@endif

<form method="POST" action="{{ $resolvedAction }}" enctype="multipart/form-data" class="exam-form" data-preview-mode="{{ $isPreview ? '1' : '0' }}">
    @csrf

    <div class="exam-grid">
        <div class="exam-panel">
            <div class="exam-panel-title">Exam Mode & Fee</div>

            @php
                $openFee = (int) ($examForm->open_mode_fee ?? 0);
                $centerFee = (int) ($examForm->center_mode_fee ?? 0);
            @endphp

            <div class="exam-mode-grid">
                <label class="exam-mode-card" data-mode-card="open">
                    <input type="radio" name="exam_mode" value="open" required @checked($selectedMode === 'open') />
                    <span class="exam-mode-radio-circle"></span>
                    <div class="exam-mode-content">
                        <div class="exam-mode-row">
                            <div class="exam-mode-heading">Open Mode</div>
                            <div class="exam-mode-price">₹{{ number_format($openFee) }}</div>
                        </div>
                        <div class="exam-mode-note">Payable fee for open mode.</div>
                    </div>
                </label>

                <label class="exam-mode-card" data-mode-card="center">
                    <input type="radio" name="exam_mode" value="center" required @checked($selectedMode === 'center') />
                    <span class="exam-mode-radio-circle"></span>
                    <div class="exam-mode-content">
                        <div class="exam-mode-row">
                            <div class="exam-mode-heading">Center Mode</div>
                            <div class="exam-mode-price">₹{{ number_format($centerFee) }}</div>
                        </div>
                        <div class="exam-mode-note">Payable fee for center mode.</div>
                    </div>
                </label>
            </div>

            @error('exam_mode')<div class="exam-validation">{{ $message }}</div>@enderror
        </div>

        <div class="exam-panel">
            <div class="exam-panel-title">Student Details</div>

            <div class="exam-fields">
                <div>
                    <label class="exam-label">Aadhaar</label>
                    <input class="form-control exam-input" type="text" name="aadhaar" value="{{ old('aadhaar', $examSubmission->aadhaar ?? '') }}" required>
                    @error('aadhaar')<div class="exam-validation">{{ $message }}</div>@enderror
                </div>

                <div>
                    <label class="exam-label">Student name</label>
                    <input class="form-control exam-input" type="text" name="student_name" value="{{ old('student_name', $studentName) }}" required>
                    @error('student_name')<div class="exam-validation">{{ $message }}</div>@enderror
                </div>
            </div>
        </div>

        <div class="exam-panel">
            <div class="exam-panel-title">Uploads</div>

            <div class="exam-fields">
                <div>
                    <label class="exam-label">Signature (jpg/png)</label>
                    <input class="form-control exam-input" type="file" name="signature" accept="image/jpeg,image/png" @if(!$isResubmission) required @endif>
                    <div id="examSignaturePreviewWrap" class="exam-signature-preview-wrap" @if($examSubmission && $examSubmission->signature_path) style="display:block;" @endif>
                        <div class="exam-signature-preview-box">
                            <img id="examSignaturePreview" class="exam-signature-preview" alt="Signature Preview" @if($examSubmission && $examSubmission->signature_path) src="{{ route('student.main-exam.signature', $examSubmission) }}" @endif />
                        </div>
                    </div>
                    <div class="exam-signature-note">Uploaded signature preview</div>
                    @error('signature')<div class="exam-validation">{{ $message }}</div>@enderror
                </div>
            </div>
        </div>
    </div>

    <div class="exam-submit-wrap">
        <button class="btn exam-submit-btn" type="submit" @disabled($isPreview)>
            {{ $isResubmission ? 'Update & Submit Form' : 'Pay Exam Fee' }}
        </button>
    </div>
</form>

<script>
    (function () {
        function refresh() {
            var cards = document.querySelectorAll('[data-mode-card]');
            cards.forEach(function (c) {
                c.classList.remove('is-active');
            });

            var checked = document.querySelector('input[name="exam_mode"]:checked');
            if (!checked) {
                return;
            }

            var mode = checked.value;
            var card = document.querySelector('[data-mode-card="' + mode + '"]');
            if (card) {
                card.classList.add('is-active');
            }
        }

        document.addEventListener('change', function (e) {
            if (e && e.target && e.target.name === 'exam_mode') {
                refresh();
            }
        });

        var signatureInput = document.querySelector('input[name="signature"]');
        var signaturePreviewWrap = document.getElementById('examSignaturePreviewWrap');
        var signaturePreview = document.getElementById('examSignaturePreview');
        var signaturePreviewObjectUrl = null;

        if (signatureInput && signaturePreviewWrap && signaturePreview) {
            signatureInput.addEventListener('change', function () {
                try {
                    if (signaturePreviewObjectUrl) {
                        URL.revokeObjectURL(signaturePreviewObjectUrl);
                        signaturePreviewObjectUrl = null;
                    }

                    var file = signatureInput.files && signatureInput.files[0] ? signatureInput.files[0] : null;
                    if (!file) {
                        signaturePreviewWrap.style.display = 'none';
                        signaturePreview.removeAttribute('src');
                        return;
                    }

                    var mime = (file.type || '').toLowerCase();
                    var fileName = (file.name || '').toLowerCase();
                    var isJpgByExt = /\.(jpg|jpeg)$/.test(fileName);
                    var isPngByExt = /\.png$/.test(fileName);
                    var isAllowedImage = (
                        mime === 'image/jpeg'
                        || mime === 'image/jpg'
                        || mime === 'image/pjpeg'
                        || mime === 'image/png'
                        || (!mime && (isJpgByExt || isPngByExt))
                    );

                    if (!isAllowedImage) {
                        signaturePreviewWrap.style.display = 'none';
                        signaturePreview.removeAttribute('src');
                        return;
                    }

                    signaturePreviewObjectUrl = URL.createObjectURL(file);
                    signaturePreview.src = signaturePreviewObjectUrl;
                    signaturePreviewWrap.style.display = 'block';
                } catch (e) {
                    signaturePreviewWrap.style.display = 'none';
                    signaturePreview.removeAttribute('src');
                }
            });
        }
        refresh();
    })();
</script>
