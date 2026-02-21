<?php

namespace App\Http\Controllers\Student;

use App\Http\Controllers\Controller;
use App\Services\StudentVisibilityService;

class VisibilityController extends Controller
{
    public function status(StudentVisibilityService $visibility)
    {
        $userId = (int) auth()->id();

        return response()->json([
            'signature' => $visibility->visibilitySignatureForUser($userId),
            'blocked' => $visibility->isUserBlocked($userId),
        ]);
    }
}
