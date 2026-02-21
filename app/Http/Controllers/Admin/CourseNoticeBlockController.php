<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Course;
use App\Models\CourseNoticeBlock;
use Illuminate\Database\QueryException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Schema;
use Illuminate\Validation\Rule;

class CourseNoticeBlockController extends Controller
{
    public function index(Request $request)
    {
        $courseId = $request->query('course_id') ? (int) $request->query('course_id') : null;
        $adminId = (int) Auth::id();
        $instituteId = (int) (Auth::user()?->institute_id ?? 0);

        $courses = Course::orderBy('title')->get(['id', 'title']);

        if (!Schema::hasTable('course_notice_blocks')) {
            $blocks = collect();
            return view('admin.course-notice-blocks.index', compact('blocks', 'courses', 'courseId'));
        }

        $this->syncLegacyInstituteIds($adminId, $instituteId);

        $blocksQuery = CourseNoticeBlock::query()
            ->with(['course:id,title'])
            ->where('is_deleted', 0)
            ->orderBy('course_id')
            ->orderBy('block_position');

        if ($courseId) {
            $blocksQuery->where('course_id', $courseId);
        }

        $blocks = $blocksQuery->get();

        return view('admin.course-notice-blocks.index', compact('blocks', 'courses', 'courseId'));
    }

    public function create()
    {
        $courses = Course::orderBy('title')->get(['id', 'title']);
        return view('admin.course-notice-blocks.create', compact('courses'));
    }

    public function store(Request $request)
    {
        if (!Schema::hasTable('course_notice_blocks')) {
            return redirect()->route('admin.course-notice-blocks.index')
                ->with('error', 'Course notice blocks table is not available. Please run migrations.');
        }

        $user = Auth::user();
        $adminId = (int) ($user?->id ?? 0);
        $instituteId = (int) ($user?->institute_id ?? 0);
        if ($instituteId <= 0) {
            abort(403);
        }

        $this->syncLegacyInstituteIds($adminId, $instituteId);

        $validated = $request->validate([
            'course_id' => ['required', 'integer', Rule::exists('courses', 'id')],
            'block_position' => ['required', 'integer', 'in:1,2,3,4'],
            'title' => ['required', 'string', 'max:60'],
            'short_description' => ['required', 'string', 'max:200'],
            'bg_color' => ['nullable', 'string', 'max:20'],
            'text_color' => ['nullable', Rule::in(['gold', 'red', 'green', 'blue'])],
            'status' => ['required', Rule::in(['active', 'inactive'])],
        ]);

        $course = Course::findOrFail((int) $validated['course_id']);

        $position = (int) $validated['block_position'];
        $isActive = ((string) $validated['status']) === 'active';

        $duplicateExists = CourseNoticeBlock::query()
            ->where('admin_id', $adminId)
            ->where('course_id', (int) $course->id)
            ->where('block_position', $position)
            ->where('is_deleted', 0)
            ->exists();

        if ($duplicateExists) {
            return back()->withErrors([
                'block_position' => 'This block position is already used for the selected course.',
            ])->withInput();
        }

        if ($isActive) {
            $activeCount = CourseNoticeBlock::query()
                ->where('admin_id', $adminId)
                ->where('course_id', (int) $course->id)
                ->where('status', 'active')
                ->where('is_deleted', 0)
                ->count();

            if ($activeCount >= 4) {
                return back()->withErrors([
                    'status' => 'Maximum 4 active notice blocks are allowed per course.',
                ])->withInput();
            }
        }

        $payload = [
            'admin_id' => $adminId,
            'course_id' => (int) $course->id,
            'block_position' => $position,
            'title' => $validated['title'],
            'short_description' => $validated['short_description'],
            'bg_color' => $validated['bg_color'] ?: null,
            'status' => $validated['status'],
            'is_deleted' => 0,
        ];
        if (Schema::hasColumn('course_notice_blocks', 'institute_id')) {
            $payload['institute_id'] = $instituteId;
        }
        if (Schema::hasColumn('course_notice_blocks', 'text_color')) {
            $payload['text_color'] = $validated['text_color'] ?? 'gold';
        }

        try {
            CourseNoticeBlock::create($payload);
        } catch (QueryException $e) {
            $sqlState = (string) ($e->errorInfo[0] ?? '');
            $driverCode = (string) ($e->errorInfo[1] ?? '');

            if ($sqlState === '23000' && $driverCode === '1062') {
                return back()->withErrors([
                    'block_position' => 'This block position is already used for the selected course.',
                ])->withInput();
            }

            throw $e;
        }

        return redirect()->route('admin.course-notice-blocks.index')->with('success', 'Notice block created successfully.');
    }

