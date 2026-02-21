<?php

namespace App\Http\Controllers\Student;

use App\Http\Controllers\Controller;
use App\Models\AdmissionSession;
use App\Models\AdmissionSubmission;
use App\Models\Enrollment;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Validation\Rule;

class AdmissionController extends Controller
{
    public function form(): RedirectResponse
    {
        return redirect()->route('student.dashboard');
    }

    public function submit(Request $request)
    {
        $result = $this->persistSubmission($request);

        if ($result instanceof JsonResponse) {
            $data = $result->getData(true);
            if (($data['ok'] ?? false) === true) {
                return redirect()->route('student.dashboard')->with('success', (string) ($data['message'] ?? 'Admission form submitted successfully.'));
            }

            return redirect()->route('student.dashboard')->with('error', (string) ($data['message'] ?? 'Unable to submit admission form.'));
        }

        return $result;
    }

    public function submitModal(Request $request): JsonResponse
    {
        $result = $this->persistSubmission($request);

        if ($result instanceof JsonResponse) {
            return $result;
        }

        return response()->json([
            'ok' => false,
            'message' => 'Unable to submit admission form.',
        ], 500);
    }

    private function persistSubmission(Request $request)
    {
        $user = auth()->user();
        if (!$user || !method_exists($user, 'isStudent') || !$user->isStudent()) {
            abort(403);
        }

        $adminId = (int) ($user->admin_id ?? 0);
        $latestEnrollment = Enrollment::query()
            ->where('user_id', (int) $user->id)
            ->orderByDesc('id')
            ->first();

        $courseId = (int) ($latestEnrollment->course_id ?? 0);

        $validated = $request->validate($this->rules($adminId));

        $passportPath = $request->file('passport_photo')
            ? $request->file('passport_photo')->store('admission/passports', 'public')
            : null;

        $documents = [
            'passport_photo' => $passportPath,
            'doc_10th_marksheet' => $request->file('doc_10th_marksheet')?->store('admission/documents', 'public'),
            'doc_12th_marksheet' => $request->file('doc_12th_marksheet')?->store('admission/documents', 'public'),
            'doc_graduation_final_year' => $request->file('doc_graduation_final_year')?->store('admission/documents', 'public'),
            'doc_aadhar_card' => $request->file('doc_aadhar_card')?->store('admission/documents', 'public'),
        ];

        if (($validated['disability'] ?? 'No') !== 'Yes') {
            $validated['disability_type'] = null;
        }

        $session = AdmissionSession::query()
            ->where('id', (int) $validated['admission_session_id'])
            ->first();

        $lateFee = 0.0;
        if ($session && $session->end_date) {
            $submittedDate = Carbon::now()->startOfDay();
            $lastDate = Carbon::parse($session->end_date)->startOfDay();
            $configuredLateFee = max(0, (float) ($session->late_admission_fee ?? 0));
            if ($submittedDate->gt($lastDate) && $configuredLateFee > 0) {
                $lateFee = $configuredLateFee;
            }
        }

        DB::transaction(function () use ($user, $courseId, $validated, $documents, $lateFee) {
            AdmissionSubmission::create([
                'institute_id' => (int) ($user->institute_id ?? 0),
                'course_id' => $courseId,
                'student_id' => (int) $user->id,
                'programme_name' => $validated['programme_name'],
                'candidate_name' => $validated['candidate_name'],
                'father_or_husband_name' => $validated['father_or_husband_name'],
                'mother_name' => $validated['mother_name'],
                'date_of_birth' => $validated['date_of_birth'],
                'gender' => $validated['gender'],
                'category' => $validated['category'],
                'marital_status' => $validated['marital_status'] ?? null,
                'nationality' => $validated['nationality'],
                'personal_state' => $validated['personal_state'],
                'qualification' => $validated['qualification'],
                'main_subjects' => $validated['main_subjects'] ?? null,
                'year_of_passing' => (string) $validated['year_of_passing'],
                'division' => $validated['division'] ?? null,
                'percentage_of_marks' => $validated['percentage_of_marks'],
                'city' => $validated['city'],
                'district' => $validated['district'],
                'contact_state' => $validated['contact_state'],
                'pin_code' => (string) $validated['pin_code'],
                'mobile' => (string) $validated['mobile'],
                'email' => $validated['email'],
                'disability' => $validated['disability'],
                'disability_type' => $validated['disability_type'] ?? null,
                'employment_status' => $validated['employment_status'],
                'family_income' => $validated['family_income'] ?? null,
                'bpl' => $validated['bpl'],
                'status' => 'Pending',
                'fields' => $validated,
                'documents' => array_filter($documents),
                'created_at' => now(),
            ]);

            if (Schema::hasColumn('users', 'admission_session_id')) {
                $user->admission_session_id = (int) $validated['admission_session_id'];
            }
            if (Schema::hasColumn('users', 'late_admission_fee')) {
                $user->late_admission_fee = $lateFee;
            }
            if (Schema::hasColumn('users', 'profile_completed')) {
                $user->profile_completed = true;
            }
            if (Schema::hasColumn('users', 'documents_completed')) {
                $user->documents_completed = true;
            }
            if (Schema::hasColumn('users', 'student_status')) {
                $user->student_status = 'ACTIVE';
            }
            if (Schema::hasColumn('users', 'admission_post_fee_login_count')) {
                $user->admission_post_fee_login_count = 0;
            }
            $user->save();
        });

        return response()->json([
            'ok' => true,
            'message' => 'Admission form submitted successfully.',
        ]);
    }

