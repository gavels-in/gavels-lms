<?php

namespace App\Http\Controllers\Student;

use App\Http\Controllers\Controller;
use App\Models\Panchayat;
use App\Models\StudentIntroStatus;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class IntroVideoController extends Controller
{
    public function show()
    {
        $user = Auth::user();

        if (!$user || !$user->isStudent()) {
            abort(403);
        }

        $panchayat = $this->resolveIntroPanchayat($user);

        if (!$panchayat) {
            return redirect()->route('student.dashboard');
        }

        $introUrl = (string) ($panchayat->intro_video_url ?? '');
        if (trim($introUrl) === '') {
            return redirect()->route('student.dashboard');
        }

        $alreadyWatched = StudentIntroStatus::query()
            ->where('student_id', (int) $user->id)
            ->where('panchayat_id', (int) $panchayat->id)
            ->whereNotNull('watched_at')
            ->exists();

        if ($alreadyWatched) {
            return redirect()->route('student.dashboard');
        }

        return view('student.intro-video', [
            'introUrl' => $introUrl,
            'panchayatName' => $panchayat->name ?? null,
        ]);
    }

    public function complete(Request $request)
    {
        $user = Auth::user();

        if (!$user || !$user->isStudent()) {
            abort(403);
        }

        $panchayat = $this->resolveIntroPanchayat($user);

        if (!$panchayat) {
            return response()->json(['ok' => true]);
        }

        $introUrl = (string) ($panchayat->intro_video_url ?? '');
        if (trim($introUrl) === '') {
            return response()->json(['ok' => true]);
        }

        StudentIntroStatus::updateOrCreate(
            [
                'student_id' => (int) $user->id,
                'panchayat_id' => (int) $panchayat->id,
            ],
            [
                'watched_at' => now(),
            ]
        );

        $sessionKey = 'intro_video_done_user_' . (int) $user->id . '_panchayat_' . (int) $panchayat->id . '_' . substr(md5(trim((string) $introUrl)), 0, 12);
        $request->session()->put($sessionKey, true);

        return response()->json(['ok' => true]);
    }

    private function resolveIntroPanchayat($user): ?Panchayat
    {
        $assignedPanchayatId = (int) ($user->panchayat_id ?? 0);

        if ($assignedPanchayatId > 0) {
            $assigned = Panchayat::withoutGlobalScopes()->find($assignedPanchayatId);
            if ($assigned && trim((string) ($assigned->intro_video_url ?? '')) !== '') {
                return $assigned;
            }
        }

        return null;
    }
}
