<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Panchayat;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Schema;

class PanchayatController extends Controller
{
    public function index()
    {
        $panchayats = Panchayat::with(['admin', 'students'])->latest('created_at')->get();
        return view('admin.panchayats.index', compact('panchayats'));
    }

    public function create()
    {
        return view('admin.panchayats.create');
    }

    public function store(Request $request)
    {
        $instituteId = (int) (Auth::user()->institute_id ?? 0);
        if ($instituteId <= 0) {
            return back()->withErrors(['name' => 'Institute context not found for this admin.'])->withInput();
        }

        $incomingName = trim((string) $request->input('name', ''));
        $existingSameNameId = null;
        if ($incomingName !== '') {
            $existingSameNameId = (int) (Panchayat::query()
                ->where('institute_id', $instituteId)
                ->where('name', $incomingName)
                ->value('id') ?? 0);
        }

        $validated = $request->validate([
            'name' => [
                'required',
                'string',
                'max:255',
                Rule::unique('panchayats', 'name')
                    ->ignore($existingSameNameId > 0 ? $existingSameNameId : null)
                    ->where(function ($query) use ($instituteId) {
                        $query->where('institute_id', $instituteId);
                    }),
            ],
            'intro_video_url' => ['nullable', 'string', 'max:2048'],
        ]);

        $name = trim((string) ($validated['name'] ?? ''));
        $introVideoUrl = $this->sanitizeIntroVideoUrl($validated['intro_video_url'] ?? null);

        $payload = [
            'admin_id' => Auth::id(),
            'intro_video_url' => $introVideoUrl,
        ];

        if (Schema::hasColumn('panchayats', 'institute_id')) {
            $payload['institute_id'] = $instituteId;
        }

        Panchayat::updateOrCreate(
            [
                'institute_id' => $instituteId,
                'name' => $name,
            ],
            $payload
        );

        return redirect()->route('admin.panchayats.index')->with('success', 'Panchayat created successfully.');
    }

    public function show(Panchayat $panchayat)
    {
        $panchayat->load(['admin', 'students']);
        return view('admin.panchayats.show', compact('panchayat'));
    }

    public function edit(Panchayat $panchayat)
    {
        return view('admin.panchayats.edit', compact('panchayat'));
    }

    public function update(Request $request, Panchayat $panchayat)
    {
        $instituteId = (int) ($panchayat->institute_id ?? Auth::user()->institute_id ?? 0);

        $validated = $request->validate([
            'name' => [
                'required',
                'string',
                'max:255',
                Rule::unique('panchayats', 'name')
                    ->ignore((int) $panchayat->id)
                    ->where(function ($query) use ($instituteId) {
                        $query->where('institute_id', (int) $instituteId);
                    }),
            ],
            'intro_video_url' => ['nullable', 'string', 'max:2048'],
        ]);

        $name = trim((string) ($validated['name'] ?? ''));
        $introVideoUrl = $this->sanitizeIntroVideoUrl($validated['intro_video_url'] ?? null);

        $panchayat->update([
            'name' => $name,
            'intro_video_url' => $introVideoUrl,
        ]);

        return redirect()->route('admin.panchayats.index')->with('success', 'Panchayat updated successfully.');
    }

    public function destroy(Panchayat $panchayat)
    {
        $panchayat->delete();
        return redirect()->route('admin.panchayats.index')->with('success', 'Panchayat deleted successfully.');
    }

    private function sanitizeIntroVideoUrl(?string $url): ?string
    {
        $value = trim((string) $url);
        if ($value === '') {
            return null;
        }

        if (!preg_match('/^https?:\/\//i', $value)) {
            $value = 'https://' . ltrim($value, '/');
        }

        return filter_var($value, FILTER_VALIDATE_URL) ? $value : null;
    }
}