    private function rules(int $adminId): array
    {
        return [
            'programme_name' => ['required', 'string', 'max:50'],
            'admission_session_id' => [
                'required',
                'integer',
                Rule::exists('admission_sessions', 'id')->where(function ($query) use ($adminId) {
                    if ($adminId > 0) {
                        $query->where('admin_id', $adminId);
                    }
                }),
            ],
            'candidate_name' => ['required', 'string', 'max:50'],
            'father_or_husband_name' => ['required', 'string', 'max:50'],
            'mother_name' => ['required', 'string', 'max:50'],
            'date_of_birth' => ['required', 'date'],
            'gender' => ['required', Rule::in(['Male', 'Female'])],
            'category' => ['required', Rule::in(['General', 'SC', 'ST', 'OBC'])],
            'marital_status' => ['nullable', Rule::in(['Married', 'Unmarried'])],
            'nationality' => ['required', Rule::in(['Indian', 'Other'])],
            'personal_state' => ['required', 'string', 'max:50'],
            'qualification' => ['required', 'string', 'max:50'],
            'main_subjects' => ['nullable', 'string', 'max:50'],
            'year_of_passing' => ['required', 'digits:4'],
            'division' => ['nullable', 'string', 'max:50'],
            'percentage_of_marks' => ['required', 'numeric', 'min:0', 'max:100'],
            'city' => ['required', 'string', 'max:50'],
            'district' => ['required', 'string', 'max:50'],
            'contact_state' => ['required', 'string', 'max:50'],
            'pin_code' => ['required', 'digits:6'],
            'mobile' => ['required', 'digits:10', 'unique:admission_submissions,mobile'],
            'email' => ['required', 'email:rfc', 'max:50', 'unique:admission_submissions,email'],
            'disability' => ['required', Rule::in(['Yes', 'No'])],
            'disability_type' => ['nullable', 'required_if:disability,Yes', 'string', 'max:50'],
            'employment_status' => ['required', Rule::in(['Unemployed', 'Government Employee', 'Private Employee', 'Self Employed'])],
            'family_income' => ['nullable', 'numeric', 'min:0'],
            'bpl' => ['required', Rule::in(['Yes', 'No'])],
            'passport_photo' => ['required', 'file', 'mimetypes:image/jpeg,image/jpg,image/pjpeg', 'max:50'],
            'doc_10th_marksheet' => ['nullable', 'file', 'mimetypes:application/pdf', 'max:1000'],
            'doc_12th_marksheet' => ['nullable', 'file', 'mimetypes:application/pdf', 'max:1000'],
            'doc_graduation_final_year' => ['nullable', 'file', 'mimetypes:application/pdf', 'max:1000'],
            'doc_aadhar_card' => ['nullable', 'file', 'mimetypes:application/pdf', 'max:1000'],
        ];
    }
}
