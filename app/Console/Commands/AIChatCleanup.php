<?php

namespace App\Console\Commands;

use App\Models\AIChatSession;
use Illuminate\Console\Command;
use Carbon\Carbon;

class AIChatCleanup extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'aichat:cleanup';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Archive inactive AI chat sessions (>30 days) and delete old sessions (>90 days)';

    /**
     * Execute the console command.
     */
    public function handle(): int
    {
        $this->info('Starting AI Chat cleanup...');

        // 1. Archive inactive sessions (no update for 30 days)
        $archiveCount = AIChatSession::where('status', 'active')
            ->where('updated_at', '<', Carbon::now()->subDays(30))
            ->update(['status' => 'archived']);

        if ($archiveCount > 0) {
            $this->info("Archived {$archiveCount} inactive sessions.");
        }

        // 2. Hard delete sessions (older than 90 days)
        // We use forceDelete because soft deletes are enabled on the model.
        // This will also cascade delete messages if foreign keys are set to cascade.
        $deleteCount = AIChatSession::onlyTrashed()
            ->where('deleted_at', '<', Carbon::now()->subDays(90))
            ->orWhere(function ($query) {
            $query->where('status', 'archived')
                ->where('updated_at', '<', Carbon::now()->subDays(90));
        })
            ->forceDelete();

        if ($deleteCount > 0) {
            $this->info("Permanently deleted {$deleteCount} old sessions.");
        }

        $this->info('AI Chat cleanup completed.');

        return 0;
    }
}
