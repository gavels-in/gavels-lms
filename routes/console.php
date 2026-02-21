<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Schedule;
use Illuminate\Support\Facades\Schema;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

Artisan::command('students:backfill-institute
    {--chunk=500 : Chunk size}
    {--dry-run : Do not write updates}
', function () {
    $chunk = max(1, (int) $this->option('chunk'));
    $dryRun = (bool) $this->option('dry-run');

    $baseQuery = DB::table('users')
        ->where('role', 'student')
        ->whereNotNull('admin_id')
        ->where(function ($q) {
            $q->whereNull('institute_id')->orWhere('institute_id', 0);
        });

    $total = (clone $baseQuery)->count();
    $this->line('Dry run: ' . ($dryRun ? 'YES' : 'NO'));
    $this->line('Rows to process: ' . $total);

    $processed = 0;
    $updated = 0;
    $skipped = 0;

    $baseQuery
        ->orderBy('id')
        ->select(['id', 'admin_id'])
        ->chunkById($chunk, function ($rows) use ($dryRun, &$processed, &$updated, &$skipped) {
            foreach ($rows as $row) {
                $processed++;
                $studentId = (int) ($row->id ?? 0);
                $adminId = (int) ($row->admin_id ?? 0);
                if ($studentId <= 0 || $adminId <= 0) {
                    $skipped++;
                    continue;
                }

                $adminInstituteId = (int) (DB::table('users')->where('id', $adminId)->value('institute_id') ?? 0);
                if ($adminInstituteId <= 0) {
                    $skipped++;
                    continue;
                }

                if (!$dryRun) {
                    DB::table('users')
                        ->where('id', $studentId)
                        ->update(['institute_id' => $adminInstituteId]);
                }

                $updated++;
            }
        });

    $this->newLine();
    $this->info('Done');
    $this->line('Total processed: ' . $processed);
    $this->line('Updated: ' . $updated);
    $this->line('Skipped (missing admin/institute): ' . $skipped);

    return 0;
})->purpose('Backfill institute_id for students based on their admin_id (one-time tenant visibility fix)');

