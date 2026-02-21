<?php

namespace App\Http\Controllers;

use App\Models\AIChatSession;
use App\Models\AIChatMessage;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Auth;

class AdminAIChatController extends Controller
{
    /**
     * List all chat sessions with filters.
     */
    public function index(Request $request): JsonResponse
    {
        $admin = Auth::user();
        if (!$admin || !$admin->isAdmin()) {
            return response()->json(['success' => false, 'error' => 'Unauthorized'], 403);
        }

        $query = AIChatSession::query()
            ->with(['student:id,name', 'institute:id,name']);

        // Filter by institute (Admin can only see their own institute's sessions)
        $query->where('institute_id', $admin->institute_id);

        if ($request->has('student_id')) {
            $query->where('student_id', $request->student_id);
        }

        if ($request->has('status')) {
            $query->where('status', $request->status);
        }

        $sessions = $query->latest()->paginate(20);

        return response()->json([
            'success' => true,
            'sessions' => $sessions,
        ]);
    }

    /**
     * View messages in a specific session.
     */
    public function show(Request $request, $sessionId): JsonResponse
    {
        $admin = Auth::user();
        if (!$admin || !$admin->isAdmin()) {
            return response()->json(['success' => false, 'error' => 'Unauthorized'], 403);
        }

        $session = AIChatSession::where('id', $sessionId)
            ->where('institute_id', $admin->institute_id)
            ->firstOrFail();

        $messages = $session->messages()
            ->orderBy('id', 'asc')
            ->get();

        return response()->json([
            'success' => true,
            'session' => $session,
            'messages' => $messages,
        ]);
    }

    /**
     * Soft delete a single message.
     */
    public function deleteMessage(Request $request, $messageId): JsonResponse
    {
        $admin = Auth::user();
        if (!$admin || !$admin->isAdmin()) {
            return response()->json(['success' => false, 'error' => 'Unauthorized'], 403);
        }

        $message = AIChatMessage::where('id', $messageId)
            ->whereHas('session', function ($query) use ($admin) {
            $query->where('institute_id', $admin->institute_id);
        })->firstOrFail();

        $message->delete();

        return response()->json([
            'success' => true,
            'message' => 'Message soft-deleted.',
        ]);
    }

    /**
     * Soft delete a full session.
     */
    public function deleteSession(Request $request, $sessionId): JsonResponse
    {
        $admin = Auth::user();
        if (!$admin || !$admin->isAdmin()) {
            return response()->json(['success' => false, 'error' => 'Unauthorized'], 403);
        }

        $session = AIChatSession::where('id', $sessionId)
            ->where('institute_id', $admin->institute_id)
            ->firstOrFail();

        $session->delete();

        return response()->json([
            'success' => true,
            'message' => 'Session soft-deleted.',
        ]);
    }
}
