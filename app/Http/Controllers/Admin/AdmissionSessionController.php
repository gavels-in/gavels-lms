<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AdmissionSession;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class AdmissionSessionController extends Controller
{
    public function index(Request $request)
    {
        $adminId = $this->currentAdminId();

        $validated = $request->validate([
            'search' => ['nullable', 'string', 'max:120'],
            'status' => ['nullable', Rule::in(['all', 'active', 'inactive'])],
            'sort' => ['nullable', Rule::in(['latest', 'oldest', 'name_asc', 'name_desc', 'start_date_desc', 'start_date_asc'])],
        ]);

        $search = trim((string) ($validated['search'] ?? ''));
        $status = (string) ($validated['status'] ?? 'all');
        $sort = (string) ($validated['sort'] ?? 'latest');

        $sessionsQuery = AdmissionSession::query()
            ->where('admin_id', $adminId);

        if ($search !== '') {
            $sessionsQuery->where('session_name', 'like', '%' . $search . '%');
        }

        if ($status === 'active') {
            $sessionsQuery->where('is_active', true);
        } elseif ($status === 'inactive') {
            $sessionsQuery->where('is_active', false);
        }

        switch ($sort) {
            case 'oldest':
                $sessionsQuery->orderBy('id');
                break;
            case 'name_asc':
                $sessionsQuery->orderBy('session_name');
                break;
            case 'name_desc':
                $sessionsQuery->orderByDesc('session_name');
                break;
            case 'start_date_asc':
                $sessionsQuery->orderBy('start_date')->orderBy('id');
                break;
            case 'start_date_desc':
                $sessionsQuery->orderByDesc('start_date')->orderByDesc('id');
                break;
            case 'latest':
            default:
                $sessionsQuery->orderByDesc('is_active')
                    ->orderByDesc('start_date')
                    ->orderByDesc('id');
                break;
        }

        $sessions = $sessionsQuery->paginate(20)->withQueryString();

        $sessionIds = $sessions->getCollection()->pluck('id')->filter()->values();

        $linkedCounts = $sessionIds->isEmpty()
            ? collect()
            : User::query()
                ->where('role', 'student')
                ->where('admin_id', $adminId)
                ->whereIn('admission_session_id', $sessionIds)
                ->selectRaw('admission_session_id, COUNT(*) as total')
                ->groupBy('admission_session_id')
                ->pluck('total', 'admission_session_id');

        return view('admin.admission-sessions.index', [
            'sessions' => $sessions,
            'linkedCounts' => $linkedCounts,
            'filters' => [
                'search' => $search,
                'status' => $status,
                'sort' => $sort,
            ],
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $adminId = $this->currentAdminId();

        $validated = $request->validate([
            'session_name' => ['required', 'string', 'max:120'],
            'start_date' => ['nullable', 'date'],
            'end_date' => ['nullable', 'date', 'after_or_equal:start_date'],
            'late_fee_after_days' => ['nullable', 'integer', 'min:0'],
            'late_admission_fee' => ['nullable', 'numeric', 'min:0'],
            'is_active' => ['nullable', 'boolean'],
        ]);

        $this->validateLateFeeWindow($validated);

        AdmissionSession::query()->create([
            'admin_id' => $adminId,
            'session_name' => trim((string) $validated['session_name']),
            'start_date' => $validated['start_date'] ?? null,
            'end_date' => $validated['end_date'] ?? null,
            'late_fee_after_days' => isset($validated['late_fee_after_days']) ? (int) $validated['late_fee_after_days'] : null,
            'late_admission_fee' => max(0, (float) ($validated['late_admission_fee'] ?? 0)),
            'is_active' => (bool) ($validated['is_active'] ?? true),
        ]);

        return redirect()->route('admin.admission-sessions.index')
            ->with('success', 'Admission session created successfully.');
    }

    public function update(Request $request, AdmissionSession $admissionSession): RedirectResponse
    {
        $adminId = $this->currentAdminId();
        $this->ensureOwnedByAdmin($admissionSession, $adminId);

        $validated = $request->validate([
            'session_name' => ['required', 'string', 'max:120'],
            'start_date' => ['nullable', 'date'],
            'end_date' => ['nullable', 'date', 'after_or_equal:start_date'],
            'late_fee_after_days' => ['nullable', 'integer', 'min:0'],
            'late_admission_fee' => ['nullable', 'numeric', 'min:0'],
            'is_active' => ['nullable', 'boolean'],
        ]);

        $this->validateLateFeeWindow($validated);

        $admissionSession->update([
            'session_name' => trim((string) $validated['session_name']),
            'start_date' => $validated['start_date'] ?? null,
            'end_date' => $validated['end_date'] ?? null,
            'late_fee_after_days' => isset($validated['late_fee_after_days']) ? (int) $validated['late_fee_after_days'] : null,
            'late_admission_fee' => max(0, (float) ($validated['late_admission_fee'] ?? 0)),
            'is_active' => (bool) ($validated['is_active'] ?? false),
        ]);

        return redirect()->route('admin.admission-sessions.index')
            ->with('success', 'Admission session updated successfully.');
    }

    public function toggleStatus(Request $request, AdmissionSession $admissionSession): RedirectResponse
    {
        $adminId = $this->currentAdminId();
        $this->ensureOwnedByAdmin($admissionSession, $adminId);

        $validated = $request->validate([
            'is_active' => ['required', Rule::in(['0', '1', 0, 1, true, false])],
        ]);

        $admissionSession->is_active = (bool) $validated['is_active'];
        $admissionSession->save();

        return redirect()->route('admin.admission-sessions.index')
            ->with('success', 'Admission session status updated.');
    }

    public function destroy(AdmissionSession $admissionSession): RedirectResponse
    {
        $adminId = $this->currentAdminId();
        $this->ensureOwnedByAdmin($admissionSession, $adminId);

        $hasLinkedStudents = User::query()
            ->where('role', 'student')
            ->where('admin_id', $adminId)
            ->where('admission_session_id', (int) $admissionSession->id)
            ->exists();

        if ($hasLinkedStudents) {
            return redirect()->route('admin.admission-sessions.index')
                ->with('error', 'Cannot delete this session because students are linked to it.');
        }

        $admissionSession->delete();

        return redirect()->route('admin.admission-sessions.index')
            ->with('success', 'Admission session deleted successfully.');
    }

    private function currentAdminId(): int
    {
        $user = auth()->user();
        if (!$user || !$user->isAdmin()) {
            abort(403);
        }

        return (int) $user->id;
    }

    private function ensureOwnedByAdmin(AdmissionSession $session, int $adminId): void
    {
        if ((int) $session->admin_id !== $adminId) {
            abort(404);
        }
    }

    private function validateLateFeeWindow(array $validated): void
    {
        $threshold = isset($validated['late_fee_after_days'])
            ? (int) $validated['late_fee_after_days']
            : null;

        if ($threshold === null) {
            return;
        }

        $startDateRaw = $validated['start_date'] ?? null;
        $endDateRaw = $validated['end_date'] ?? null;
        if (!$startDateRaw || !$endDateRaw) {
            return;
        }

        $startDate = Carbon::parse((string) $startDateRaw)->startOfDay();
        $endDate = Carbon::parse((string) $endDateRaw)->startOfDay();
        $totalDays = max(0, $startDate->diffInDays($endDate) + 1);

        if ($threshold > $totalDays) {
            throw ValidationException::withMessages([
                'late_fee_after_days' => 'Late fee start day cannot be greater than total session days (' . $totalDays . ').',
            ]);
        }
    }
}
