@props([
    'preview' => false,
    'formId' => 'admissionModalForm',
    'submitButtonId' => 'admissionSubmitBtn',
    'helperButtonId' => 'admissionPreviewValidateBtn',
    'includeScripts' => null,
    'admissionSessions' => collect(),
    'defaultAdmissionSessionId' => null,
    'admissionPrefillProgrammeName' => '',
    'admissionPrefillCandidateName' => '',
    'showSecondaryLink' => false,
    'secondaryLinkUrl' => null,
    'secondaryLinkLabel' => 'View Courses',
])

@php
    $isPreview = (bool) $preview;
    $sessions = $admissionSessions instanceof \Illuminate\Support\Collection ? $admissionSessions : collect($admissionSessions);
    $resolvedDefaultAdmissionSessionId = $defaultAdmissionSessionId;
    $resolvedProgrammeName = (string) $admissionPrefillProgrammeName;
    $resolvedCandidateName = (string) $admissionPrefillCandidateName;

    if ($isPreview) {
        $admin = auth()->user();
        $adminId = (int) ($admin->id ?? 0);

        if ($sessions->isEmpty() && $adminId > 0) {
            $sessions = \App\Models\AdmissionSession::query()
                ->where('admin_id', $adminId)
                ->where('is_active', true)
                ->orderByDesc('start_date')
                ->orderByDesc('id')
                ->get(['id', 'session_name', 'start_date', 'end_date', 'late_admission_fee']);
        }

        if (empty($resolvedDefaultAdmissionSessionId) && $sessions->isNotEmpty()) {
            $resolvedDefaultAdmissionSessionId = (int) ($sessions->first()->id ?? 0);
        }

        if ($resolvedProgrammeName === '' && $adminId > 0) {
            $resolvedProgrammeName = (string) (\App\Models\Course::query()
                ->where('created_by', $adminId)
                ->orderByDesc('id')
                ->value('title') ?? 'Sample Programme');
        }

        if ($resolvedCandidateName === '') {
            $resolvedCandidateName = 'Preview Student';
        }
    }

    $shouldIncludeScripts = is_null($includeScripts) ? $isPreview : (bool) $includeScripts;
@endphp

@if($isPreview)
    @once
        <style>
            @include('components.forms.admission-modal-styles')
        </style>
    @endonce

    <div style="margin-bottom:12px; padding:10px 12px; border-radius:10px; background:rgba(251,191,36,0.15); border:1px solid rgba(251,191,36,0.35); color:#fde68a; font-weight:600;">
        PREVIEW MODE: This form will not save, no payment will trigger, and no status will update.
    </div>
@endif

