<?php

namespace App\Http\Controllers\Student;

use App\Http\Controllers\Controller;
use App\Models\Course;
use App\Models\CourseLesson;
use App\Models\CourseSection;
use App\Models\Enrollment;
use App\Models\CourseLessonProgress;
use App\Models\Lesson;
use App\Services\StudentVisibilityService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Schema;

class LessonController extends Controller
{
    public function __construct(private StudentVisibilityService $visibility)
    {
    }

    public function index(Course $course)
    {
        if ($course->status !== 'active') {
            abort(404);
        }

        $isEligible = $this->visibility->isCourseEligibleForUser((int) Auth::id(), (int) $course->id);

        $sections = $isEligible
            ? $this->visibility->visibleSectionsWithLessonsForCourse((int) $course->id)
            : collect();

        $this->hydrateDbDurations($sections);

        $enrollment = $isEligible
            ? Enrollment::where('user_id', Auth::id())->where('course_id', $course->id)->where('status', 'enrolled')->first()
            : null;

        return view('student.lessons.index', compact('course', 'sections', 'enrollment'));
    }

    private function hydrateDbDurations($sections): void
    {
        $lessons = $sections
            ->flatMap(fn ($s) => $s->lessons ?? [])
            ->filter(fn ($l) => strtolower((string) ($l->type ?? '')) === 'video');

        foreach ($lessons as $lesson) {
            $lesson->setAttribute('duration_label', $this->durationToMmSs($lesson->duration ?? null));
        }
    }

    private function durationToMmSs($duration): string
    {
        if ($duration === null || $duration === '' || !is_numeric($duration)) {
            return '--:--';
        }

        $seconds = (int) $duration;
        if ($seconds <= 0) {
            return '--:--';
        }

        $m = (int) floor($seconds / 60);
        $s = (int) ($seconds % 60);
        return str_pad((string) $m, 2, '0', STR_PAD_LEFT) . ':' . str_pad((string) $s, 2, '0', STR_PAD_LEFT);
    }

    public function showCourseLesson(Course $course, CourseLesson $courseLesson)
    {
        if ($course->status !== 'active') {
            abort(404);
        }

        if ((int) $courseLesson->course_id !== (int) $course->id) {
            abort(404);
        }

        if (!in_array($courseLesson->status, ['published', 'active'], true)) {
            abort(404);
        }

        if ($courseLesson->publish_at && $courseLesson->publish_at->gt(now())) {
            abort(404);
        }

        $this->tryHydrateYoutubeDuration($courseLesson);

        $progress = null;
        if (Auth::check()) {
            $userId = (int) Auth::id();
            try {
                $progress = CourseLessonProgress::firstOrNew([
                    'user_id' => $userId,
                    'course_lesson_id' => $courseLesson->id,
                ]);
                $progress->course_id = $course->id;
                if (!$progress->first_viewed_at) {
                    $progress->first_viewed_at = now();
                }
                $progress->last_viewed_at = now();
                $progress->save();
            } catch (\Throwable $e) {
                $progress = null;
            }
        }

        $user = auth()->user();

        // Free lessons are visible even without eligibility.
        if ($courseLesson->is_free) {
            return view('student.lessons.show', compact('course', 'courseLesson', 'progress'));
        }

        $isEligible = $this->visibility->isCourseEligibleForUser((int) Auth::id(), (int) $course->id);

        $enrollment = Enrollment::where('user_id', Auth::id())
            ->where('course_id', $course->id)
            ->first();

        $isEnrolled = $isEligible && $enrollment && $enrollment->status !== 'blocked';
        $hasAccess = $courseLesson->is_free || $isEnrolled;

        $courseLesson->setRelation('course', $course);

        if (($courseLesson->type ?? null) === 'video') {
            $courseLesson->setAttribute('content_url', $courseLesson->youtube_url);
        }

        if (!$hasAccess) {
            return view('student.lessons.locked', compact('lesson'));
        }

        return view('student.lessons.show', compact('course', 'courseLesson', 'progress'));
    }

    public function show(Lesson $lesson)
    {
        $lesson->load('course');

        if ($lesson->course->status !== 'active') {
            abort(404);
        }

        $isEligible = $this->visibility->isCourseEligibleForUser((int) Auth::id(), (int) $lesson->course_id);

        $enrollment = Enrollment::where('user_id', Auth::id())
            ->where('course_id', $lesson->course_id)
            ->first();

        $isEnrolled = $isEligible && $enrollment && ($enrollment->status ?? null) === 'enrolled';
        $hasAccess = (bool) $lesson->is_free || (bool) $isEnrolled;

        if (!$hasAccess) {
            return view('student.lessons.locked', compact('lesson'));
        }

        return view('student.lessons.show', compact('lesson'));
    }

    private function tryHydrateYoutubeDuration(CourseLesson $courseLesson): void
    {
        if (($courseLesson->type ?? null) !== 'video') {
            return;
        }

        if ($courseLesson->duration !== null && (int) $courseLesson->duration > 0) {
            return;
        }

        $apiKey = env('YOUTUBE_API_KEY');
        if (!$apiKey) {
            return;
        }

        $youtubeUrl = trim((string) ($courseLesson->youtube_url ?? ''));
        if ($youtubeUrl === '') {
            return;
        }

        $videoId = $this->extractYoutubeVideoId($youtubeUrl);
        if (!$videoId) {
            return;
        }

        $seconds = $this->fetchYoutubeDurationSeconds($videoId, $apiKey);
        if (!$seconds || $seconds < 1) {
            return;
        }

        try {
            $fill = ['duration' => $seconds];
            if (Schema::hasColumn('course_lessons', 'youtube_video_id')) {
                $fill['youtube_video_id'] = $videoId;
            }
            if (Schema::hasColumn('course_lessons', 'video_duration_seconds')) {
                $fill['video_duration_seconds'] = $seconds;
            }

            $courseLesson->forceFill($fill)->save();
        } catch (\Throwable $e) {
            // Do not block lesson view if save fails.
            Log::warning('YouTube duration save failed', [
                'course_lesson_id' => $courseLesson->id,
                'message' => $e->getMessage(),
            ]);
        }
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

    private function fetchYoutubeDurationSeconds(string $videoId, string $apiKey): ?int
    {
        try {
            $resp = Http::timeout(10)->get('https://www.googleapis.com/youtube/v3/videos', [
                'part' => 'contentDetails',
                'id' => $videoId,
                'key' => $apiKey,
            ]);

            if (!$resp->ok()) {
                Log::warning('YouTube duration fetch failed', [
                    'video_id' => $videoId,
                    'status' => $resp->status(),
                    'body' => $resp->body(),
                ]);
                return null;
            }

            $json = $resp->json();
            $iso = $json['items'][0]['contentDetails']['duration'] ?? null;
            if (!is_string($iso) || $iso === '') {
                Log::warning('YouTube duration missing in response', [
                    'video_id' => $videoId,
                    'json' => $json,
                ]);
                return null;
            }

            $seconds = $this->iso8601DurationToSeconds($iso);
            if (!$seconds) {
                Log::warning('YouTube duration parse failed', [
                    'video_id' => $videoId,
                    'iso' => $iso,
                ]);
            }

            return $seconds;
        } catch (\Throwable $e) {
            Log::warning('YouTube duration fetch exception', [
                'video_id' => $videoId,
                'message' => $e->getMessage(),
            ]);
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
