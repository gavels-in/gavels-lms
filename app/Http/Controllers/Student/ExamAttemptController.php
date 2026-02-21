<?php

namespace App\Http\Controllers\Student;

use App\Http\Controllers\Controller;
use App\Models\Enrollment;
use App\Models\Exam;
use App\Models\ExamAttempt;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class ExamAttemptController extends Controller
{
    public function index()
    {
        $user = auth()->user();
        if (!$user || !method_exists($user, 'isStudent') || !$user->isStudent()) {
            abort(403);
        }

        $attempts = ExamAttempt::query()
            ->where('student_id', (int) auth()->id())
            ->with(['exam:id,title,course_id,total_marks,pass_marks,duration_minutes'])
            ->orderByDesc('id')
            ->get();

        return response()->json(['data' => $attempts]);
    }

    public function start(Exam $exam)
    {
        $user = auth()->user();
        if (!$user || !method_exists($user, 'isStudent') || !$user->isStudent()) {
            abort(403);
        }

        $instituteId = (int) ($user->institute_id ?? 0);
        if ($instituteId <= 0) {
            abort(403);
        }

        if (!(bool) ($exam->is_active ?? false)) {
            return response()->json(['message' => 'Exam is not active'], 422);
        }

        $now = now();
        if ($exam->start_at && $now->lt($exam->start_at)) {
            return response()->json(['message' => 'Exam has not started yet'], 422);
        }
        if ($exam->end_at && $now->gt($exam->end_at)) {
            return response()->json(['message' => 'Exam has ended'], 422);
        }

        $enrolled = Enrollment::query()
            ->where('user_id', (int) auth()->id())
            ->where('course_id', (int) $exam->course_id)
            ->whereIn('status', ['enrolled', 'blocked', 'pending'])
            ->exists();
        if (!$enrolled) {
            return response()->json(['message' => 'You are not enrolled in this course'], 403);
        }

        $attempt = DB::transaction(function () use ($exam, $instituteId) {
            $studentId = (int) auth()->id();

            $pendingExists = ExamAttempt::query()
                ->where('exam_id', (int) $exam->id)
                ->where('student_id', $studentId)
                ->where('status', 'pending')
                ->lockForUpdate()
                ->exists();

            if ($pendingExists) {
                return null;
            }

            $maxAttempt = (int) ExamAttempt::query()
                ->where('exam_id', (int) $exam->id)
                ->where('student_id', $studentId)
                ->lockForUpdate()
                ->max('attempt_number');

            return ExamAttempt::create([
                'institute_id' => $instituteId,
                'exam_id' => (int) $exam->id,
                'student_id' => $studentId,
                'attempt_number' => $maxAttempt + 1,
                'status' => 'pending',
                'started_at' => now(),
            ]);
        });

        if ($attempt === null) {
            return response()->json(['message' => 'You already have a pending attempt for this exam'], 422);
        }

        return response()->json(['data' => $attempt], 201);
    }

    public function submit(Request $request, ExamAttempt $examAttempt)
    {
        $user = auth()->user();
        if (!$user || !method_exists($user, 'isStudent') || !$user->isStudent()) {
            abort(403);
        }

        if ((int) $examAttempt->student_id !== (int) auth()->id()) {
            abort(403);
        }

        if ($examAttempt->status !== 'pending') {
            return response()->json(['message' => 'Only pending attempts can be submitted'], 422);
        }

        DB::transaction(function () use ($examAttempt) {
            $examAttempt->forceFill([
                'submitted_at' => now(),
            ])->save();
        });

        $examAttempt->refresh();

        return response()->json(['data' => $examAttempt]);
    }
}
