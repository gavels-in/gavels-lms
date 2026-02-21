<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\Enrollment;
use App\Models\ExamAttempt;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class ExamAttemptController extends Controller
{
    public function index(Request $request)
    {
        $query = ExamAttempt::query()->with(['exam:id,title,course_id', 'student:id,name,email']);

        if ($request->filled('exam_id')) {
            $query->where('exam_id', (int) $request->query('exam_id'));
        }

        if ($request->filled('status')) {
            $query->where('status', (string) $request->query('status'));
        }

        $attempts = $query->orderByDesc('id')->get();

        return response()->json(['data' => $attempts]);
    }

    public function approve(ExamAttempt $examAttempt)
    {
        $user = auth()->user();
        if (!$user || !method_exists($user, 'isAdmin') || !$user->isAdmin()) {
            abort(403);
        }

        if ((string) ($examAttempt->status ?? '') === 'approved') {
            return response()->json(['message' => 'Attempt is already approved'], 422);
        }

        $old = $examAttempt->toArray();

        DB::transaction(function () use ($examAttempt) {
            $examAttempt->forceFill([
                'status' => 'approved',
                'evaluated_at' => now(),
                'evaluated_by' => (int) auth()->id(),
            ])->save();
        });

        $examAttempt->refresh();
        AuditLog::logAction('exam_approved', 'ExamAttempt', (int) $examAttempt->id, $old, $examAttempt->toArray());

        return response()->json(['data' => $examAttempt]);
    }

    public function reject(ExamAttempt $examAttempt)
    {
        $user = auth()->user();
        if (!$user || !method_exists($user, 'isAdmin') || !$user->isAdmin()) {
            abort(403);
        }

        if ((string) ($examAttempt->status ?? '') === 'rejected') {
            return response()->json(['message' => 'Attempt is already rejected'], 422);
        }

        $old = $examAttempt->toArray();

        DB::transaction(function () use ($examAttempt) {
            $examAttempt->forceFill([
                'status' => 'rejected',
                'evaluated_at' => now(),
                'evaluated_by' => (int) auth()->id(),
            ])->save();
        });

        $examAttempt->refresh();
        AuditLog::logAction('exam_rejected', 'ExamAttempt', (int) $examAttempt->id, $old, $examAttempt->toArray());

        return response()->json(['data' => $examAttempt]);
    }

    public function overrideScore(Request $request, ExamAttempt $examAttempt)
    {
        $user = auth()->user();
        if (!$user || !method_exists($user, 'isAdmin') || !$user->isAdmin()) {
            abort(403);
        }

        if ((string) ($examAttempt->status ?? '') === 'pending') {
            return response()->json(['message' => 'Pending attempts cannot be overridden. Approve or reject first.'], 422);
        }

        $validated = $request->validate([
            'score' => ['required', 'integer', 'min:0'],
        ]);

        $old = $examAttempt->toArray();

        DB::transaction(function () use ($examAttempt, $validated) {
            $examAttempt->forceFill([
                'score' => (int) $validated['score'],
                'evaluated_at' => now(),
                'evaluated_by' => (int) auth()->id(),
            ])->save();
        });

        $examAttempt->refresh();
        AuditLog::logAction('exam_attempt_overridden', 'ExamAttempt', (int) $examAttempt->id, $old, $examAttempt->toArray());

        return response()->json(['data' => $examAttempt]);
    }

    public function extendEnrollmentAccess(Request $request, Enrollment $enrollment)
    {
        $user = auth()->user();
        if (!$user || !method_exists($user, 'isAdmin') || !$user->isAdmin()) {
            abort(403);
        }

        $validated = $request->validate([
            'access_expires_at' => ['required', 'date'],
        ]);

        $old = $enrollment->only(['id', 'access_expires_at', 'status']);

        DB::transaction(function () use ($enrollment, $validated) {
            $enrollment->forceFill([
                'access_expires_at' => $validated['access_expires_at'],
            ])->save();
        });

        $enrollment->refresh();
        $new = $enrollment->only(['id', 'access_expires_at', 'status']);
        AuditLog::logAction('exam_date_extended', 'Enrollment', (int) $enrollment->id, $old, $new);

        return response()->json(['data' => $enrollment]);
    }
}
