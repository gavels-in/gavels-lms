@props([
    'preview' => false,
    'submitUrl' => null,
])

<script>
    (function () {
        var form = document.getElementById('admissionModalForm');
        var submitBtn = document.getElementById('admissionSubmitBtn');
        var previewValidateBtn = document.getElementById('admissionPreviewValidateBtn');
        var sessionSelect = form ? form.querySelector('select[name="admission_session_id"]') : null;
        var lateFeeNote = document.getElementById('admissionLateFeeNote');
        var note = document.getElementById('admissionSubmitNote');
        var toast = document.getElementById('admissionToast');
        var disabilityRadios = document.querySelectorAll('input[name="disability"]');
        var disabilityTypeWrap = document.getElementById('disabilityTypeWrap');
        var passportPhotoInput = document.querySelector('input[name="passport_photo"]');
        var passportPhotoPreviewWrap = document.getElementById('passportPhotoPreviewWrap');
        var passportPhotoPreview = document.getElementById('passportPhotoPreview');
        if (!form || !submitBtn) return;

        var isPreview = {{ $preview ? 'true' : 'false' }};
        var submitUrl = @json($submitUrl);
        var passportPreviewObjectUrl = null;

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

        function syncAdmissionLateFeeNote() {
            if (!sessionSelect || !lateFeeNote || !submitBtn) return;
            var selected = sessionSelect.options[sessionSelect.selectedIndex];
            var lastDateText = selected ? (selected.getAttribute('data-admission-last-date') || '') : '';
            var configuredLateFee = selected ? Number(selected.getAttribute('data-admission-late-fee') || 0) : 0;
            var admissionLastDate = parseYmd(lastDateText);
            var isLate = !!admissionLastDate && startOfToday().getTime() > admissionLastDate.getTime() && configuredLateFee > 0;

            if (isLate) {
                var lateFeeLabel = configuredLateFee.toFixed(2).replace(/\.00$/, '');
                lateFeeNote.textContent = 'Late admission fee on submit: Rs ' + lateFeeLabel;
                if (isPreview) {
                    submitBtn.textContent = 'Submit Disabled (Preview Mode)';
                } else {
                    submitBtn.textContent = 'Submit Admission Form (Rs ' + lateFeeLabel + ' Late Fee)';
                }
                return;
            }

            lateFeeNote.textContent = 'No admission late fee for selected session.';
            submitBtn.textContent = isPreview ? 'Submit Disabled (Preview Mode)' : 'Submit Admission Form';
        }

        if (sessionSelect) {
            sessionSelect.addEventListener('change', syncAdmissionLateFeeNote);
            syncAdmissionLateFeeNote();
        }

        function clearErrors() {
            var nodes = form.querySelectorAll('.field-error');
            nodes.forEach(function (n) {
                n.style.display = 'none';
                n.textContent = '';
            });
        }

        function showErrors(errors) {
            if (!errors) return;
            Object.keys(errors).forEach(function (key) {
                var el = form.querySelector('.field-error[data-error-for="' + key + '"]');
                if (!el) return;
                el.textContent = (errors[key] && errors[key][0]) ? errors[key][0] : 'Invalid value';
                el.style.display = 'block';
            });
        }

        function syncDisabilityType() {
            var val = null;
            disabilityRadios.forEach(function (r) {
                if (r.checked) val = r.value;
            });
            if (!disabilityTypeWrap) return;
            disabilityTypeWrap.style.display = (val === 'Yes') ? 'block' : 'none';
        }

        disabilityRadios.forEach(function (r) {
            r.addEventListener('change', syncDisabilityType);
        });
        syncDisabilityType();

        if (passportPhotoInput && passportPhotoPreviewWrap && passportPhotoPreview) {
            passportPhotoInput.addEventListener('change', function () {
                try {
                    if (passportPreviewObjectUrl) {
                        URL.revokeObjectURL(passportPreviewObjectUrl);
                        passportPreviewObjectUrl = null;
                    }

                    var file = passportPhotoInput.files && passportPhotoInput.files[0] ? passportPhotoInput.files[0] : null;
                    if (!file) {
                        passportPhotoPreviewWrap.style.display = 'none';
                        passportPhotoPreview.removeAttribute('src');
                        return;
                    }

                    var mime = (file.type || '').toLowerCase();
                    var fileName = (file.name || '').toLowerCase();
                    var isJpgByExt = /\.(jpg|jpeg)$/.test(fileName);
                    var isAllowedJpg = (
                        mime === 'image/jpeg'
                        || mime === 'image/jpg'
                        || mime === 'image/pjpeg'
                        || (!mime && isJpgByExt)
                    );

                    if (!isAllowedJpg) {
                        passportPhotoPreviewWrap.style.display = 'none';
                        passportPhotoPreview.removeAttribute('src');
                        return;
                    }

                    passportPreviewObjectUrl = URL.createObjectURL(file);
                    passportPhotoPreview.src = passportPreviewObjectUrl;
                    passportPhotoPreviewWrap.style.display = 'block';
                } catch (e) {
                    passportPhotoPreviewWrap.style.display = 'none';
                    passportPhotoPreview.removeAttribute('src');
                }
            });
        }

        if (previewValidateBtn) {
            previewValidateBtn.addEventListener('click', function () {
                clearErrors();
                if (note) note.textContent = '';
                if (form.checkValidity()) {
                    if (toast) {
                        toast.textContent = 'Preview validation passed. No data was saved.';
                        toast.style.display = 'block';
                    }
                    return;
                }

                form.reportValidity();
                if (note) note.textContent = 'Please fix highlighted fields. Preview mode does not submit.';
            });
        }

        form.addEventListener('submit', async function (e) {
            e.preventDefault();
            clearErrors();
            if (toast) toast.style.display = 'none';

            if (isPreview) {
                if (note) note.textContent = 'Preview mode: submission is disabled by design.';
                form.reportValidity();
                return;
            }

            if (!submitUrl) {
                if (note) note.textContent = 'Submission URL missing.';
                return;
            }

            submitBtn.disabled = true;
            var originalText = submitBtn.textContent;
            submitBtn.textContent = 'Submitting...';
            if (note) note.textContent = '';

            try {
                var fd = new FormData(form);
                var res = await fetch(submitUrl, {
                    method: 'POST',
                    headers: {
                        'X-Requested-With': 'XMLHttpRequest',
                        'Accept': 'application/json',
                    },
                    credentials: 'same-origin',
                    body: fd,
                });

                if (res.status === 422) {
                    var data422 = await res.json();
                    showErrors(data422.errors || {});
                    if (note) note.textContent = 'Please fix the highlighted errors.';
                    return;
                }

                if (!res.ok) {
                    if (note) note.textContent = 'Something went wrong. Please try again.';
                    return;
                }

                var data = await res.json();
                if (data && data.ok) {
                    if (toast) {
                        toast.textContent = data.message || 'Admission form submitted successfully.';
                        toast.style.display = 'block';
                    }
                    setTimeout(function () {
                        window.location.reload();
                    }, 900);
                } else {
                    if (note) note.textContent = 'Something went wrong. Please try again.';
                }
            } catch (err) {
                if (note) note.textContent = 'Network error. Please try again.';
            } finally {
                submitBtn.disabled = false;
                submitBtn.textContent = originalText;
            }
        });
    })();
</script>
