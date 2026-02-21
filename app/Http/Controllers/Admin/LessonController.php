<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Course;
use App\Models\Lesson;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;

class LessonController extends Controller
{
    public function index(Course $course)
    {
        $lessons = $course->lessons()->orderBy('order')->get();
        return view('admin.lessons.index', compact('course', 'lessons'));
    }

    public function create(Course $course)
    {
        abort(404);
    }

    public function storePdfQuick(Request $request, Course $course)
    {
        $validated = $request->validate([
            'title' => ['nullable', 'string', 'max:255'],
            'pdf_file' => ['required', 'file', 'mimes:pdf', 'max:10240'],
            'allow_download' => ['required', 'in:0,1'],
            'order' => ['nullable', 'integer', 'min:0'],
        ]);

        $nextOrder = Lesson::where('course_id', $course->id)->max('order');
        $nextOrder = is_numeric($nextOrder) ? ((int) $nextOrder + 1) : 0;
        $order = array_key_exists('order', $validated) && $validated['order'] !== null
            ? (int) $validated['order']
            : $nextOrder;

        $file = $request->file('pdf_file');
        $dir = 'lesson-pdfs/course_' . $course->id;
        $name = time() . '_lesson.pdf';
        $path = $file->storeAs($dir, $name, 'local');

        $title = trim((string) ($validated['title'] ?? ''));
        if ($title === '') {
            $title = $file->getClientOriginalName();
        }

        Lesson::create([
            'course_id' => $course->id,
            'title' => $title,
            'type' => 'pdf',
            'content_type' => 'pdf',
            'content_url' => $path,
            'allow_download' => ((string) $validated['allow_download']) === '1',
            'order' => $order,
            'is_free' => false,
        ]);

        return redirect()
            ->route('admin.courses.sections.index', $course)
            ->with('success', 'PDF uploaded successfully.');
    }

    public function store(Request $request, Course $course)
    {
        $validated = $request->validate([
            'title' => ['required', 'string', 'max:255'],
            'type' => ['required', 'in:video,pdf'],
            'content_url' => ['nullable', 'string'],
            'pdf_file' => ['nullable', 'file', 'mimes:pdf', 'max:10240'],
            'youtube_url' => ['nullable', 'string', 'max:2048'],
            'order' => ['required', 'integer', 'min:0'],
            'is_free' => ['boolean'],
            'allow_download' => ['nullable', 'in:0,1'],
        ]);

        if (($validated['type'] ?? null) === 'pdf' && !$request->hasFile('pdf_file')) {
            return back()->withErrors(['pdf_file' => 'Please upload a PDF file.'])->withInput();
        }

        $youtubeUrl = null;
        if (($validated['type'] ?? null) === 'video') {
            $youtubeUrl = (string) ($validated['youtube_url'] ?? '');
            $youtubeUrl = trim($youtubeUrl);
            if ($youtubeUrl === '') {
                $youtubeUrl = (string) ($validated['content_url'] ?? '');
                $youtubeUrl = trim($youtubeUrl);
            }
            if ($youtubeUrl === '') {
                $youtubeUrl = null;
            }
        }

        $seconds = null;
        if (is_string($youtubeUrl) && $youtubeUrl !== '') {
            $videoId = $this->extractYoutubeVideoId($youtubeUrl);
            if ($videoId) {
                $seconds = $this->fetchYoutubeDurationSeconds($videoId);
            }
        }

        $lesson = new Lesson();
        $lesson->course_id = $course->id;
        $lesson->title = $validated['title'];
        $lesson->type = $validated['type'];
        $lesson->content_type = $validated['type'];
        $lesson->youtube_url = $youtubeUrl;
        $lesson->order = (int) $validated['order'];
        $lesson->is_free = $request->has('is_free');
        $lesson->allow_download = ((string) ($validated['allow_download'] ?? '1')) === '1';

        if (($validated['type'] ?? null) === 'pdf') {
            $file = $request->file('pdf_file');
            $dir = 'lesson-pdfs/course_' . $course->id;
            $name = time() . '_lesson.pdf';
            $path = $file->storeAs($dir, $name, 'local');
            $lesson->content_url = $path;
        } else {
            $lesson->content_url = (string) ($validated['content_url'] ?? '');
            $lesson->duration = $seconds;
        }

        $lesson->save();

        return redirect()->route('admin.courses.lessons.index', $course)
            ->with('success', 'Lesson created successfully.');
    }

