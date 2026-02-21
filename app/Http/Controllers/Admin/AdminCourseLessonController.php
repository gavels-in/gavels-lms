<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Course;
use App\Models\CourseLesson;
use App\Models\CourseSection;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;

class AdminCourseLessonController extends Controller
{
    public function index(Course $course, CourseSection $courseSection)
    {
        if ((int) $courseSection->course_id !== (int) $course->id) {
            abort(404);
        }

        $lessons = CourseLesson::where('course_id', $course->id)
            ->where('course_section_id', $courseSection->id)
            ->orderBy('sort_order')
            ->get();

        return view('admin.courses.lessons.index', ['course' => $course, 'section' => $courseSection, 'lessons' => $lessons]);
    }

    public function create(Course $course, CourseSection $courseSection)
    {
        if ((int) $courseSection->course_id !== (int) $course->id) {
            abort(404);
        }

        return view('admin.courses.lessons.create', ['course' => $course, 'section' => $courseSection]);
    }

    public function store(Request $request, Course $course, CourseSection $courseSection)
    {
        if ((int) $courseSection->course_id !== (int) $course->id) {
            abort(404);
        }

        $validated = $request->validate([
            'title' => ['required', 'string', 'max:255'],
            'type' => ['required', 'in:video'],
            'youtube_url' => ['required', 'string', 'max:2048'],
            'duration' => ['nullable', 'integer', 'min:1'],
            'publish_at' => ['nullable', 'date'],
            'status' => ['required', 'in:draft,published'],
            'sort_order' => ['required', 'integer'],
            'is_free' => ['nullable', 'boolean'],
        ]);

        $youtubeUrl = trim((string) ($validated['youtube_url'] ?? ''));
        $videoId = $this->extractYoutubeVideoId($youtubeUrl);
        $durationSeconds = $videoId ? $this->fetchYoutubeDurationSeconds($videoId) : null;
        $duration = $durationSeconds ?? (array_key_exists('duration', $validated) ? (int) $validated['duration'] : null);

        $publishAt = $validated['publish_at'] ?? null;

        $createData = [
            'course_id' => $course->id,
            'course_section_id' => $courseSection->id,
            'title' => $validated['title'],
            'type' => $validated['type'],
            'youtube_url' => $youtubeUrl,
            'duration' => $duration,
            'youtube_video_id' => $videoId,
            'video_duration_seconds' => $durationSeconds,
            'publish_at' => $publishAt,
            'status' => $validated['status'],
            'sort_order' => (int) $validated['sort_order'],
            'is_free' => (bool) ($validated['is_free'] ?? false),
        ];

        CourseLesson::create($createData);

        return redirect()
            ->route('admin.courses.sections.lessons.index', [$course, $courseSection])
            ->with('success', 'Lesson created successfully.');
    }

    public function storePdfQuick(Request $request, Course $course, CourseSection $courseSection)
    {
        if ((int) $courseSection->course_id !== (int) $course->id) {
            abort(404);
        }

        $validated = $request->validate([
            'title' => ['nullable', 'string', 'max:255'],
            'pdf_file' => ['required', 'file', 'mimes:pdf', 'max:10240'],
            'allow_download' => ['required', 'in:0,1'],
            'sort_order' => ['nullable', 'integer', 'min:0'],
            'publish_at' => ['nullable', 'date'],
        ]);

        $file = $request->file('pdf_file');
        $dir = 'course-lesson-pdfs/course_' . $course->id . '/section_' . $courseSection->id;
        $name = time() . '_lesson.pdf';
        $path = $file->storeAs($dir, $name, 'local');

        $title = trim((string) ($validated['title'] ?? ''));
        if ($title === '') {
            $title = $file->getClientOriginalName();
        }

        $nextOrder = CourseLesson::where('course_id', $course->id)
            ->where('course_section_id', $courseSection->id)
            ->max('sort_order');
        $nextOrder = is_numeric($nextOrder) ? ((int) $nextOrder + 1) : 0;

        $sortOrder = array_key_exists('sort_order', $validated) && $validated['sort_order'] !== null
            ? (int) $validated['sort_order']
            : $nextOrder;

        CourseLesson::create([
            'course_id' => $course->id,
            'course_section_id' => $courseSection->id,
            'title' => $title,
            'type' => 'pdf',
            'youtube_url' => '',
            'content_url' => $path,
            'publish_at' => $validated['publish_at'] ?? now(),
            'status' => 'published',
            'sort_order' => $sortOrder,
            'is_free' => false,
            'allow_download' => ((string) $validated['allow_download']) === '1',
        ]);

        return redirect()
            ->route('admin.courses.sections.index', $course)
            ->with('success', 'PDF uploaded successfully.');
    }

    public function edit(Course $course, CourseSection $courseSection, CourseLesson $courseLesson)
    {
        if (
            (int) $courseSection->course_id !== (int) $course->id
            || (int) $courseLesson->course_id !== (int) $course->id
            || (int) $courseLesson->course_section_id !== (int) $courseSection->id
        ) {
            abort(404);
        }

        return view('admin.courses.lessons.edit', ['course' => $course, 'section' => $courseSection, 'lesson' => $courseLesson]);
    }

