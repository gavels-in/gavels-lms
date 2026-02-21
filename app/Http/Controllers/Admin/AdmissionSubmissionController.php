<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AdmissionSubmission;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;

class AdmissionSubmissionController extends Controller
{
    private function detectMimeAndExtension(string $path): array
    {
        $mime = Storage::disk('public')->mimeType($path) ?: 'application/octet-stream';
        $ext = (string) pathinfo($path, PATHINFO_EXTENSION);

        $stream = Storage::disk('public')->readStream($path);
        if (is_resource($stream)) {
            $head = fread($stream, 16);
            fclose($stream);

            if (is_string($head) && strlen($head) >= 4) {
                if (str_starts_with($head, "\xFF\xD8\xFF")) {
                    $mime = 'image/jpeg';
                    $ext = $ext !== '' ? $ext : 'jpg';
                } elseif (str_starts_with($head, "\x89PNG")) {
                    $mime = 'image/png';
                    $ext = $ext !== '' ? $ext : 'png';
                } elseif (str_starts_with($head, 'GIF87a') || str_starts_with($head, 'GIF89a')) {
                    $mime = 'image/gif';
                    $ext = $ext !== '' ? $ext : 'gif';
                }
            }
        }

        return [$mime, $ext];
    }

    private function normalizePublicPath(string $path): string
    {
        $path = trim($path);
        $path = str_replace('\\', '/', $path);
        $path = ltrim($path, '/\\');

        if (str_starts_with($path, 'storage/')) {
            $path = substr($path, strlen('storage/'));
        }
        if (str_starts_with($path, 'public/')) {
            $path = substr($path, strlen('public/'));
        }

        return $path;
    }

    private function resolvePublicPath(string $path): ?string
    {
        $candidates = [
            $path,
            $this->normalizePublicPath($path),
        ];

        foreach ($candidates as $candidate) {
            if ($candidate !== '' && Storage::disk('public')->exists($candidate)) {
                return $candidate;
            }
        }

        return null;
    }

    public function index()
    {
        $submissions = AdmissionSubmission::query()
            ->with(['student', 'course'])
            ->orderByDesc('id')
            ->get();

        return view('admin.admission-submissions.index', compact('submissions'));
    }

    public function show(AdmissionSubmission $submission)
    {
        $submission->load(['student', 'course']);

        return view('admin.admission-submissions.show', compact('submission'));
    }

    public function document(AdmissionSubmission $submission, string $key)
    {
        $docs = $submission->documents ?? [];
        if (!is_array($docs) || !array_key_exists($key, $docs)) {
            abort(404);
        }

        $rawPath = $docs[$key];
        if (!is_string($rawPath) || $rawPath === '') {
            abort(404);
        }

        $path = $this->resolvePublicPath($rawPath);
        if (!$path) {
            abort(404);
        }

        [$mime, $ext] = $this->detectMimeAndExtension($path);
        if ($key === 'passport_photo' && !str_starts_with((string) $mime, 'image/')) {
            $mime = 'image/jpeg';
            $ext = $ext !== '' ? $ext : 'jpg';
        }
        $filename = $key . '_' . (int) $submission->id . ($ext !== '' ? ('.' . $ext) : '');

        return Storage::disk('public')->response($path, $filename, [
            'Content-Type' => $mime,
            'Content-Disposition' => 'inline; filename="' . $filename . '"',
            'Cache-Control' => 'private, max-age=0, no-cache, no-store, must-revalidate',
            'Pragma' => 'no-cache',
            'Expires' => '0',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }

    public function documentDownload(AdmissionSubmission $submission, string $key)
    {
        if ($key !== 'passport_photo') {
            abort(404);
        }

        $docs = $submission->documents ?? [];
        if (!is_array($docs) || !array_key_exists($key, $docs)) {
            abort(404);
        }

        $rawPath = $docs[$key];
        if (!is_string($rawPath) || $rawPath === '') {
            abort(404);
        }

        $path = $this->resolvePublicPath($rawPath);
        if (!$path) {
            abort(404);
        }

        [$mime, $ext] = $this->detectMimeAndExtension($path);
        $downloadName = 'passport_photo_' . (int) $submission->id . '.' . ($ext !== '' ? $ext : 'jpg');

        return Storage::disk('public')->download($path, $downloadName, [
            'Content-Type' => $mime,
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }

    public function approve(Request $request, AdmissionSubmission $submission)
    {
        $submission->status = 'Approved';
        $submission->save();

        return redirect()->route('admin.admission-submissions.show', $submission)->with('success', 'Admission form approved.');
    }

    public function reject(Request $request, AdmissionSubmission $submission)
    {
        $submission->status = 'Rejected';
        $submission->save();

        return redirect()->route('admin.admission-submissions.show', $submission)->with('success', 'Admission form rejected.');
    }

    public function destroy(AdmissionSubmission $submission)
    {
        try {
            $submission->delete();
        } catch (\Throwable $e) {
            return redirect()->route('admin.admission-submissions.show', $submission)
                ->with('error', 'Unable to delete admission form. It may be linked to other records.');
        }

        return redirect()->route('admin.admission-submissions.index')
            ->with('success', 'Admission form deleted successfully.');
    }
}
