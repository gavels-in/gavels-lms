<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\Course;
use App\Models\Exam;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class ExamController extends Controller
{
    public function index()
    {
        $exams = Exam::query()
            ->with(['course:id,title'])
            ->orderByDesc('id')
            ->get();

        return response()->json(['data' => $exams]);
    }

    public function store(Request $request)
    {
        $user = auth()->user();
        if (!$user || !method_exists($user, 'isAdmin') || !$user->isAdmin()) {
            abort(403);
        }

        $instituteId = (int) ($user->institute_id ?? 0);
        if ($instituteId <= 0) {
            abort(403);
        }

        $validated = $request->validate([
            'course_id' => ['required', 'integer'],
            'title' => ['required', 'string', 'max:255'],
            'description' => ['nullable', 'string'],
            'total_marks' => ['required', 'integer', 'min:1'],
            'pass_marks' => ['required', 'integer', 'min:0'],
            'duration_minutes' => ['required', 'integer', 'min:1'],
            'start_at' => ['nullable', 'date'],
            'end_at' => ['nullable', 'date', 'after_or_equal:start_at'],
            'is_active' => ['nullable', 'boolean'],
        ]);

        $course = Course::query()->whereKey((int) $validated['course_id'])->firstOrFail();

        $exam = DB::transaction(function () use ($validated, $instituteId, $course) {
            return Exam::create([
                'institute_id' => $instituteId,
                'course_id' => (int) $course->id,
                'title' => $validated['title'],
                'description' => $validated['description'] ?? null,
                'total_marks' => (int) $validated['total_marks'],
                'pass_marks' => (int) $validated['pass_marks'],
                'duration_minutes' => (int) $validated['duration_minutes'],
                'start_at' => $validated['start_at'] ?? null,
                'end_at' => $validated['end_at'] ?? null,
                'is_active' => array_key_exists('is_active', $validated) ? (bool) $validated['is_active'] : true,
                'created_by' => (int) auth()->id(),
            ]);
        });

        AuditLog::logAction('exam_created', 'Exam', (int) $exam->id, null, $exam->toArray());

        return response()->json(['data' => $exam], 201);
    }

    public function update(Request $request, Exam $exam)
    {
        $user = auth()->user();
        if (!$user || !method_exists($user, 'isAdmin') || !$user->isAdmin()) {
            abort(403);
        }

        $validated = $request->validate([
            'title' => ['sometimes', 'string', 'max:255'],
            'description' => ['sometimes', 'nullable', 'string'],
            'total_marks' => ['sometimes', 'integer', 'min:1'],
            'pass_marks' => ['sometimes', 'integer', 'min:0'],
            'duration_minutes' => ['sometimes', 'integer', 'min:1'],
            'start_at' => ['sometimes', 'nullable', 'date'],
            'end_at' => ['sometimes', 'nullable', 'date'],
            'is_active' => ['sometimes', 'boolean'],
        ]);

        $old = $exam->toArray();

        DB::transaction(function () use ($exam, $validated) {
            $exam->fill($validated);
            $exam->save();
        });

        $exam->refresh();
        AuditLog::logAction('exam_updated', 'Exam', (int) $exam->id, $old, $exam->toArray());

        return response()->json(['data' => $exam]);
    }

    public function destroy(Exam $exam)
    {
        $user = auth()->user();
        if (!$user || !method_exists($user, 'isAdmin') || !$user->isAdmin()) {
            abort(403);
        }

        $old = $exam->toArray();

        DB::transaction(function () use ($exam, $old) {
            AuditLog::logAction('exam_deleted', 'Exam', (int) $exam->id, $old, null);
            $exam->delete();
        });

        return response()->json(['message' => 'Exam deleted']);
    }
}