    public function update(Request $request, Course $course, CourseSection $courseSection, CourseLesson $courseLesson)
    {
        if (
            (int) $courseSection->course_id !== (int) $course->id
            || (int) $courseLesson->course_id !== (int) $course->id
            || (int) $courseLesson->course_section_id !== (int) $courseSection->id
        ) {
            abort(404);
        }

        $validated = $request->validate([
            'title' => ['required', 'string', 'max:255'],
            'type' => ['required', 'in:video'],
            'youtube_url' => ['required', 'string', 'max:2048'],
            'duration' => ['nullable', 'integer', 'min:1'],
            'publish_at' => ['nullable', 'date'],
            'status' => ['required', 'in:draft,published'],
            'sort_order' => ['required', 'integer'],
            'is_free' => ['nullable', 'boolean'],
        ]);

        $youtubeUrl = trim((string) ($validated['youtube_url'] ?? ''));
        $videoId = $this->extractYoutubeVideoId($youtubeUrl);
        $durationSeconds = $videoId ? $this->fetchYoutubeDurationSeconds($videoId) : null;
        $duration = $durationSeconds
            ?? (array_key_exists('duration', $validated) && $validated['duration'] !== null ? (int) $validated['duration'] : null)
            ?? ($courseLesson->duration !== null ? (int) $courseLesson->duration : null);

        $publishAt = $validated['publish_at'] ?? null;

        $courseLesson->update([
            'title' => $validated['title'],
            'type' => $validated['type'],
            'youtube_url' => $youtubeUrl,
            'duration' => $duration,
            'youtube_video_id' => $videoId,
            'video_duration_seconds' => $durationSeconds,
            'publish_at' => $publishAt,
            'status' => $validated['status'],
            'sort_order' => (int) $validated['sort_order'],
            'is_free' => (bool) ($validated['is_free'] ?? false),
        ]);

        return redirect()
            ->route('admin.courses.sections.lessons.index', [$course, $courseSection])
            ->with('success', 'Lesson updated successfully.');
    }

    private function extractYoutubeVideoId(string $url): ?string
    {
        $url = trim($url);
        if ($url === '') {
            return null;
        }

        if (preg_match('/^[a-zA-Z0-9_-]{11}$/', $url)) {
            return $url;
        }

        $parts = parse_url($url);
        if (!is_array($parts)) {
            return null;
        }

        $host = strtolower((string) ($parts['host'] ?? ''));
        $path = (string) ($parts['path'] ?? '');

        parse_str((string) ($parts['query'] ?? ''), $query);
        if (isset($query['v']) && is_string($query['v']) && preg_match('/^[a-zA-Z0-9_-]{11}$/', $query['v'])) {
            return $query['v'];
        }

        if (str_contains($host, 'youtu.be')) {
            $id = ltrim($path, '/');
            if (preg_match('/^[a-zA-Z0-9_-]{11}$/', $id)) {
                return $id;
            }
        }

        if (str_contains($host, 'youtube.com')) {
            if (preg_match('#/shorts/([a-zA-Z0-9_-]{11})#', $path, $m)) {
                return $m[1];
            }
            if (preg_match('#/embed/([a-zA-Z0-9_-]{11})#', $path, $m)) {
                return $m[1];
            }
        }

        return null;
    }

    private function fetchYoutubeDurationSeconds(string $videoId): ?int
    {
        $apiKey = env('YOUTUBE_API_KEY');
        if (!$apiKey) {
            return null;
        }

        try {
            $resp = Http::timeout(10)->get('https://www.googleapis.com/youtube/v3/videos', [
                'part' => 'contentDetails',
                'id' => $videoId,
                'key' => $apiKey,
            ]);

            if (!$resp->ok()) {
                return null;
            }

            $json = $resp->json();
            $iso = $json['items'][0]['contentDetails']['duration'] ?? null;
            if (!is_string($iso) || $iso === '') {
                return null;
            }

            return $this->iso8601DurationToSeconds($iso);
        } catch (\Throwable $e) {
            return null;
        }
    }

    private function iso8601DurationToSeconds(string $iso): ?int
    {
        if (!preg_match('/^PT(?:(\d+)H)?(?:(\d+)M)?(?:(\d+)S)?$/', $iso, $m)) {
            return null;
        }

        $h = isset($m[1]) && $m[1] !== '' ? (int) $m[1] : 0;
        $min = isset($m[2]) && $m[2] !== '' ? (int) $m[2] : 0;
        $s = isset($m[3]) && $m[3] !== '' ? (int) $m[3] : 0;
        $seconds = ($h * 3600) + ($min * 60) + $s;
        if ($seconds <= 0) {
            return null;
        }

        return $seconds;
    }

    public function destroy(Course $course, CourseSection $courseSection, CourseLesson $courseLesson)
    {
        if (
            (int) $courseSection->course_id !== (int) $course->id
            || (int) $courseLesson->course_id !== (int) $course->id
            || (int) $courseLesson->course_section_id !== (int) $courseSection->id
        ) {
            abort(404);
        }

        if (($courseLesson->type ?? null) === 'pdf' && $courseLesson->content_url && Storage::disk('local')->exists($courseLesson->content_url)) {
            Storage::disk('local')->delete($courseLesson->content_url);
        }

        $courseLesson->delete();

        return redirect()
            ->route('admin.courses.sections.lessons.index', [$course, $courseSection])
            ->with('success', 'Lesson deleted successfully.');
    }
}
