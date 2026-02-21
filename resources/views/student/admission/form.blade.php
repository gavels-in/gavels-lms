@extends('student.layouts.app')

@section('title', 'Admission Form')

@section('styles')
    @property --adm-border-angle {
        syntax: '<angle>';
        inherits: false;
        initial-value: 0deg;
    }

    .main {
        background: linear-gradient(180deg, #3E2723 0%, #5D4037 100%) !important;
    }

    .admission-form-page {
        --adm-gold: #E6C200;
        --adm-gold-muted: #d8bc5a;
        max-width: 1000px;
        margin: 0 auto;
        position: relative;
        background: #0b1220;
        border: 1px solid #111827;
        border-radius: var(--radius);
        color: var(--adm-gold);
        overflow: hidden;
        -webkit-font-smoothing: antialiased;
        -moz-osx-font-smoothing: grayscale;
    }

    .admission-form-page::before {
        content: '';
        position: absolute;
        inset: 0;
        border-radius: inherit;
        padding: 2px;
        background: conic-gradient(
            from var(--adm-border-angle),
            rgba(255, 215, 0, 0) 0deg 125deg,
            rgba(255, 215, 0, 0.26) 136deg,
            #FFD700 146deg 154deg,
            rgba(255, 215, 0, 0.24) 164deg,
            rgba(255, 215, 0, 0) 180deg 305deg,
            rgba(255, 215, 0, 0.26) 316deg,
            #FFD700 326deg 334deg,
            rgba(255, 215, 0, 0.24) 344deg,
            rgba(255, 215, 0, 0) 360deg
        );
        -webkit-mask: linear-gradient(#000 0 0) content-box, linear-gradient(#000 0 0);
        -webkit-mask-composite: xor;
        mask-composite: exclude;
        animation: admission-border-run 4.8s linear infinite;
        pointer-events: none;
    }

    .admission-form-page::after {
        content: '';
        position: absolute;
        inset: 0;
        border-radius: inherit;
        box-shadow: inset 0 0 0 1px rgba(255, 215, 0, 0.14), 0 0 14px rgba(255, 215, 0, 0.12);
        pointer-events: none;
    }

    @keyframes admission-border-run {
        from { --adm-border-angle: 0deg; }
        to { --adm-border-angle: 360deg; }
    }

    .admission-form-title {
        color: var(--adm-gold);
        margin-bottom: 24px;
        font-weight: 800;
        font-size: 1.75rem;
        letter-spacing: 0.5px;
    }

    .admission-form {
        margin-top: 14px;
    }

    .admission-panel {
        border: 1px solid rgba(255, 215, 0, 0.1);
        border-radius: 12px;
        padding: 20px;
        background: rgba(17, 24, 39, 0.7);
        margin-top: 16px;
        backdrop-filter: blur(4px);
    }

    .admission-panel-title {
        color: var(--adm-gold);
        font-weight: 800;
        margin-bottom: 18px;
        font-size: 1.1rem;
        text-transform: uppercase;
        letter-spacing: 1px;
    }

    .admission-grid {
        display: grid;
        grid-template-columns: 1fr;
        gap: 16px;
        max-width: 720px;
    }

    .admission-label {
        display: block;
        color: var(--adm-gold);
        font-weight: 700;
        margin-bottom: 6px;
        font-size: 0.95rem;
    }

    .admission-help {
        font-size: 0.825rem;
        color: var(--adm-gold-muted);
        margin-top: 8px;
        font-weight: 500;
        opacity: 0.9;
    }

    .admission-input {
        background: #0b1220;
        border: 1px solid #1f2937;
        color: var(--adm-gold);
        font-weight: 500;
        padding: 10px 14px;
        border-radius: 8px;
        transition: all 0.3s ease;
    }

    .admission-input:focus {
        border-color: #FFD700;
        box-shadow: 0 0 10px rgba(255, 215, 0, 0.15);
        background: rgba(255, 215, 0, 0.02);
    }

    .admission-validation {
        color: #fca5a5;
        font-size: 0.85rem;
        margin-top: 6px;
    }

    .admission-form-title,
    .admission-panel-title,
    .admission-label,
    .admission-help,
    .admission-input {
        text-shadow: 0 1px 2px rgba(0,0,0,0.4);
    }

    .admission-submit-wrap {
        margin-top: 24px;
    }

    .admission-submit-btn {
        background: linear-gradient(135deg, #FFD700 0%, #E6C200 100%);
        color: #3E2723;
        border: none;
        font-weight: 800;
        padding: 14px 28px;
        border-radius: 10px;
        font-size: 1.05rem;
        transition: all 0.3s cubic-bezier(0.175, 0.885, 0.32, 1.275);
        box-shadow: 0 4px 15px rgba(255, 215, 0, 0.2);
        text-transform: uppercase;
        letter-spacing: 1px;
    }

    .admission-submit-btn:hover:not(:disabled) {
        transform: translateY(-2px);
        box-shadow: 0 6px 20px rgba(255, 215, 0, 0.3);
        filter: brightness(1.1);
    }

    .admission-submit-btn:active:not(:disabled) {
        transform: translateY(1px);
    }

    .admission-submit-btn:disabled {
        background: #4b5563;
        color: #9ca3af;
        cursor: not-allowed;
        box-shadow: none;
    }

@endsection

@section('content')
    <div class="table-card admission-form-page">
        <h3 class="admission-form-title">Admission Form</h3>

        @if($errors->any())
            <div class="fee-alert-banner fee-alert-overdue" style="margin-top:12px;">
                Please fix the errors and submit again.
            </div>
        @endif

        <form method="POST" action="{{ route('student.admission.submit') }}" enctype="multipart/form-data" class="admission-form">
            @csrf

            <div class="admission-panel" style="margin-top:0;">
            <h4 class="admission-panel-title" style="margin-top: 0;">Personal details</h4>
            <div class="admission-grid">
                <div>
                    <label class="admission-label">Full name</label>
                    <input class="form-control admission-input" type="text" name="full_name" value="{{ old('full_name', $existing->personal_details['full_name'] ?? auth()->user()->name ?? '') }}" required>
                    @error('full_name')<div class="admission-validation">{{ $message }}</div>@enderror
                </div>

                <div>
                    <label class="admission-label">Mobile</label>
                    <input class="form-control admission-input" type="text" name="mobile" value="{{ old('mobile', $existing->personal_details['mobile'] ?? '') }}" required>
                    @error('mobile')<div class="admission-validation">{{ $message }}</div>@enderror
                </div>

                <div>
                    <label class="admission-label">Address</label>
                    <textarea class="form-control admission-input" name="address" rows="3" required>{{ old('address', $existing->personal_details['address'] ?? '') }}</textarea>
                    @error('address')<div class="admission-validation">{{ $message }}</div>@enderror
                </div>

                <div>
                    <label class="admission-label">Admission Session *</label>
                    <select class="form-control admission-input" id="admissionSessionSelect" name="admission_session_id" required>
                        <option value="">Select session</option>
                        @foreach(($admissionSessions ?? collect()) as $session)
                            @php
                                $baseYear = (int) ($session->start_date?->format('Y')
                                    ?? $session->end_date?->format('Y')
                                    ?? now()->format('Y'));
                                $nextYearShort = str_pad((string) (($baseYear + 1) % 100), 2, '0', STR_PAD_LEFT);
                            @endphp
                            <option
                                value="{{ (int) $session->id }}"
                                data-admission-last-date="{{ $session->end_date?->format('Y-m-d') }}"
                                data-admission-late-fee="{{ number_format(max(0, (float) ($session->late_admission_fee ?? 0)), 2, '.', '') }}"
                                @selected((int) old('admission_session_id', $defaultAdmissionSessionId ?? 0) === (int) $session->id)
                            >
                                {{ strtoupper((string) $session->session_name) }} {{ $baseYear }}/{{ $nextYearShort }}
                            </option>
                        @endforeach
                    </select>
                    <div class="admission-help">Only active sessions for your institute admin are available.</div>
                    @if(($admissionSessions ?? collect())->isEmpty())
                        <div class="admission-validation">No active admission session is configured. Please contact admin.</div>
                    @endif
                    @error('admission_session_id')<div class="admission-validation">{{ $message }}</div>@enderror
                </div>
            </div>
            </div>

            @php
                $fieldReqs = ($requirements ?? collect())->where('requirement_type', 'field');
                $docReqs = ($requirements ?? collect())->where('requirement_type', 'document');
            @endphp

            @if($fieldReqs->isNotEmpty())
                <div class="admission-panel">
                <h4 class="admission-panel-title" style="margin-top: 0;">Additional fields</h4>
                <div class="admission-grid">
                    @foreach($fieldReqs as $req)
                        @php $key = 'req_' . (int) $req->id; @endphp
                        <div>
                            <label class="admission-label">{{ $req->name }}@if($req->is_mandatory) * @endif</label>
                            <input class="form-control admission-input" type="text" name="{{ $key }}" value="{{ old($key, $existing->fields[$key] ?? '') }}" @if($req->is_mandatory) required @endif>
                            @error($key)<div class="admission-validation">{{ $message }}</div>@enderror
                        </div>
                    @endforeach
                </div>
                </div>
            @endif

            @if($docReqs->isNotEmpty())
                <div class="admission-panel">
                <h4 class="admission-panel-title" style="margin-top: 0;">Documents upload</h4>
                <div class="admission-grid">
                    @foreach($docReqs as $req)
                        @php $key = 'req_' . (int) $req->id; @endphp
                        <div>
                            <label class="admission-label">{{ $req->name }}@if($req->is_mandatory) * @endif</label>
                            <input class="form-control admission-input" type="file" name="{{ $key }}" @if($req->is_mandatory) required @endif>
                            <div class="admission-help">Allowed: pdf, jpg, png. Max 5MB.</div>
                            @error($key)<div class="admission-validation">{{ $message }}</div>@enderror
                        </div>
                    @endforeach
                </div>
                </div>
            @endif

            <div class="admission-submit-wrap">
                <div id="admissionLateFeePreview" class="admission-help" style="margin-bottom:8px;"></div>
                <button id="admissionSubmitBtn" class="btn admission-submit-btn" type="submit" @if(($admissionSessions ?? collect())->isEmpty()) disabled @endif>Submit Admission Form</button>
            </div>
        </form>
    </div>
@endsection

@section('scripts')
    <script>
        (function () {
            var sessionSelect = document.getElementById('admissionSessionSelect');
            var preview = document.getElementById('admissionLateFeePreview');
            var submitBtn = document.getElementById('admissionSubmitBtn');
            if (!sessionSelect || !preview || !submitBtn) return;

            function parseYmd(dateText) {
                if (!dateText) return null;
                var parts = dateText.split('-');
                if (parts.length !== 3) return null;
                var y = Number(parts[0]);
                var m = Number(parts[1]);
                var d = Number(parts[2]);
                if (!y || !m || !d) return null;
                return new Date(y, m - 1, d);
            }

            function startOfToday() {
                var now = new Date();
                return new Date(now.getFullYear(), now.getMonth(), now.getDate());
            }

            function syncAdmissionLateFeePreview() {
                var selected = sessionSelect.options[sessionSelect.selectedIndex];
                var lastDateText = selected ? (selected.getAttribute('data-admission-last-date') || '') : '';
                var configuredLateFee = selected ? Number(selected.getAttribute('data-admission-late-fee') || 0) : 0;
                var admissionLastDate = parseYmd(lastDateText);
                var isLate = !!admissionLastDate && startOfToday().getTime() > admissionLastDate.getTime() && configuredLateFee > 0;

                if (isLate) {
                    var lateFeeLabel = configuredLateFee.toFixed(2).replace(/\.00$/, '');
                    preview.textContent = 'Late admission fee to be charged on submit: Rs ' + lateFeeLabel;
                    submitBtn.textContent = 'Submit Admission Form (Rs ' + lateFeeLabel + ' Late Fee)';
                    return;
                }

                preview.textContent = 'No admission late fee for selected session.';
                submitBtn.textContent = 'Submit Admission Form';
            }

            sessionSelect.addEventListener('change', syncAdmissionLateFeePreview);
            syncAdmissionLateFeePreview();
        })();
    </script>
@endsection
