<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\Course;
use App\Models\ExamForm;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class MainExamFormController extends Controller
{
    public function index()
    {
        $user = auth()->user();
        if (!$user || !method_exists($user, 'isAdmin') || !$user->isAdmin()) {
            abort(403);
        }

        $forms = ExamForm::query()->with(['course:id,title'])->orderByDesc('id')->get();
        $courses = Course::query()->orderBy('title')->get(['id', 'title']);

        return view('admin.main-exam.forms.index', compact('forms', 'courses'));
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
            'course_id' => ['required', 'integer', 'exists:courses,id'],
            'start_date' => ['required', 'date'],
            'end_date' => ['required', 'date', 'after_or_equal:start_date'],
            'open_mode_fee' => ['required', 'integer', 'min:0'],
            'center_mode_fee' => ['required', 'integer', 'min:0'],
            'is_enabled' => ['nullable', 'boolean'],
        ]);

        $form = DB::transaction(function () use ($validated, $instituteId) {
            return ExamForm::create([
                'institute_id' => $instituteId,
                'course_id' => (int) $validated['course_id'],
                'start_date' => $validated['start_date'],
                'end_date' => $validated['end_date'],
                'open_mode_fee' => (int) $validated['open_mode_fee'],
                'center_mode_fee' => (int) $validated['center_mode_fee'],
                'is_enabled' => array_key_exists('is_enabled', $validated) ? (bool) $validated['is_enabled'] : false,
            ]);
        });

        AuditLog::logAction('main_exam_form_created', 'ExamForm', (int) $form->id, null, $form->toArray());

        return back()->with('success', 'Exam form window created.');
    }

    public function update(Request $request, ExamForm $examForm)
    {
        $user = auth()->user();
        if (!$user || !method_exists($user, 'isAdmin') || !$user->isAdmin()) {
            abort(403);
        }

        $validated = $request->validate([
            'start_date' => ['required', 'date'],
            'end_date' => ['required', 'date', 'after_or_equal:start_date'],
            'open_mode_fee' => ['required', 'integer', 'min:0'],
            'center_mode_fee' => ['required', 'integer', 'min:0'],
            'is_enabled' => ['nullable', 'boolean'],
        ]);

        $old = $examForm->toArray();

        DB::transaction(function () use ($examForm, $validated) {
            $examForm->fill([
                'start_date' => $validated['start_date'],
                'end_date' => $validated['end_date'],
                'open_mode_fee' => (int) $validated['open_mode_fee'],
                'center_mode_fee' => (int) $validated['center_mode_fee'],
                'is_enabled' => array_key_exists('is_enabled', $validated) ? (bool) $validated['is_enabled'] : (bool) $examForm->is_enabled,
            ]);
            $examForm->save();
        });

        $examForm->refresh();
        AuditLog::logAction('main_exam_form_updated', 'ExamForm', (int) $examForm->id, $old, $examForm->toArray());

        return back()->with('success', 'Exam form window updated.');
    }

    public function destroy(ExamForm $examForm)
    {
        $user = auth()->user();
        if (!$user || !method_exists($user, 'isAdmin') || !$user->isAdmin()) {
            abort(403);
        }

        if ($examForm->submissions()->exists()) {
            return back()->with('error', 'This form cannot be deleted because submissions already exist.');
        }

        $old = $examForm->toArray();

        DB::transaction(function () use ($examForm) {
            $examForm->delete();
        });

        AuditLog::logAction('main_exam_form_deleted', 'ExamForm', (int) $examForm->id, $old, null);

        return back()->with('success', 'Exam form window deleted.');
    }
}
