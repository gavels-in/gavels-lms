<?php

namespace App\Jobs;

use App\Models\AIChatSession;
use App\Models\AIChatMessage;
use App\Services\AIService;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Log;
use Exception;

class ProcessAIChat implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    protected int $sessionId;
    protected string $prompt;

    /**
     * Create a new job instance.
     */
    public function __construct(int $sessionId, string $prompt)
    {
        $this->sessionId = $sessionId;
        $this->prompt = $prompt;
    }

    /**
     * Execute the job.
     */
    public function handle(AIService $aiService): void
    {
        $startTime = microtime(true);

        try {
            $session = AIChatSession::find($this->sessionId);
            if (!$session) {
                Log::warning('AI Chat Attempted for non-existent session.', ['session_id' => $this->sessionId]);
                return;
            }

            // Generate AI response
            $aiResponse = $aiService->generate($this->prompt);

            $duration = microtime(true) - $startTime;

            if (!$aiResponse['success']) {
                Log::error('AI Service Error (Military-Grade Log): ' . ($aiResponse['error'] ?? 'Unknown'), [
                    'session_id' => $session->id,
                    'duration' => $duration . 's'
                ]);
                throw new Exception($aiResponse['error'] ?? 'AI Generation failed');
            }

            // Save assistant message
            AIChatMessage::create([
                'session_id' => $session->id,
                'sender_type' => 'assistant',
                'sender_id' => null,
                'message' => $aiResponse['message'],
            ]);

            $session->increment('total_messages');

            Log::info('AI Response Processed Successfully', [
                'session_id' => $session->id,
                'duration' => $duration . 's'
            ]);

        }
        catch (Exception $e) {
            Log::critical('AI Chat Critical Failure', [
                'session_id' => $this->sessionId,
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString()
            ]);

            AIChatMessage::create([
                'session_id' => $this->sessionId,
                'sender_type' => 'assistant',
                'sender_id' => null,
                'message' => 'System stability notice: I encountered an unexpected error. The administration has been notified.',
            ]);
        }
    }
}
