<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admission Form - Admin Dashboard</title>
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body { font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, Oxygen, Ubuntu, Cantarell, sans-serif; background: #f5f5f5; color: #111827; }
        .header { background: white; padding: 20px; box-shadow: 0 2px 4px rgba(0,0,0,0.1); margin-bottom: 30px; }
        .header-content { max-width: 1000px; margin: 0 auto; display:flex; justify-content: space-between; align-items:center; gap:12px; }
        h1 { color: #333; font-size: 22px; }
        .container { max-width: 1000px; margin: 0 auto; padding: 0 20px; }
        .card { background: white; border-radius: 10px; box-shadow: 0 2px 4px rgba(0,0,0,0.1); overflow: hidden; }
        .card-body { padding: 18px; }
        .grid { display:grid; grid-template-columns: 1fr; gap: 12px; }
        .section { border: 1px solid #eee; border-radius: 10px; padding: 14px; }
        .section-title { font-weight: 700; color: #111827; margin-bottom: 10px; }
        .row { display:grid; grid-template-columns: 220px 1fr; gap: 10px; padding: 8px 0; border-bottom: 1px solid #f3f4f6; }
        .row:last-child { border-bottom: none; }
        .label { color: #6b7280; font-size: 13px; }
        .value { color: #111827; font-size: 14px; word-break: break-word; }
        .pill { display:inline-block; padding: 4px 10px; border-radius: 999px; font-size: 12px; border: 1px solid #ddd; }
        a.link { color:#2563eb; text-decoration:none; }
        a.link:hover { text-decoration: underline; }
        .btn { display:inline-block; padding: 8px 12px; border-radius: 8px; border: 1px solid transparent; cursor: pointer; text-decoration:none; font-size: 13px; }
        .btn-primary { background: #2563eb; color: #fff; }
        .btn-danger { background: #dc2626; color: #fff; }
        .btn-secondary { background: #111827; color: #fff; }
        .btn-row { display:flex; flex-wrap:wrap; gap: 8px; align-items:center; justify-content:flex-end; }
        @media (max-width: 640px) {
            .row { grid-template-columns: 1fr; }
        }
    </style>
</head>
<body>
    <div class="header">
        <div class="header-content">
            <h1>Admission Form Details</h1>
            <div class="btn-row">
                <button type="button" class="btn btn-secondary" onclick="window.print()">Print</button>

                <form method="POST" action="{{ route('admin.admission-submissions.approve', $submission) }}" style="display:inline;">
                    @csrf
                    <button type="submit" class="btn btn-primary">Approve</button>
                </form>

                <form method="POST" action="{{ route('admin.admission-submissions.reject', $submission) }}" style="display:inline;" onsubmit="return confirm('Reject this admission form?');">
                    @csrf
                    <button type="submit" class="btn btn-danger">Reject</button>
                </form>

                <form method="POST" action="{{ route('admin.admission-submissions.destroy', $submission) }}" style="display:inline;" onsubmit="return window.__confirmAdmissionDelete();">
                    @csrf
                    @method('DELETE')
                    <button type="submit" class="btn btn-danger">Delete</button>
                </form>

                <a href="{{ route('admin.admission-submissions.index') }}" class="link" style="margin-left:6px;">Back to list</a>
            </div>
        </div>
    </div>

    <div class="container">
        <div class="card">
            <div class="card-body">
                <div class="grid">
                    <div class="section">
                        <div class="section-title">Summary</div>
                        <div class="row"><div class="label">Student</div><div class="value">{{ $submission->student?->name ?? ($submission->candidate_name ?? 'N/A') }}</div></div>
                        <div class="row"><div class="label">Course</div><div class="value">{{ $submission->course?->title ?? ($submission->programme_name ?? 'N/A') }}</div></div>
                        <div class="row"><div class="label">Status</div><div class="value"><span class="pill">{{ (string) ($submission->status ?? 'N/A') }}</span></div></div>
                        <div class="row"><div class="label">Submitted</div><div class="value">{{ $submission->created_at ? $submission->created_at->format('M d, Y h:i A') : 'N/A' }}</div></div>
                    </div>

                    <div class="section">
                        <div class="section-title">Personal & Contact</div>
                        <div class="row"><div class="label">Programme Name</div><div class="value">{{ $submission->programme_name ?? 'N/A' }}</div></div>
                        <div class="row"><div class="label">Candidate Name</div><div class="value">{{ $submission->candidate_name ?? 'N/A' }}</div></div>
                        <div class="row"><div class="label">Father/Husband</div><div class="value">{{ $submission->father_or_husband_name ?? 'N/A' }}</div></div>
                        <div class="row"><div class="label">Mother</div><div class="value">{{ $submission->mother_name ?? 'N/A' }}</div></div>
                        <div class="row"><div class="label">DOB</div><div class="value">{{ $submission->date_of_birth ? $submission->date_of_birth->format('M d, Y') : 'N/A' }}</div></div>
                        <div class="row"><div class="label">Gender</div><div class="value">{{ $submission->gender ?? 'N/A' }}</div></div>
                        <div class="row"><div class="label">Category</div><div class="value">{{ $submission->category ?? 'N/A' }}</div></div>
                        <div class="row"><div class="label">Nationality</div><div class="value">{{ $submission->nationality ?? 'N/A' }}</div></div>

                        <div class="row"><div class="label">Mobile</div><div class="value">{{ $submission->mobile ?? 'N/A' }}</div></div>
                        <div class="row"><div class="label">Email</div><div class="value">{{ $submission->email ?? 'N/A' }}</div></div>
                        <div class="row"><div class="label">Address</div><div class="value">{{ ($submission->city ?? '') }}{{ $submission->district ? ', ' . $submission->district : '' }}{{ $submission->contact_state ? ', ' . $submission->contact_state : '' }}{{ $submission->pin_code ? ' - ' . $submission->pin_code : '' }}</div></div>
                    </div>

                    <div class="section">
                        <div class="section-title">Education</div>
                        <div class="row"><div class="label">Qualification</div><div class="value">{{ $submission->qualification ?? 'N/A' }}</div></div>
                        <div class="row"><div class="label">Main Subjects</div><div class="value">{{ $submission->main_subjects ?? 'N/A' }}</div></div>
                        <div class="row"><div class="label">Year of Passing</div><div class="value">{{ $submission->year_of_passing ?? 'N/A' }}</div></div>
                        <div class="row"><div class="label">Division</div><div class="value">{{ $submission->division ?? 'N/A' }}</div></div>
                        <div class="row"><div class="label">Percentage</div><div class="value">{{ $submission->percentage_of_marks ?? 'N/A' }}</div></div>
                    </div>

                    <div class="section">
                        <div class="section-title">Other Details</div>
                        <div class="row"><div class="label">Disability</div><div class="value">{{ $submission->disability ?? 'N/A' }}</div></div>
                        <div class="row"><div class="label">Disability Type</div><div class="value">{{ $submission->disability_type ?? 'N/A' }}</div></div>
                        <div class="row"><div class="label">Employment Status</div><div class="value">{{ $submission->employment_status ?? 'N/A' }}</div></div>
                        <div class="row"><div class="label">Family Income</div><div class="value">{{ $submission->family_income ?? 'N/A' }}</div></div>
                        <div class="row"><div class="label">BPL</div><div class="value">{{ $submission->bpl ?? 'N/A' }}</div></div>
                    </div>

                    <div class="section">
                        <div class="section-title">Documents</div>
                        @php
                            $docs = $submission->documents ?? [];
                        @endphp
                        @if(is_array($docs) && count($docs))
                            @foreach($docs as $key => $path)
                                <div class="row">
                                    <div class="label">{{ (string) $key }}</div>
                                    <div class="value">
                                        @if(is_string($path) && $path !== '')
                                            @if((string) $key === 'passport_photo')
                                                @php
                                                    $passportSrc = route('admin.admission-submissions.documents.show', ['submission' => $submission, 'key' => 'passport_photo']);
                                                    $rawPath = (string) $path;
                                                    $candidate = trim(str_replace('\\', '/', $rawPath));
                                                    $candidate = ltrim($candidate, '/');
                                                    if(str_starts_with($candidate, 'storage/')) { $candidate = substr($candidate, 8); }
                                                    if(str_starts_with($candidate, 'public/')) { $candidate = substr($candidate, 7); }
                                                    $disk = \Illuminate\Support\Facades\Storage::disk('public');
                                                    if($candidate !== '' && $disk->exists($candidate)) {
                                                        $bytes = $disk->get($candidate);
                                                        $mime = 'image/jpeg';
                                                        if(is_string($bytes) && strlen($bytes) >= 4) {
                                                            if(str_starts_with($bytes, "\xFF\xD8\xFF")) { $mime = 'image/jpeg'; }
                                                            elseif(str_starts_with($bytes, "\x89PNG")) { $mime = 'image/png'; }
                                                            elseif(str_starts_with($bytes, 'GIF87a') || str_starts_with($bytes, 'GIF89a')) { $mime = 'image/gif'; }
                                                        }
                                                        if(is_string($bytes) && $bytes !== '') {
                                                            $passportSrc = 'data:' . $mime . ';base64,' . base64_encode($bytes);
                                                        }
                                                    }
                                                @endphp
                                                <div style="display:flex; flex-direction:column; gap:10px;">
                                                    <img src="{{ $passportSrc }}" alt="Passport Photo" style="width:160px; height:200px; object-fit:contain; border:1px solid #e5e7eb; border-radius:10px; background:#fff;" />
                                                    <div style="display:flex; gap:12px; flex-wrap:wrap;">
                                                        @php
                                                            $passportIsData = is_string($passportSrc) && str_starts_with($passportSrc, 'data:');
                                                            $passportViewHref = $passportIsData
                                                                ? $passportSrc
                                                                : route('admin.admission-submissions.documents.show', ['submission' => $submission, 'key' => 'passport_photo']);
                                                            $passportDownloadHref = $passportIsData
                                                                ? $passportSrc
                                                                : route('admin.admission-submissions.documents.download', ['submission' => $submission, 'key' => 'passport_photo']);
                                                        @endphp
                                                        @if($passportIsData)
                                                            <a class="link" href="{{ $passportDownloadHref }}" download="passport_photo_{{ (int) $submission->id }}.jpg">Download</a>
                                                        @else
                                                            <a class="link" href="{{ $passportDownloadHref }}">Download</a>
                                                        @endif
                                                    </div>
                                                </div>
                                            @else
                                                <a class="link" href="{{ route('admin.admission-submissions.documents.show', ['submission' => $submission, 'key' => (string) $key]) }}" target="_blank" rel="noopener">View</a>
                                            @endif
                                        @else
                                            N/A
                                        @endif
                                    </div>
                                </div>
                            @endforeach
                        @else
                            <div style="color:#6b7280; font-size:14px;">No documents uploaded.</div>
                        @endif
                    </div>
                </div>
            </div>
        </div>
    </div>
</body>
<script>
    window.__openPassportPhoto = function (dataUrl) {
        try {
            if (!dataUrl || typeof dataUrl !== 'string') {
                return false;
            }
            var w = window.open('', '_blank', 'noopener');
            if (!w) {
                return false;
            }
            var html = '<!DOCTYPE html><html><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"><title>Passport Photo</title></head>'
                + '<body style="margin:0; background:#111827; display:flex; align-items:center; justify-content:center; min-height:100vh;">'
                + '<img src="' + dataUrl + '" style="max-width:95vw; max-height:95vh; object-fit:contain; background:#fff;" />'
                + '</body></html>';
            w.document.open();
            w.document.write(html);
            w.document.close();
            return false;
        } catch (e) {
            return false;
        }
    };

    window.__confirmAdmissionDelete = function () {
        if (!confirm('Delete this admission form?')) {
            return false;
        }
        if (!confirm('Are you sure? This action cannot be undone.')) {
            return false;
        }
        if (!confirm('Final confirmation: permanently delete this admission form now?')) {
            return false;
        }
        return true;
    };
</script>
</html>