    public function edit(CourseNoticeBlock $courseNoticeBlock)
    {
        if (!Schema::hasTable('course_notice_blocks')) {
            return redirect()->route('admin.course-notice-blocks.index')
                ->with('error', 'Course notice blocks table is not available. Please run migrations.');
        }

        if ((int) ($courseNoticeBlock->is_deleted ?? 0) === 1) {
            abort(404);
        }

        $courses = Course::orderBy('title')->get(['id', 'title']);
        return view('admin.course-notice-blocks.edit', ['block' => $courseNoticeBlock, 'courses' => $courses]);
    }

    public function update(Request $request, CourseNoticeBlock $courseNoticeBlock)
    {
        if (!Schema::hasTable('course_notice_blocks')) {
            return redirect()->route('admin.course-notice-blocks.index')
                ->with('error', 'Course notice blocks table is not available. Please run migrations.');
        }

        if ((int) ($courseNoticeBlock->is_deleted ?? 0) === 1) {
            abort(404);
        }

        $user = Auth::user();
        $adminId = (int) ($user?->id ?? 0);
        $instituteId = (int) ($user?->institute_id ?? 0);
        if ($instituteId <= 0) {
            abort(403);
        }

        $this->syncLegacyInstituteIds($adminId, $instituteId);

        $validated = $request->validate([
            'course_id' => ['required', 'integer', Rule::exists('courses', 'id')],
            'block_position' => ['required', 'integer', 'in:1,2,3,4'],
            'title' => ['required', 'string', 'max:60'],
            'short_description' => ['required', 'string', 'max:200'],
            'bg_color' => ['nullable', 'string', 'max:20'],
            'text_color' => ['nullable', Rule::in(['gold', 'red', 'green', 'blue'])],
            'status' => ['required', Rule::in(['active', 'inactive'])],
        ]);

        $course = Course::findOrFail((int) $validated['course_id']);
        $position = (int) $validated['block_position'];
        $isActive = ((string) $validated['status']) === 'active';

        $duplicateExists = CourseNoticeBlock::query()
            ->where('admin_id', $adminId)
            ->where('course_id', (int) $course->id)
            ->where('block_position', $position)
            ->where('is_deleted', 0)
            ->where('id', '!=', (int) $courseNoticeBlock->id)
            ->exists();

        if ($duplicateExists) {
            return back()->withErrors([
                'block_position' => 'This block position is already used for the selected course.',
            ])->withInput();
        }

        if ($isActive) {
            $activeCount = CourseNoticeBlock::query()
                ->where('admin_id', $adminId)
                ->where('course_id', (int) $course->id)
                ->where('status', 'active')
                ->where('is_deleted', 0)
                ->where('id', '!=', (int) $courseNoticeBlock->id)
                ->count();

            if ($activeCount >= 4) {
                return back()->withErrors([
                    'status' => 'Maximum 4 active notice blocks are allowed per course.',
                ])->withInput();
            }
        }

        $payload = [
            'admin_id' => $adminId,
            'course_id' => (int) $course->id,
            'block_position' => $position,
            'title' => $validated['title'],
            'short_description' => $validated['short_description'],
            'bg_color' => $validated['bg_color'] ?: null,
            'status' => $validated['status'],
        ];
        if (Schema::hasColumn('course_notice_blocks', 'institute_id')) {
            $payload['institute_id'] = $instituteId;
        }
        if (Schema::hasColumn('course_notice_blocks', 'text_color')) {
            $payload['text_color'] = $validated['text_color'] ?? 'gold';
        }

        try {
            $courseNoticeBlock->update($payload);
        } catch (QueryException $e) {
            $sqlState = (string) ($e->errorInfo[0] ?? '');
            $driverCode = (string) ($e->errorInfo[1] ?? '');

            if ($sqlState === '23000' && $driverCode === '1062') {
                return back()->withErrors([
                    'block_position' => 'This block position is already used for the selected course.',
                ])->withInput();
            }

            throw $e;
        }

        return redirect()->route('admin.course-notice-blocks.index')->with('success', 'Notice block updated successfully.');
    }

    public function destroy(CourseNoticeBlock $courseNoticeBlock)
    {
        if (!Schema::hasTable('course_notice_blocks')) {
            return redirect()->route('admin.course-notice-blocks.index')
                ->with('error', 'Course notice blocks table is not available. Please run migrations.');
        }

        if ((int) ($courseNoticeBlock->is_deleted ?? 0) === 1) {
            return redirect()->route('admin.course-notice-blocks.index');
        }

        $courseNoticeBlock->update(['is_deleted' => 1]);
        return redirect()->route('admin.course-notice-blocks.index')->with('success', 'Notice block deleted successfully.');
    }

    private function syncLegacyInstituteIds(int $adminId, int $instituteId): void
    {
        if ($adminId <= 0 || $instituteId <= 0) {
            return;
        }

        if (!Schema::hasColumn('course_notice_blocks', 'institute_id')) {
            return;
        }

        CourseNoticeBlock::withoutGlobalScopes()
            ->where('admin_id', $adminId)
            ->whereNull('institute_id')
            ->update(['institute_id' => $instituteId]);
    }
}