<form id="{{ $formId }}" novalidate enctype="multipart/form-data" data-preview-mode="{{ $isPreview ? '1' : '0' }}">
    @csrf

    <div style="display:grid; grid-template-columns:1fr; gap:14px;">
        <div style="padding:12px; border:1px solid rgba(226,232,240,0.12); border-radius:12px;">
            <div style="font-weight:700; color:#e2e8f0; margin-bottom:10px;">Section 1: Course Information</div>

            <label style="display:block; color:#cbd5e1; font-size:0.9rem;">Programme Name<span style="color:#fca5a5;">*</span></label>
            <input name="programme_name" type="text" maxlength="50" required readonly value="{{ $resolvedProgrammeName }}" class="form-control" style="width:100%; opacity:0.95;" />
            <div class="field-error" data-error-for="programme_name" style="color:#fca5a5; font-size:0.85rem; margin-top:6px; display:none;"></div>

            <div style="margin-top:12px;">
                <label style="display:block; color:#cbd5e1; font-size:0.9rem;">Admission Session<span style="color:#fca5a5;">*</span></label>
                <select name="admission_session_id" required class="form-control" style="width:100%;">
                    <option value="">Select session</option>
                    @foreach($sessions as $session)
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
                            @selected((int) old('admission_session_id', $resolvedDefaultAdmissionSessionId ?? 0) === (int) $session->id)
                        >
                            {{ strtoupper((string) $session->session_name) }} {{ $baseYear }}/{{ $nextYearShort }}
                        </option>
                    @endforeach
                </select>
                @if($sessions->isEmpty())
                    <div style="color:#fca5a5; font-size:0.8rem; margin-top:6px;">No active admission session is configured. Please contact admin.</div>
                @endif
                <div class="field-error" data-error-for="admission_session_id" style="color:#fca5a5; font-size:0.85rem; margin-top:6px; display:none;"></div>
            </div>
        </div>

        <div style="padding:12px; border:1px solid rgba(226,232,240,0.12); border-radius:12px;">
            <div style="font-weight:700; color:#e2e8f0; margin-bottom:10px;">Section 2: Personal Details</div>

            <div style="display:grid; grid-template-columns:1fr; gap:12px;">
                <div>
                    <label style="display:block; color:#cbd5e1; font-size:0.9rem;">Name of Candidate<span style="color:#fca5a5;">*</span></label>
                    <input name="candidate_name" type="text" maxlength="50" required readonly value="{{ $resolvedCandidateName }}" class="form-control" style="width:100%; opacity:0.95;" />
                    <div class="field-error" data-error-for="candidate_name" style="color:#fca5a5; font-size:0.85rem; margin-top:6px; display:none;"></div>
                </div>

                <div>
                    <label style="display:block; color:#cbd5e1; font-size:0.9rem;">Father’s / Husband’s Name<span style="color:#fca5a5;">*</span></label>
                    <input name="father_or_husband_name" type="text" maxlength="50" required class="form-control" style="width:100%;" />
                    <div class="field-error" data-error-for="father_or_husband_name" style="color:#fca5a5; font-size:0.85rem; margin-top:6px; display:none;"></div>
                </div>

                <div>
                    <label style="display:block; color:#cbd5e1; font-size:0.9rem;">Mother’s Name<span style="color:#fca5a5;">*</span></label>
                    <input name="mother_name" type="text" maxlength="50" required class="form-control" style="width:100%;" />
                    <div class="field-error" data-error-for="mother_name" style="color:#fca5a5; font-size:0.85rem; margin-top:6px; display:none;"></div>
                </div>

                <div>
                    <label style="display:block; color:#cbd5e1; font-size:0.9rem;">Date of Birth<span style="color:#fca5a5;">*</span></label>
                    <input name="date_of_birth" type="date" required class="form-control" style="width:100%;" />
                    <div class="field-error" data-error-for="date_of_birth" style="color:#fca5a5; font-size:0.85rem; margin-top:6px; display:none;"></div>
                </div>

                <div>
                    <div style="color:#cbd5e1; font-size:0.9rem;">Gender<span style="color:#fca5a5;">*</span></div>
                    <div style="display:flex; gap:14px; flex-wrap:wrap; margin-top:8px;">
                        <label style="color:#e2e8f0;"><input type="radio" name="gender" value="Male" required /> Male</label>
                        <label style="color:#e2e8f0;"><input type="radio" name="gender" value="Female" required /> Female</label>
                    </div>
                    <div class="field-error" data-error-for="gender" style="color:#fca5a5; font-size:0.85rem; margin-top:6px; display:none;"></div>
                </div>

                <div>
                    <div style="color:#cbd5e1; font-size:0.9rem;">Category<span style="color:#fca5a5;">*</span></div>
                    <div style="display:flex; gap:14px; flex-wrap:wrap; margin-top:8px;">
                        <label style="color:#e2e8f0;"><input type="radio" name="category" value="General" required /> General</label>
                        <label style="color:#e2e8f0;"><input type="radio" name="category" value="SC" required /> SC</label>
                        <label style="color:#e2e8f0;"><input type="radio" name="category" value="ST" required /> ST</label>
                        <label style="color:#e2e8f0;"><input type="radio" name="category" value="OBC" required /> OBC</label>
                    </div>
                    <div class="field-error" data-error-for="category" style="color:#fca5a5; font-size:0.85rem; margin-top:6px; display:none;"></div>
                </div>

                <div>
                    <div style="color:#cbd5e1; font-size:0.9rem;">Marital Status</div>
                    <div style="display:flex; gap:14px; flex-wrap:wrap; margin-top:8px;">
                        <label style="color:#e2e8f0;"><input type="radio" name="marital_status" value="Married" /> Married</label>
                        <label style="color:#e2e8f0;"><input type="radio" name="marital_status" value="Unmarried" /> Unmarried</label>
                    </div>
                    <div class="field-error" data-error-for="marital_status" style="color:#fca5a5; font-size:0.85rem; margin-top:6px; display:none;"></div>
                </div>

                <div>
                    <div style="color:#cbd5e1; font-size:0.9rem;">Nationality<span style="color:#fca5a5;">*</span></div>
                    <div style="display:flex; gap:14px; flex-wrap:wrap; margin-top:8px;">
                        <label style="color:#e2e8f0;"><input type="radio" name="nationality" value="Indian" required /> Indian</label>
                        <label style="color:#e2e8f0;"><input type="radio" name="nationality" value="Other" required /> Other</label>
                    </div>
                    <div class="field-error" data-error-for="nationality" style="color:#fca5a5; font-size:0.85rem; margin-top:6px; display:none;"></div>
                </div>

                <div>
                    <label style="display:block; color:#cbd5e1; font-size:0.9rem;">State<span style="color:#fca5a5;">*</span></label>
                    <input name="personal_state" type="text" maxlength="50" required class="form-control" style="width:100%;" />
                    <div class="field-error" data-error-for="personal_state" style="color:#fca5a5; font-size:0.85rem; margin-top:6px; display:none;"></div>
                </div>
            </div>
        </div>

        <div style="padding:12px; border:1px solid rgba(226,232,240,0.12); border-radius:12px;">
            <div style="font-weight:700; color:#e2e8f0; margin-bottom:10px;">Uploads</div>

            <div style="display:grid; grid-template-columns:1fr; gap:12px;">
                <div>
                    <label style="display:block; color:#cbd5e1; font-size:0.9rem;">Passport Photo (JPG)<span style="color:#fca5a5;">*</span></label>
                    <input name="passport_photo" type="file" accept="image/jpeg" required class="form-control" style="width:100%;" />
                    <div id="passportPhotoPreviewWrap" style="margin-top:10px; display:none;">
                        <div style="width:160px; height:200px; border:1px solid rgba(226,232,240,0.18); border-radius:12px; background:rgba(15,23,42,0.35); overflow:hidden; display:flex; align-items:center; justify-content:center;">
                            <img id="passportPhotoPreview" alt="Passport Photo Preview" style="width:100%; height:100%; object-fit:contain; display:block;" />
                        </div>
                    </div>
                    <div style="color:#94a3b8; font-size:0.8rem; margin-top:6px;">Max 50KB</div>
                    <div class="field-error" data-error-for="passport_photo" style="color:#fca5a5; font-size:0.85rem; margin-top:6px; display:none;"></div>
                </div>

                <div>
                    <label style="display:block; color:#cbd5e1; font-size:0.9rem;">10th Marksheet (PDF)</label>
                    <input name="doc_10th_marksheet" type="file" accept="application/pdf" class="form-control" style="width:100%;" />
                    <div style="color:#94a3b8; font-size:0.8rem; margin-top:6px;">Optional, Max 1000KB</div>
                    <div class="field-error" data-error-for="doc_10th_marksheet" style="color:#fca5a5; font-size:0.85rem; margin-top:6px; display:none;"></div>
                </div>

                <div>
                    <label style="display:block; color:#cbd5e1; font-size:0.9rem;">12th Marksheet (PDF)</label>
                    <input name="doc_12th_marksheet" type="file" accept="application/pdf" class="form-control" style="width:100%;" />
                    <div style="color:#94a3b8; font-size:0.8rem; margin-top:6px;">Optional, Max 1000KB</div>
                    <div class="field-error" data-error-for="doc_12th_marksheet" style="color:#fca5a5; font-size:0.85rem; margin-top:6px; display:none;"></div>
                </div>

                <div>
                    <label style="display:block; color:#cbd5e1; font-size:0.9rem;">Graduation Final Year Marksheet (PDF)</label>
                    <input name="doc_graduation_final_year" type="file" accept="application/pdf" class="form-control" style="width:100%;" />
                    <div style="color:#94a3b8; font-size:0.8rem; margin-top:6px;">Optional, Max 1000KB</div>
                    <div class="field-error" data-error-for="doc_graduation_final_year" style="color:#fca5a5; font-size:0.85rem; margin-top:6px; display:none;"></div>
                </div>

                <div>
                    <label style="display:block; color:#cbd5e1; font-size:0.9rem;">Aadhar Card (PDF)</label>
                    <input name="doc_aadhar_card" type="file" accept="application/pdf" class="form-control" style="width:100%;" />
                    <div style="color:#94a3b8; font-size:0.8rem; margin-top:6px;">Optional, Max 1000KB</div>
                    <div class="field-error" data-error-for="doc_aadhar_card" style="color:#fca5a5; font-size:0.85rem; margin-top:6px; display:none;"></div>
                </div>
            </div>
        </div>

        <div style="padding:12px; border:1px solid rgba(226,232,240,0.12); border-radius:12px;">
            <div style="font-weight:700; color:#e2e8f0; margin-bottom:10px;">Section 3: Education Details</div>

            <div style="display:grid; grid-template-columns:1fr; gap:12px;">
                <div>
                    <label style="display:block; color:#cbd5e1; font-size:0.9rem;">Qualification<span style="color:#fca5a5;">*</span></label>
                    <input name="qualification" type="text" maxlength="50" required class="form-control" style="width:100%;" />
                    <div class="field-error" data-error-for="qualification" style="color:#fca5a5; font-size:0.85rem; margin-top:6px; display:none;"></div>
                </div>

                <div>
                    <label style="display:block; color:#cbd5e1; font-size:0.9rem;">Main Subjects</label>
                    <input name="main_subjects" type="text" maxlength="50" class="form-control" style="width:100%;" />
                    <div class="field-error" data-error-for="main_subjects" style="color:#fca5a5; font-size:0.85rem; margin-top:6px; display:none;"></div>
                </div>

                <div>
                    <label style="display:block; color:#cbd5e1; font-size:0.9rem;">Year of Passing<span style="color:#fca5a5;">*</span></label>
                    <input name="year_of_passing" type="number" inputmode="numeric" required class="form-control" style="width:100%;" />
                    <div style="color:#94a3b8; font-size:0.8rem; margin-top:6px;">4 digits (e.g., 2024)</div>
                    <div class="field-error" data-error-for="year_of_passing" style="color:#fca5a5; font-size:0.85rem; margin-top:6px; display:none;"></div>
                </div>

                <div>
                    <label style="display:block; color:#cbd5e1; font-size:0.9rem;">Division</label>
                    <input name="division" type="text" maxlength="50" class="form-control" style="width:100%;" />
                    <div class="field-error" data-error-for="division" style="color:#fca5a5; font-size:0.85rem; margin-top:6px; display:none;"></div>
                </div>

                <div>
                    <label style="display:block; color:#cbd5e1; font-size:0.9rem;">Percentage of Marks<span style="color:#fca5a5;">*</span></label>
                    <input name="percentage_of_marks" type="number" step="0.01" inputmode="decimal" required class="form-control" style="width:100%;" />
                    <div style="color:#94a3b8; font-size:0.8rem; margin-top:6px;">0–100</div>
                    <div class="field-error" data-error-for="percentage_of_marks" style="color:#fca5a5; font-size:0.85rem; margin-top:6px; display:none;"></div>
                </div>
            </div>
        </div>

        <div style="padding:12px; border:1px solid rgba(226,232,240,0.12); border-radius:12px;">
            <div style="font-weight:700; color:#e2e8f0; margin-bottom:10px;">Section 4: Contact Details</div>

            <div style="display:grid; grid-template-columns:1fr; gap:12px;">
                <div>
                    <label style="display:block; color:#cbd5e1; font-size:0.9rem;">City<span style="color:#fca5a5;">*</span></label>
                    <input name="city" type="text" maxlength="50" required class="form-control" style="width:100%;" />
                    <div class="field-error" data-error-for="city" style="color:#fca5a5; font-size:0.85rem; margin-top:6px; display:none;"></div>
                </div>

                <div>
                    <label style="display:block; color:#cbd5e1; font-size:0.9rem;">District<span style="color:#fca5a5;">*</span></label>
                    <input name="district" type="text" maxlength="50" required class="form-control" style="width:100%;" />
                    <div class="field-error" data-error-for="district" style="color:#fca5a5; font-size:0.85rem; margin-top:6px; display:none;"></div>
                </div>

                <div>
                    <label style="display:block; color:#cbd5e1; font-size:0.9rem;">State<span style="color:#fca5a5;">*</span></label>
                    <input name="contact_state" type="text" maxlength="50" required class="form-control" style="width:100%;" />
                    <div class="field-error" data-error-for="contact_state" style="color:#fca5a5; font-size:0.85rem; margin-top:6px; display:none;"></div>
                </div>

                <div>
                    <label style="display:block; color:#cbd5e1; font-size:0.9rem;">Pin Code<span style="color:#fca5a5;">*</span></label>
                    <input name="pin_code" type="number" inputmode="numeric" required class="form-control" style="width:100%;" />
                    <div style="color:#94a3b8; font-size:0.8rem; margin-top:6px;">6 digits</div>
                    <div class="field-error" data-error-for="pin_code" style="color:#fca5a5; font-size:0.85rem; margin-top:6px; display:none;"></div>
                </div>

                <div>
                    <label style="display:block; color:#cbd5e1; font-size:0.9rem;">Mobile Number<span style="color:#fca5a5;">*</span></label>
                    <input name="mobile" type="number" inputmode="numeric" required class="form-control" style="width:100%;" />
                    <div style="color:#94a3b8; font-size:0.8rem; margin-top:6px;">10 digits (must be unique)</div>
                    <div class="field-error" data-error-for="mobile" style="color:#fca5a5; font-size:0.85rem; margin-top:6px; display:none;"></div>
                </div>

                <div>
                    <label style="display:block; color:#cbd5e1; font-size:0.9rem;">Email ID<span style="color:#fca5a5;">*</span></label>
                    <input name="email" type="email" maxlength="50" required class="form-control" style="width:100%;" />
                    <div style="color:#94a3b8; font-size:0.8rem; margin-top:6px;">Must be unique</div>
                    <div class="field-error" data-error-for="email" style="color:#fca5a5; font-size:0.85rem; margin-top:6px; display:none;"></div>
                </div>
            </div>
        </div>

        <div style="padding:12px; border:1px solid rgba(226,232,240,0.12); border-radius:12px;">
            <div style="font-weight:700; color:#e2e8f0; margin-bottom:10px;">Section 5: Additional Information</div>

            <div style="display:grid; grid-template-columns:1fr; gap:12px;">
                <div>
                    <div style="color:#cbd5e1; font-size:0.9rem;">Person with Disability?<span style="color:#fca5a5;">*</span></div>
                    <div style="display:flex; gap:14px; flex-wrap:wrap; margin-top:8px;">
                        <label style="color:#e2e8f0;"><input type="radio" name="disability" value="Yes" required /> Yes</label>
                        <label style="color:#e2e8f0;"><input type="radio" name="disability" value="No" required /> No</label>
                    </div>
                    <div class="field-error" data-error-for="disability" style="color:#fca5a5; font-size:0.85rem; margin-top:6px; display:none;"></div>
                </div>

                <div id="disabilityTypeWrap" style="display:none;">
                    <label style="display:block; color:#cbd5e1; font-size:0.9rem;">Type of Disability<span style="color:#fca5a5;">*</span></label>
                    <input name="disability_type" type="text" maxlength="50" class="form-control" style="width:100%;" />
                    <div class="field-error" data-error-for="disability_type" style="color:#fca5a5; font-size:0.85rem; margin-top:6px; display:none;"></div>
                </div>

                <div>
                    <div style="color:#cbd5e1; font-size:0.9rem;">Employment Status<span style="color:#fca5a5;">*</span></div>
                    <div style="display:flex; gap:14px; flex-wrap:wrap; margin-top:8px;">
                        <label style="color:#e2e8f0;"><input type="radio" name="employment_status" value="Unemployed" required /> Unemployed</label>
                        <label style="color:#e2e8f0;"><input type="radio" name="employment_status" value="Government Employee" required /> Government Employee</label>
                        <label style="color:#e2e8f0;"><input type="radio" name="employment_status" value="Private Employee" required /> Private Employee</label>
                        <label style="color:#e2e8f0;"><input type="radio" name="employment_status" value="Self Employed" required /> Self Employed</label>
                    </div>
                    <div class="field-error" data-error-for="employment_status" style="color:#fca5a5; font-size:0.85rem; margin-top:6px; display:none;"></div>
                </div>

                <div>
                    <label style="display:block; color:#cbd5e1; font-size:0.9rem;">Family Income (Yearly)</label>
                    <input name="family_income" type="number" step="0.01" inputmode="decimal" class="form-control" style="width:100%;" />
                    <div class="field-error" data-error-for="family_income" style="color:#fca5a5; font-size:0.85rem; margin-top:6px; display:none;"></div>
                </div>

                <div>
                    <div style="color:#cbd5e1; font-size:0.9rem;">Below Poverty Line<span style="color:#fca5a5;">*</span></div>
                    <div style="display:flex; gap:14px; flex-wrap:wrap; margin-top:8px;">
                        <label style="color:#e2e8f0;"><input type="radio" name="bpl" value="Yes" required /> Yes</label>
                        <label style="color:#e2e8f0;"><input type="radio" name="bpl" value="No" required /> No</label>
                    </div>
                    <div class="field-error" data-error-for="bpl" style="color:#fca5a5; font-size:0.85rem; margin-top:6px; display:none;"></div>
                </div>
            </div>
        </div>

        <div style="display:flex; gap:10px; flex-wrap:wrap; align-items:center;">
            <button id="{{ $submitButtonId }}" type="submit" class="btn" style="background:#16a34a;" @disabled($isPreview || $sessions->isEmpty())>
                {{ $isPreview ? 'Submit Disabled (Preview Mode)' : 'Submit Admission Form' }}
            </button>
            @if($isPreview)
                <button id="{{ $helperButtonId }}" type="button" class="btn btn-outline" style="border-color:rgba(226,232,240,0.35); color:#e2e8f0;">
                    Validate Fields (Preview)
                </button>
            @elseif($showSecondaryLink && !empty($secondaryLinkUrl))
                <a class="btn btn-outline" style="border-color:rgba(226,232,240,0.35); color:#e2e8f0;" href="{{ $secondaryLinkUrl }}">{{ $secondaryLinkLabel }}</a>
            @endif
            <div id="admissionLateFeeNote" style="color:#facc15; font-size:0.85rem;"></div>
            <div id="admissionSubmitNote" style="color:#94a3b8; font-size:0.85rem;"></div>
        </div>
    </div>
</form>

@if($shouldIncludeScripts)
    <x-forms.admission-form-scripts :preview="$isPreview" />
@endif