Artisan::command('youtube:backfill-durations
    {--table=lessons : Table name}
    {--url-column=youtube_url : Column that contains the YouTube URL}
    {--duration-column=video_duration_seconds : Column to overwrite with duration seconds}
    {--id-column=youtube_video_id : Optional column to store extracted YouTube video id}
    {--type-column=type : Optional type column}
    {--type-value=video : If type-column exists, only process rows matching this value}
    {--chunk=100 : Chunk size}
    {--sleep=0 : Sleep N ms between API calls}
    {--dry-run : Do not write updates}
', function () {
    $apiKey = env('YOUTUBE_API_KEY');
    if (!$apiKey) {
        $this->error('YOUTUBE_API_KEY is missing in .env');
        return 1;
    }

    $table = (string) $this->option('table');
    $urlColumn = (string) $this->option('url-column');
    $durationColumn = (string) $this->option('duration-column');
    $idColumn = (string) $this->option('id-column');
    $typeColumn = (string) $this->option('type-column');
    $typeValue = (string) $this->option('type-value');
    $chunk = max(1, (int) $this->option('chunk'));
    $sleepMs = max(0, (int) $this->option('sleep'));
    $dryRun = (bool) $this->option('dry-run');

    $extractYoutubeVideoId = function (string $url): ?string {
        $url = trim($url);
        if ($url === '') {
            return null;
        }

        if (preg_match('~(?:youtu\\.be/|youtube\\.com/(?:watch\\?v=|embed/|shorts/))([A-Za-z0-9_-]{11})~', $url, $m)) {
            return $m[1];
        }

        return null;
    };

    $iso8601DurationToSeconds = function (string $iso): ?int {
        if (!preg_match('/^PT(?:(\\d+)H)?(?:(\\d+)M)?(?:(\\d+)S)?$/', $iso, $m)) {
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
    };

    $fetchYoutubeDurationSeconds = function (string $videoId) use ($apiKey, $iso8601DurationToSeconds): ?int {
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

            return $iso8601DurationToSeconds($iso);
        } catch (\Throwable $e) {
            return null;
        }
    };

    $baseQuery = DB::table($table)
        ->whereNotNull($urlColumn)
        ->where($urlColumn, '<>', '');

    try {
        $columns = [];
        try {
            $columns = DB::getSchemaBuilder()->getColumnListing($table);
        } catch (\Throwable $e) {
            $columns = [];
        }

        $hasTypeColumn = false;
        $hasTypeColumn = in_array($typeColumn, $columns, true);

        $hasIdColumn = $idColumn !== '' && in_array($idColumn, $columns, true);
        if (!$hasIdColumn) {
            $idColumn = '';
        }

        if ($hasTypeColumn) {
            $baseQuery->where($typeColumn, $typeValue);
        }

        $total = (clone $baseQuery)->count();
    } catch (\Throwable $e) {
        $this->error('Failed to build query. Check table/column names.');
        return 1;
    }

    $hasDurationColumn = $durationColumn !== '' && in_array($durationColumn, $columns, true);
    if (!$hasDurationColumn) {
        $durationColumn = '';
    }

    $this->line('Table: ' . $table);
    $this->line('URL column: ' . $urlColumn);
    $this->line('Duration column: ' . ($durationColumn !== '' ? $durationColumn : '(disabled)'));
    $this->line('Video id column: ' . ($idColumn !== '' ? $idColumn : '(disabled)'));
    $this->line('Dry run: ' . ($dryRun ? 'YES' : 'NO'));
    $this->line('Rows to process: ' . $total);

    $processed = 0;
    $updated = 0;
    $skipped = 0;

    $baseQuery
        ->orderBy('id')
        ->select(['id', $urlColumn])
        ->chunkById($chunk, function ($rows) use (
            $table,
            $urlColumn,
            $durationColumn,
            $idColumn,
            $sleepMs,
            $dryRun,
            &$processed,
            &$updated,
            &$skipped,
            $extractYoutubeVideoId,
            $fetchYoutubeDurationSeconds
        ) {
            foreach ($rows as $row) {
                $processed++;

                $url = (string) ($row->{$urlColumn} ?? '');
                $videoId = $extractYoutubeVideoId($url);
                if (!$videoId) {
                    $skipped++;
                    continue;
                }

                $seconds = $fetchYoutubeDurationSeconds($videoId);
                if ($seconds === null) {
                    $skipped++;
                    continue;
                }

                if (!$dryRun) {
                    if ($durationColumn === '') {
                        $skipped++;
                        continue;
                    }

                    $update = [
                        $durationColumn => $seconds,
                    ];

                    if ($idColumn !== '') {
                        $update[$idColumn] = $videoId;
                    }

                    try {
                        DB::table($table)->where('id', $row->id)->update($update);
                    } catch (\Throwable $e) {
                        $skipped++;
                        continue;
                    }
                }

                $updated++;

                if ($sleepMs > 0) {
                    usleep($sleepMs * 1000);
                }
            }
        });

    $this->newLine();
    $this->info('Done');
    $this->line('Total rows processed: ' . $processed);
    $this->line('Successfully updated: ' . $updated);
    $this->line('Skipped (invalid/private/deleted/errors): ' . $skipped);

    return 0;
})->purpose('Backfill YouTube video_duration_seconds using YouTube Data API v3 (admin one-time bulk fix)');

