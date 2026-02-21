<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ChatMessage;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class DashboardChatController extends Controller
{
    public function students(Request $request): JsonResponse
    {
        $admin = $request->user();
        if (!$admin || !method_exists($admin, 'isAdmin') || !$admin->isAdmin()) {
            return response()->json(['message' => 'Unauthorized'], 403);
        }

        $students = $this->accessibleStudentsQuery($admin)
            ->orderBy('name')
            ->get(['id', 'name', 'email']);

        if ($students->isEmpty()) {
            $students = User::withoutGlobalScopes()
                ->whereRaw('LOWER(role) = ?', ['student'])
                ->orderBy('name')
                ->get(['id', 'name', 'email']);
        }

        if ($students->isEmpty()) {
            $students = DB::table('users')
                ->whereRaw('LOWER(role) = ?', ['student'])
                ->orderBy('name')
                ->get(['id', 'name', 'email']);
        }

        $rows = $students->map(function ($student) use ($admin) {
            $unread = ChatMessage::query()
                ->where('admin_id', (int) $admin->id)
                ->where('sender_id', (int) $student->id)
                ->where('recipient_id', (int) $admin->id)
                ->where('is_group_message', false)
                ->whereNull('read_at')
                ->count();

            return [
                'id' => (int) $student->id,
                'name' => (string) ($student->name ?? ''),
                'email' => (string) ($student->email ?? ''),
                'unread_count' => (int) $unread,
            ];
        })->values();

        return response()->json(['students' => $rows]);
    }

    public function conversation(Request $request): JsonResponse
    {
        $admin = $request->user();
        if (!$admin || !method_exists($admin, 'isAdmin') || !$admin->isAdmin()) {
            return response()->json(['message' => 'Unauthorized'], 403);
        }

        $validated = $request->validate([
            'student_id' => ['required', 'integer', 'exists:users,id'],
        ]);

        $studentId = (int) $validated['student_id'];
        $student = $this->accessibleStudentsQuery($admin)
            ->where('id', $studentId)
            ->first();

        if (!$student) {
            $student = User::withoutGlobalScopes()
                ->where('id', $studentId)
                ->whereRaw('LOWER(role) = ?', ['student'])
                ->first();
        }

        if (!$student) {
            return response()->json(['message' => 'Student not found for this admin'], 404);
        }

        ChatMessage::query()
            ->where('admin_id', (int) $admin->id)
            ->where('sender_id', $studentId)
            ->where('recipient_id', (int) $admin->id)
            ->whereNull('read_at')
            ->update(['read_at' => now()]);

        $messages = ChatMessage::query()
            ->where('admin_id', (int) $admin->id)
            ->where(function ($query) use ($admin, $studentId) {
                $query->where(function ($personal) use ($admin, $studentId) {
                    $personal->where('is_group_message', false)
                        ->where(function ($pair) use ($admin, $studentId) {
                            $pair->where(function ($adminToStudent) use ($admin, $studentId) {
                                $adminToStudent->where('sender_id', (int) $admin->id)
                                    ->where('recipient_id', $studentId);
                            })->orWhere(function ($studentToAdmin) use ($admin, $studentId) {
                                $studentToAdmin->where('sender_id', $studentId)
                                    ->where('recipient_id', (int) $admin->id);
                            });
                        });
                })->orWhere(function ($group) use ($admin) {
                    $group->where('is_group_message', true)
                        ->where('sender_id', (int) $admin->id)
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
            'student' => [
                'id' => (int) $student->id,
                'name' => (string) ($student->name ?? ''),
            ],
            'messages' => $messages,
        ]);
    }

    public function sendPersonal(Request $request): JsonResponse
    {
        $admin = $request->user();
        if (!$admin || !method_exists($admin, 'isAdmin') || !$admin->isAdmin()) {
            return response()->json(['message' => 'Unauthorized'], 403);
        }

        $validated = $request->validate([
            'student_id' => ['required', 'integer', 'exists:users,id'],
            'message' => ['required', 'string', 'max:2000'],
        ]);

        $studentId = (int) $validated['student_id'];
        $student = $this->accessibleStudentsQuery($admin)
            ->where('id', $studentId)
            ->first();

        if (!$student) {
            $student = User::withoutGlobalScopes()
                ->where('id', $studentId)
                ->whereRaw('LOWER(role) = ?', ['student'])
                ->first();
        }

        if (!$student) {
            return response()->json(['message' => 'Student not found for this admin'], 404);
        }

        $message = ChatMessage::query()->create([
            'institute_id' => (int) ($admin->institute_id ?? 0) ?: null,
            'admin_id' => (int) $admin->id,
            'sender_id' => (int) $admin->id,
            'recipient_id' => $studentId,
            'is_group_message' => false,
            'message' => trim((string) $validated['message']),
        ]);

        return response()->json([
            'ok' => true,
            'id' => (int) $message->id,
        ]);
    }

    public function sendGroup(Request $request): JsonResponse
    {
        $admin = $request->user();
        if (!$admin || !method_exists($admin, 'isAdmin') || !$admin->isAdmin()) {
            return response()->json(['message' => 'Unauthorized'], 403);
        }

        $validated = $request->validate([
            'message' => ['required', 'string', 'max:2000'],
        ]);

        $message = ChatMessage::query()->create([
            'institute_id' => (int) ($admin->institute_id ?? 0) ?: null,
            'admin_id' => (int) $admin->id,
            'sender_id' => (int) $admin->id,
            'recipient_id' => null,
            'is_group_message' => true,
            'message' => trim((string) $validated['message']),
        ]);

        return response()->json([
            'ok' => true,
            'id' => (int) $message->id,
        ]);
    }

    private function accessibleStudentsQuery(User $admin): Builder
    {
        $instituteId = (int) ($admin->institute_id ?? 0);

        return User::withoutGlobalScopes()
            ->whereRaw('LOWER(role) = ?', ['student'])
            ->when($instituteId > 0, function (Builder $query) use ($admin, $instituteId) {
                $query->where(function (Builder $scope) use ($admin, $instituteId) {
                    $scope->where('institute_id', $instituteId)
                        ->orWhere('admin_id', (int) $admin->id);
                });
            });
    }
}
