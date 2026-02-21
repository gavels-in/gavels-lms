<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\ExamSubmission;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

class MainExamSubmissionController extends Controller
{
    private function detectMimeAndExtension(string $diskName, string $path): array
    {
        $disk = Storage::disk($diskName);
        $mime = $disk->mimeType($path) ?: 'application/octet-stream';
        $ext = (string) pathinfo($path, PATHINFO_EXTENSION);

        $stream = $disk->readStream($path);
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

    public function index(Request $request)
    {
        $user = auth()->user();
        if (!$user || !method_exists($user, 'isAdmin') || !$user->isAdmin()) {
            abort(403);
        }

        $query = ExamSubmission::query()->with(['student:id,name,email', 'course:id,title', 'form:id,course_id,start_date,end_date']);

        if ($request->filled('status')) {
            $query->where('status', (string) $request->query('status'));
        }

        $submissions = $query->orderByDesc('id')->get();

        return view('admin.main-exam.submissions.index', compact('submissions'));
    }

    public function approve(ExamSubmission $examSubmission)
    {
        $this->ensureAdmin();

        $old = $examSubmission->toArray();

        DB::transaction(function () use ($examSubmission) {
            $examSubmission->update(['status' => 'approved']);
        });

        $examSubmission->refresh();
        AuditLog::logAction('main_exam_submission_approved', 'ExamSubmission', (int) $examSubmission->id, $old, $examSubmission->toArray());

        return back()->with('success', 'Submission approved.');
    }

    public function reject(Request $request, ExamSubmission $examSubmission)
    {
        $this->ensureAdmin();

        $old = $examSubmission->toArray();

        DB::transaction(function () use ($examSubmission) {
            $examSubmission->update([
                'status' => 'rejected',
                'credentials_released' => false,
            ]);
        });

        $examSubmission->refresh();
        AuditLog::logAction('main_exam_submission_rejected', 'ExamSubmission', (int) $examSubmission->id, $old, $examSubmission->toArray());

        return back()->with('success', 'Submission rejected.');
    }

    public function forceApprove(ExamSubmission $examSubmission)
    {
        $this->ensureAdmin();

        $old = $examSubmission->toArray();

        DB::transaction(function () use ($examSubmission) {
            $examSubmission->update(['status' => 'approved']);
        });

        $examSubmission->refresh();
        AuditLog::logAction('main_exam_submission_force_approved', 'ExamSubmission', (int) $examSubmission->id, $old, $examSubmission->toArray());

        return back()->with('success', 'Submission force approved.');
    }

    public function destroy(ExamSubmission $examSubmission)
    {
        $this->ensureAdmin();

        $old = $examSubmission->toArray();

        try {
            DB::transaction(function () use ($examSubmission) {
                $examSubmission->delete();
            });
        } catch (\Throwable $e) {
            return back()->with('error', 'Unable to delete submission. It may be linked to other records.');
        }

        AuditLog::logAction('main_exam_submission_deleted', 'ExamSubmission', (int) $examSubmission->id, $old, null);

        return back()->with('success', 'Submission deleted.');
    }

    public function uploadCredentials(Request $request)
    {
        $this->ensureAdmin();

        $validated = $request->validate([
            'csv' => ['required', 'file', 'mimes:csv,txt', 'max:10240'],
        ]);

        $path = $validated['csv']->getRealPath();
        if (!$path) {
            return back()->with('error', 'Invalid file');
        }

        $fh = fopen($path, 'r');
        if (!$fh) {
            return back()->with('error', 'Unable to read file');
        }

        $header = fgetcsv($fh);
        if (!is_array($header)) {
            fclose($fh);
            return back()->with('error', 'CSV header missing');
        }

        $map = [];
        foreach ($header as $idx => $name) {
            $map[$this->norm((string) $name)] = $idx;
        }

        $required = ['student_name', 'father_name', 'mother_name', 'exam_login_id', 'exam_login_password', 'exam_link'];
        foreach ($required as $key) {
            if (!array_key_exists($key, $map)) {
                fclose($fh);
                return back()->with('error', 'CSV missing column: ' . $key);
            }
        }

        $updated = 0;
        $skipped = 0;

        DB::transaction(function () use ($fh, $map, &$updated, &$skipped) {
            while (($row = fgetcsv($fh)) !== false) {
                $studentName = $this->norm((string) ($row[$map['student_name']] ?? ''));
                $fatherName = $this->norm((string) ($row[$map['father_name']] ?? ''));
                $motherName = $this->norm((string) ($row[$map['mother_name']] ?? ''));

                if ($studentName === '' || $fatherName === '' || $motherName === '') {
                    $skipped++;
                    continue;
                }

                $loginId = trim((string) ($row[$map['exam_login_id']] ?? ''));
                $passwordPlain = (string) ($row[$map['exam_login_password']] ?? '');
                $link = trim((string) ($row[$map['exam_link']] ?? ''));

                if ($loginId === '' || trim($passwordPlain) === '' || $link === '') {
                    $skipped++;
                    continue;
                }

                $query = ExamSubmission::query()->where('status', 'approved');

                if (\Illuminate\Support\Facades\Schema::hasColumn('exam_submissions', 'student_name_norm')) {
                    $query->where('student_name_norm', $studentName)
                        ->where('father_name_norm', $fatherName)
                        ->where('mother_name_norm', $motherName);
                } else {
                    $query->whereRaw('LOWER(TRIM(student_name)) = ?', [$studentName])
                        ->whereRaw('LOWER(TRIM(father_name)) = ?', [$fatherName])
                        ->whereRaw('LOWER(TRIM(mother_name)) = ?', [$motherName]);
                }

                $submission = $query->lockForUpdate()->first();

                if (!$submission) {
                    $skipped++;
                    continue;
                }

                $old = $submission->toArray();

                $submission->update([
                    'exam_login_id' => $loginId,
                    'exam_login_password' => Crypt::encryptString($passwordPlain),
                    'exam_link' => $link,
                    'credentials_released' => true,
                ]);

                $submission->refresh();
                AuditLog::logAction('main_exam_credentials_uploaded', 'ExamSubmission', (int) $submission->id, $old, $submission->toArray());
                $updated++;
            }
        });

        fclose($fh);

        return back()->with('success', "Credentials upload done. Updated {$updated}, skipped {$skipped}.");
    }

    public function signature(ExamSubmission $examSubmission)
    {
        $this->ensureAdmin();

        $location = $this->resolveSignatureLocation((string) ($examSubmission->signature_path ?? ''));
        if (!$location) {
            abort(404);
        }

        $disk = Storage::disk((string) $location['disk']);
        $path = (string) $location['path'];
        if (!$disk->exists($path)) {
            abort(404);
        }

        [$mime, $ext] = $this->detectMimeAndExtension((string) $location['disk'], $path);
        if (!str_starts_with((string) $mime, 'image/')) {
            $mime = 'image/png';
            $ext = $ext !== '' ? $ext : 'png';
        }
        $filename = 'signature-' . (int) $examSubmission->id . ($ext !== '' ? ('.' . $ext) : '');

        $this->clearOutputBuffers();

        return $disk->response($path, $filename, [
            'Content-Type' => $mime,
            'Content-Disposition' => 'inline; filename="' . $filename . '"',
            'Cache-Control' => 'private, max-age=0, no-cache, no-store, must-revalidate',
            'Pragma' => 'no-cache',
            'Expires' => '0',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }

    public function signatureDownload(ExamSubmission $examSubmission)
    {
        $this->ensureAdmin();

        $location = $this->resolveSignatureLocation((string) ($examSubmission->signature_path ?? ''));
        if (!$location) {
            abort(404);
        }

        $disk = Storage::disk((string) $location['disk']);
        $path = (string) $location['path'];
        if (!$disk->exists($path)) {
            abort(404);
        }

        [$mime, $ext] = $this->detectMimeAndExtension((string) $location['disk'], $path);
        $filename = 'signature-' . (int) $examSubmission->id . ($ext !== '' ? ('.' . $ext) : '');

        $this->clearOutputBuffers();

        return $disk->download($path, $filename, [
            'Content-Type' => $mime,
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }

    private function clearOutputBuffers(): void
    {
        while (ob_get_level() > 0) {
            ob_end_clean();
        }
    }

    private function ensureAdmin(): void
    {
        $user = auth()->user();
        if (!$user || !method_exists($user, 'isAdmin') || !$user->isAdmin()) {
            abort(403);
        }
    }

    private function norm(string $v): string
    {
        $v = strtolower(trim($v));
        $v = preg_replace('/\s+/', ' ', $v);
        return (string) $v;
    }

    private function resolveSignatureLocation(string $rawPath): ?array
    {
        $rawPath = rawurldecode(str_replace('\\', '/', trim($rawPath)));
        if ($rawPath === '') {
            return null;
        }

        $normalized = ltrim($rawPath, '/');
        $candidates = [$normalized];

        $urlPath = parse_url($rawPath, PHP_URL_PATH);
        if (is_string($urlPath) && $urlPath !== '') {
            $candidates[] = ltrim(str_replace('\\', '/', $urlPath), '/');
        }

        if (str_starts_with($normalized, 'storage/')) {
            $candidates[] = substr($normalized, 8);
        }
        if (str_starts_with($normalized, 'public/')) {
            $candidates[] = substr($normalized, 7);
        }

        foreach ([$normalized, (string) ($urlPath ?? '')] as $candidatePath) {
            $candidatePath = str_replace('\\', '/', $candidatePath);
            if ($candidatePath === '') {
                continue;
            }

            $storagePos = strpos($candidatePath, '/storage/');
            if ($storagePos !== false) {
                $candidates[] = substr($candidatePath, $storagePos + 9);
            }

            $publicDiskPos = strpos($candidatePath, 'storage/app/public/');
            if ($publicDiskPos !== false) {
                $candidates[] = substr($candidatePath, $publicDiskPos + strlen('storage/app/public/'));
            }

            $localDiskPos = strpos($candidatePath, 'storage/app/');
            if ($localDiskPos !== false) {
                $candidates[] = substr($candidatePath, $localDiskPos + strlen('storage/app/'));
            }
        }

        $seen = [];
        foreach ($candidates as $candidate) {
            $candidate = ltrim((string) $candidate, '/');
            if ($candidate === '' || isset($seen[$candidate])) {
                continue;
            }
            $seen[$candidate] = true;

            if (Storage::disk('public')->exists($candidate)) {
                return ['disk' => 'public', 'path' => $candidate];
            }
            if (Storage::disk('local')->exists($candidate)) {
                return ['disk' => 'local', 'path' => $candidate];
            }
        }

        return null;
    }
}
