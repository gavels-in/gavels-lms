<?php

namespace App\Http\Controllers\Student;

use App\Http\Controllers\Controller;
use App\Models\ChatMessage;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class DashboardChatController extends Controller
{
    public function messages(Request $request): JsonResponse
    {
        $student = $request->user();
        if (!$student || !method_exists($student, 'isStudent') || !$student->isStudent()) {
            return response()->json(['message' => 'Unauthorized'], 403);
        }

        $adminId = (int) ($student->admin_id ?? 0);
        if ($adminId <= 0) {
            return response()->json(['admin' => null, 'messages' => []]);
        }

        $admin = User::query()
            ->where('id', $adminId)
            ->whereRaw('LOWER(role) = ?', ['admin'])
            ->first(['id', 'name']);

        if (!$admin) {
            return response()->json(['admin' => null, 'messages' => []]);
        }

        ChatMessage::query()
            ->where('admin_id', $adminId)
            ->where('recipient_id', (int) $student->id)
            ->whereNull('read_at')
            ->update(['read_at' => now()]);

        $messages = ChatMessage::query()
            ->where('admin_id', $adminId)
            ->where(function ($query) use ($student, $adminId) {
                $query->where(function ($personal) use ($student, $adminId) {
                    $personal->where('is_group_message', false)
                        ->where(function ($pair) use ($student, $adminId) {
                            $pair->where(function ($adminToStudent) use ($student, $adminId) {
                                $adminToStudent->where('sender_id', $adminId)
                                    ->where('recipient_id', (int) $student->id);
                            })->orWhere(function ($studentToAdmin) use ($student, $adminId) {
                                $studentToAdmin->where('sender_id', (int) $student->id)
                                    ->where('recipient_id', $adminId);
                            });
                        });
                })->orWhere(function ($group) use ($adminId) {
                    $group->where('is_group_message', true)
                        ->where('sender_id', $adminId)
                        ->whereNull('recipient_id');
                });
            })
            ->with('sender:id,name,role')
            ->latest('id')
            ->limit(200)
            ->get()
            ->reverse()
            ->values()
            ->map(function (ChatMessage $msg) {
                return [
                    'id' => (int) $msg->id,
                    'message' => (string) $msg->message,
                    'is_group_message' => (bool) $msg->is_group_message,
                    'sender_id' => (int) $msg->sender_id,
                    'sender_name' => (string) ($msg->sender?->name ?? ''),
                    'sender_role' => (string) ($msg->sender?->role ?? ''),
                    'created_at' => optional($msg->created_at)->toDateTimeString(),
                ];
            });

        return response()->json([
            'admin' => [
                'id' => (int) $admin->id,
                'name' => (string) ($admin->name ?? 'Admin'),
            ],
            'messages' => $messages,
        ]);
    }

    public function send(Request $request): JsonResponse
    {
        $student = $request->user();
        if (!$student || !method_exists($student, 'isStudent') || !$student->isStudent()) {
            return response()->json(['message' => 'Unauthorized'], 403);
        }

        $adminId = (int) ($student->admin_id ?? 0);
        if ($adminId <= 0) {
            return response()->json(['message' => 'Admin not found'], 422);
        }

        $adminExists = User::query()
            ->where('id', $adminId)
            ->whereRaw('LOWER(role) = ?', ['admin'])
            ->exists();

        if (!$adminExists) {
            return response()->json(['message' => 'Admin not found'], 422);
        }

        $validated = $request->validate([
            'message' => ['required', 'string', 'max:2000'],
        ]);

        $message = ChatMessage::query()->create([
            'institute_id' => (int) ($student->institute_id ?? 0) ?: null,
            'admin_id' => $adminId,
            'sender_id' => (int) $student->id,
            'recipient_id' => $adminId,
            'is_group_message' => false,
            'message' => trim((string) $validated['message']),
        ]);

        return response()->json([
            'ok' => true,
            'id' => (int) $message->id,
        ]);
    }
}