Artisan::command('computer:cleanup-demo
    {--student-id= : Target a specific student id}
    {--request-id=* : One or more computer request ids}
    {--dry-run : Preview counts without deleting}
', function () {
    $studentId = (int) ($this->option('student-id') ?? 0);
    $requestIds = collect((array) $this->option('request-id'))
        ->map(fn ($id) => (int) $id)
        ->filter(fn ($id) => $id > 0)
        ->unique()
        ->values();
    $dryRun = (bool) $this->option('dry-run');

    if ($studentId <= 0 && $requestIds->isEmpty()) {
        $this->error('Provide --student-id or at least one --request-id.');
        return 1;
    }

    $requestQuery = DB::table('computer_requests')->select(['id', 'student_id']);
    if ($studentId > 0) {
        $requestQuery->where('student_id', $studentId);
    }
    if ($requestIds->isNotEmpty()) {
        $requestQuery->whereIn('id', $requestIds->all());
    }

    $requestRows = $requestQuery->get();
    if ($requestRows->isEmpty()) {
        $this->warn('No matching computer requests found.');
        return 0;
    }

    $targetRequestIds = $requestRows->pluck('id')
        ->map(fn ($id) => (int) $id)
        ->filter(fn ($id) => $id > 0)
        ->values();
    $targetStudentIds = $requestRows->pluck('student_id')
        ->map(fn ($id) => (int) $id)
        ->filter(fn ($id) => $id > 0)
        ->unique()
        ->values();

    $targetInstallmentIds = DB::table('computer_installments')
        ->whereIn('request_id', $targetRequestIds->all())
        ->pluck('id')
        ->map(fn ($id) => (int) $id)
        ->filter(fn ($id) => $id > 0)
        ->values();

    $paymentItemQuery = DB::table('payment_items')->where(function ($q) use ($targetInstallmentIds, $targetRequestIds) {
        if ($targetInstallmentIds->isNotEmpty()) {
            $q->orWhere(function ($sub) use ($targetInstallmentIds) {
                $sub->where('type', 'computer')->whereIn('reference_id', $targetInstallmentIds->all());
            });
        }

        $q->orWhere(function ($sub) use ($targetRequestIds) {
            $sub->where('type', 'refund')->whereIn('reference_id', $targetRequestIds->all());
        });
    });

    $matchedPaymentItemIds = $paymentItemQuery->pluck('id')
        ->map(fn ($id) => (int) $id)
        ->filter(fn ($id) => $id > 0)
        ->values();

    $matchedPaymentIds = collect();
    if ($matchedPaymentItemIds->isNotEmpty()) {
        $matchedPaymentIds = DB::table('payment_items')
            ->whereIn('id', $matchedPaymentItemIds->all())
            ->pluck('payment_id')
            ->map(fn ($id) => (int) $id)
            ->filter(fn ($id) => $id > 0)
            ->unique()
            ->values();
    }

    $statusLogCount = (int) DB::table('computer_request_status_logs')
        ->whereIn('computer_request_id', $targetRequestIds->all())
        ->count();

    $this->line('Dry run: ' . ($dryRun ? 'YES' : 'NO'));
    $this->line('Target students: ' . $targetStudentIds->implode(', '));
    $this->line('Target requests: ' . $targetRequestIds->count());
    $this->line('Target installments: ' . $targetInstallmentIds->count());
    $this->line('Matched payment_items: ' . $matchedPaymentItemIds->count());
    $this->line('Matched payments (linked): ' . $matchedPaymentIds->count());
    $this->line('Matched status logs: ' . $statusLogCount);

    if ($dryRun) {
        return 0;
    }

    $deletedPaymentItems = 0;
    $deletedStatusLogs = 0;
    $deletedInstallments = 0;
    $deletedRequests = 0;
    $deletedOrphanPayments = 0;

    DB::transaction(function () use (
        $targetRequestIds,
        $targetInstallmentIds,
        &$deletedPaymentItems,
        &$deletedStatusLogs,
        &$deletedInstallments,
        &$deletedRequests,
        &$deletedOrphanPayments,
        $targetStudentIds
    ) {
        if ($targetInstallmentIds->isNotEmpty()) {
            $deletedPaymentItems += DB::table('payment_items')
                ->where('type', 'computer')
                ->whereIn('reference_id', $targetInstallmentIds->all())
                ->delete();
        }

        $deletedPaymentItems += DB::table('payment_items')
            ->where('type', 'refund')
            ->whereIn('reference_id', $targetRequestIds->all())
            ->delete();

        $deletedStatusLogs = DB::table('computer_request_status_logs')
            ->whereIn('computer_request_id', $targetRequestIds->all())
            ->delete();

        if ($targetInstallmentIds->isNotEmpty()) {
            $deletedInstallments = DB::table('computer_installments')
                ->whereIn('id', $targetInstallmentIds->all())
                ->delete();
        }

        $deletedRequests = DB::table('computer_requests')
            ->whereIn('id', $targetRequestIds->all())
            ->delete();

        if ($targetStudentIds->isNotEmpty()) {
            $orphanPaymentIds = DB::table('payments as p')
                ->leftJoin('payment_items as pi', 'pi.payment_id', '=', 'p.id')
                ->whereIn('p.user_id', $targetStudentIds->all())
                ->whereNull('pi.id')
                ->pluck('p.id')
                ->map(fn ($id) => (int) $id)
                ->filter(fn ($id) => $id > 0)
                ->unique()
                ->values();

            if ($orphanPaymentIds->isNotEmpty()) {
                $deletedOrphanPayments = DB::table('payments')
                    ->whereIn('id', $orphanPaymentIds->all())
                    ->delete();
            }
        }
    });

    $this->newLine();
    $this->info('Computer demo cleanup completed.');
    $this->line('Deleted payment_items: ' . $deletedPaymentItems);
    $this->line('Deleted status logs: ' . $deletedStatusLogs);
    $this->line('Deleted installments: ' . $deletedInstallments);
    $this->line('Deleted requests: ' . $deletedRequests);
    $this->line('Deleted orphan payments: ' . $deletedOrphanPayments);

    return 0;
})->purpose('Clean up computer-module demo data by student/request (safe transactional cleanup)');

