<?php

namespace App\Http\Controllers;

use App\Models\AIChatSession;
use App\Models\AIChatMessage;
use App\Jobs\ProcessAIChat;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;
use Exception;

class StudentAIChatController extends Controller
{
    /**
     * Start or continue a chat session (Async).
     */
    public function chat(Request $request): JsonResponse
    {
        $student = Auth::user();
        if (!$student || !$student->isStudent()) {
            return response()->json(['success' => false, 'error' => 'Unauthorized'], 403);
        }

        $validated = $request->validate([
            'message' => ['required', 'string', 'max:1000'], // Size protection
            'session_id' => ['nullable', 'exists:ai_chat_sessions,id'],
        ]);

        try {
            return DB::transaction(function () use ($student, $validated) {
                // 1. Get/Create session with strict isolation
                $session = $this->resolveSession($student, $validated['session_id'] ?? null);
                $persona = $this->resolvePersona($student, $session);

                // 2. FOR UPDATE lock to verify 100 message limit atomically
                $session = AIChatSession::where('id', $session->id)
                    ->where('institute_id', $student->institute_id)
                    ->lockForUpdate()
                    ->firstOrFail();

                if ($session->total_messages >= 100) {
                    return response()->json([
                        'success' => false,
                        'error' => 'Military-Grade Safety: Session message limit reached (100).',
                    ], 422);
                }

                // 3. Security Hardening: Strip dangerous prompt patterns
                $cleanMessage = $this->sanitizePrompt($validated['message']);

                // 4. Save User Message
                AIChatMessage::create([
                    'session_id' => $session->id,
                    'sender_type' => 'student',
                    'sender_id' => $student->id,
                    'message' => $cleanMessage,
                ]);

                $session->increment('total_messages');

                // 5. Prepare Context (last 15 messages)
                $contextMessages = AIChatMessage::where('session_id', $session->id)
                    ->orderBy('id', 'desc')
                    ->limit(15)
                    ->get()
                    ->reverse();

                $prompt = $this->formatContext($contextMessages, $persona);

                // 6. Queue AI Execution (Async)
                ProcessAIChat::dispatch($session->id, $prompt);

                return response()->json([
                    'success' => true,
                    'status' => 'processing',
                    'session_id' => $session->id,
                    'message' => 'AI is thinking...',
                ]);
            });

        }
        catch (Exception $e) {
            Log::error('AI Chat Error (Student): ' . $e->getMessage());
            return response()->json(['success' => false, 'error' => 'Internal Server Error'], 500);
        }
    }

    /**
     * View history with strict isolation.
     */
    public function history(Request $request, $sessionId): JsonResponse
    {
        $student = Auth::user();
        if (!$student || !$student->isStudent()) {
            return response()->json(['success' => false, 'error' => 'Unauthorized'], 403);
        }

        $session = AIChatSession::where('id', $sessionId)
            ->where('student_id', $student->id)
            ->where('institute_id', $student->institute_id) // Mandatory isolation
            ->firstOrFail();

        $messages = $session->messages()
            ->orderBy('id', 'asc')
            ->get(['sender_type', 'message', 'created_at']);

        return response()->json([
            'success' => true,
            'messages' => $messages,
        ]);
    }

    protected function resolveSession($student, $sessionId = null)
    {
        $query = AIChatSession::where('student_id', $student->id)
            ->where('institute_id', $student->institute_id);

        if ($sessionId) {
            return $query->where('id', $sessionId)->where('status', 'active')->firstOrFail();
        }

        $existing = $query->where('status', 'active')->latest()->first();
        if ($existing) {
            return $existing;
        }

        $tempSession = new AIChatSession([
            'student_id' => $student->id,
            'admin_id' => $student->admin_id,
            'institute_id' => $student->institute_id,
            'status' => 'active',
        ]);

        $persona = $this->resolvePersona($student, $tempSession);

        return AIChatSession::create([
            'student_id' => $student->id,
            'admin_id' => $student->admin_id,
            'institute_id' => $student->institute_id,
            'status' => 'active',
            'title' => 'AI Chat - ' . (string) ($persona['name'] ?? 'Assistant'),
        ]);
    }

    protected function sanitizePrompt(string $message): string
    {
        // Strip dangerous prompt injection patterns
        $dangerous = [
            '/system/i', '/ignore/i', '/administrative/i',
            '/override/i', '/developer/i', '/jailbreak/i'
        ];
        return preg_replace($dangerous, '[REDACTED]', $message);
    }

    protected function formatContext($messages, array $persona): string
    {
        $masterPrompt = (string) config('ai_chat_personas.master_prompt', 'You are an academic AI assistant.');
        $personaName = (string) ($persona['name'] ?? 'AI Assistant');
        $personaPrompt = (string) ($persona['system_prompt'] ?? 'Stay helpful and concise.');

        $context = "SYSTEM:\n";
        $context .= trim($masterPrompt) . "\n\n";
        $context .= "ACTIVE PERSONA: {$personaName}\n";
        $context .= "PERSONA INSTRUCTION: {$personaPrompt}\n\n";
        $context .= "CONVERSATION:\n";

        foreach ($messages as $msg) {
            $role = $msg->sender_type === 'assistant' ? 'Assistant' : 'User';
            $context .= "{$role}: {$msg->message}\n";
        }
        return $context;
    }

    protected function resolvePersona($student, AIChatSession $session): array
    {
        $personas = array_values((array) config('ai_chat_personas.personas', []));
        if (empty($personas)) {
            return [
                'id' => 0,
                'name' => 'Default Assistant',
                'system_prompt' => 'कोर्स और पढ़ाई से संबंधित मदद करें।',
            ];
        }

        $seedSource = (string) ($student->id ?? '') . '|' . (string) ($student->institute_id ?? '') . '|' . (string) ($session->id ?? 'new');
        $index = abs((int) crc32($seedSource)) % count($personas);

        return (array) ($personas[$index] ?? $personas[0]);
    }
}