    public function show(Lesson $lesson)
    {
        $lesson->load('course');
        return view('admin.lessons.show', compact('lesson'));
    }

    public function edit(Course $course, Lesson $lesson)
    {
        return view('admin.lessons.edit', compact('course', 'lesson'));
    }

    public function update(Request $request, Course $course, Lesson $lesson)
    {
        $validated = $request->validate([
            'title' => ['required', 'string', 'max:255'],
            'type' => ['required', 'in:video,pdf'],
            'content_url' => ['nullable', 'string'],
            'pdf_file' => ['nullable', 'file', 'mimes:pdf', 'max:10240'],
            'youtube_url' => ['nullable', 'string', 'max:2048'],
            'order' => ['required', 'integer', 'min:0'],
            'is_free' => ['boolean'],
            'allow_download' => ['nullable', 'in:0,1'],
        ]);

        if (($validated['type'] ?? null) === 'pdf') {
            if (!$request->hasFile('pdf_file') && (!is_string($lesson->content_url) || $lesson->content_url === '')) {
                return back()->withErrors(['pdf_file' => 'Please upload a PDF file.'])->withInput();
            }
        }

        $youtubeUrl = null;
        if (($validated['type'] ?? null) === 'video') {
            $youtubeUrl = (string) ($validated['youtube_url'] ?? $validated['content_url'] ?? '');
            $youtubeUrl = trim($youtubeUrl);
            if ($youtubeUrl === '') {
                $youtubeUrl = null;
            }
        }

        $durationSeconds = null;
        if (is_string($youtubeUrl) && $youtubeUrl !== '') {
            $videoId = $this->extractYoutubeVideoId($youtubeUrl);
            if ($videoId) {
                $durationSeconds = $this->fetchYoutubeDurationSeconds($videoId);
            }
        }

        $update = [
            'title' => $validated['title'],
            'type' => $validated['type'],
            'content_type' => $validated['type'],
            'youtube_url' => $youtubeUrl,
            'video_duration_seconds' => $durationSeconds,
            'order' => $validated['order'],
            'is_free' => $request->has('is_free'),
            'allow_download' => ((string) ($validated['allow_download'] ?? '1')) === '1',
        ];

        if (($validated['type'] ?? null) === 'pdf') {
            if ($request->hasFile('pdf_file')) {
                if ($lesson->content_url && Storage::disk('local')->exists($lesson->content_url)) {
                    Storage::disk('local')->delete($lesson->content_url);
                }
                $file = $request->file('pdf_file');
                $dir = 'lesson-pdfs/course_' . $course->id;
                $name = time() . '_lesson_' . $lesson->id . '.pdf';
                $update['content_url'] = $file->storeAs($dir, $name, 'local');
            }
        } else {
            // Switching away from PDF: remove stored file
            if (($lesson->type ?? null) === 'pdf' && $lesson->content_url && Storage::disk('local')->exists($lesson->content_url)) {
                Storage::disk('local')->delete($lesson->content_url);
            }
            $update['content_url'] = (string) ($validated['content_url'] ?? '');
        }

        $lesson->update($update);

        return redirect()->route('admin.courses.lessons.index', $course)
            ->with('success', 'Lesson updated successfully.');
    }

    public function destroy(Course $course, Lesson $lesson)
    {
        if (($lesson->type ?? null) === 'pdf' && $lesson->content_url && Storage::disk('local')->exists($lesson->content_url)) {
            Storage::disk('local')->delete($lesson->content_url);
        }
        $lesson->delete();
        return redirect()->route('admin.courses.lessons.index', $course)
            ->with('success', 'Lesson deleted successfully.');
    }

    private function extractYoutubeVideoId(string $url): ?string
    {
        $url = trim($url);
        if ($url === '') {
            return null;
        }

        if (preg_match('~(?:youtu\.be/|youtube\.com/(?:watch\?v=|embed/|shorts/))([A-Za-z0-9_-]{11})~', $url, $m)) {
            return $m[1];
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
}