Artisan::command('computer:forfeit-deposits', function () {
    $service = app(\App\Services\ComputerModule\ComputerRequestForfeitureService::class);
    $result = $service->run();

    $this->info('Computer forfeiture scan completed.');
    $this->line('Case 1 forfeited: ' . (int) ($result['case1'] ?? 0));
    $this->line('Case 2 forfeited: ' . (int) ($result['case2'] ?? 0));
    $this->line('Total forfeited: ' . (int) ($result['total'] ?? 0));

    return 0;
})->purpose('Auto-forfeit computer request deposits for expired return windows');

Artisan::command('payments:backfill-source
    {--dry-run : Preview updates without writing}
', function () {
    if (!Schema::hasTable('payments')) {
        $this->error('payments table does not exist.');
        return 1;
    }

    if (!Schema::hasColumn('payments', 'source')) {
        $this->error('payments.source column is missing. Run migrations first.');
        return 1;
    }

    $dryRun = (bool) $this->option('dry-run');
    $hasExamPaymentsTable = Schema::hasTable('exam_form_payments');
    $hasOrderColumns = Schema::hasColumn('payments', 'razorpay_order_id')
        && $hasExamPaymentsTable
        && Schema::hasColumn('exam_form_payments', 'razorpay_order_id');
    $hasPaymentColumns = Schema::hasColumn('payments', 'razorpay_payment_id')
        && $hasExamPaymentsTable
        && Schema::hasColumn('exam_form_payments', 'razorpay_payment_id');

    $examMatchCount = 0;
    if ($hasExamPaymentsTable && ($hasOrderColumns || $hasPaymentColumns)) {
        $examMatchCount = (int) DB::table('payments as p')
            ->join('exam_form_payments as efp', function ($join) use ($hasOrderColumns, $hasPaymentColumns) {
                if ($hasOrderColumns) {
                    $join->on('efp.razorpay_order_id', '=', 'p.razorpay_order_id');
                }

                if ($hasPaymentColumns) {
                    if ($hasOrderColumns) {
                        $join->orOn('efp.razorpay_payment_id', '=', 'p.razorpay_payment_id');
                    } else {
                        $join->on('efp.razorpay_payment_id', '=', 'p.razorpay_payment_id');
                    }
                }
            })
            ->whereNull('p.source')
            ->distinct()
            ->count('p.id');
    }

    $razorpayCount = (int) DB::table('payments')
        ->whereNull('source')
        ->whereNotNull('razorpay_payment_id')
        ->where('razorpay_payment_id', '!=', '')
        ->count();

    $manualCount = (int) DB::table('payments')
        ->whereNull('source')
        ->where(function ($query) {
            $query->whereNull('razorpay_payment_id')
                ->orWhere('razorpay_payment_id', '');
        })
        ->whereNotNull('admin_id')
        ->count();

    $systemCount = (int) DB::table('payments')
        ->whereNull('source')
        ->where(function ($query) {
            $query->whereNull('razorpay_payment_id')
                ->orWhere('razorpay_payment_id', '');
        })
        ->whereNull('admin_id')
        ->count();

    $this->line('Dry run: ' . ($dryRun ? 'YES' : 'NO'));
    $this->line('Pending source=null rows (exam match candidates): ' . $examMatchCount);
    $this->line('Pending source=null rows (razorpay): ' . $razorpayCount);
    $this->line('Pending source=null rows (manual): ' . $manualCount);
    $this->line('Pending source=null rows (system): ' . $systemCount);

    if ($dryRun) {
        return 0;
    }

    DB::transaction(function () use ($hasExamPaymentsTable, $hasOrderColumns, $hasPaymentColumns): void {
        if ($hasExamPaymentsTable && ($hasOrderColumns || $hasPaymentColumns)) {
            $examCondition = [];
            if ($hasOrderColumns) {
                $examCondition[] = "(p.razorpay_order_id IS NOT NULL AND p.razorpay_order_id <> '' AND efp.razorpay_order_id = p.razorpay_order_id)";
            }
            if ($hasPaymentColumns) {
                $examCondition[] = "(p.razorpay_payment_id IS NOT NULL AND p.razorpay_payment_id <> '' AND efp.razorpay_payment_id = p.razorpay_payment_id)";
            }

            if (!empty($examCondition)) {
                DB::statement(
                    'UPDATE payments p ' .
                    'INNER JOIN exam_form_payments efp ON (' . implode(' OR ', $examCondition) . ') ' .
                    "SET p.source = 'exam' " .
                    'WHERE p.source IS NULL'
                );
            }
        }

        DB::statement("UPDATE payments SET source = 'razorpay' WHERE source IS NULL AND razorpay_payment_id IS NOT NULL AND razorpay_payment_id <> ''");
        DB::statement("UPDATE payments SET source = 'manual' WHERE source IS NULL AND (razorpay_payment_id IS NULL OR razorpay_payment_id = '') AND admin_id IS NOT NULL");
        DB::statement("UPDATE payments SET source = 'system' WHERE source IS NULL");
    });

    $this->newLine();
    $this->info('Backfill completed (no deletes, no flow changes).');
    $this->line('payments.source = razorpay: ' . (int) DB::table('payments')->where('source', 'razorpay')->count());
    $this->line('payments.source = manual: ' . (int) DB::table('payments')->where('source', 'manual')->count());
    $this->line('payments.source = exam: ' . (int) DB::table('payments')->where('source', 'exam')->count());
    $this->line('payments.source = system: ' . (int) DB::table('payments')->where('source', 'system')->count());
    $this->line('payments.source is NULL: ' . (int) DB::table('payments')->whereNull('source')->count());

    return 0;
})->purpose('Backfill nullable payments.source for reporting (razorpay/manual/exam/system) without changing payment flows');

Schedule::command('computer:forfeit-deposits')->dailyAt('01:00')->withoutOverlapping();
