<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Panchayat;
use App\Models\User;
use Illuminate\Http\Request;

class StudentController extends Controller
{
    public function assignPanchayat(Request $request, User $student)
    {
        if ($student->role !== 'student') {
            return back()->with('error', 'User is not a student.');
        }

        $validated = $request->validate([
            'panchayat_id' => ['nullable', 'exists:panchayats,id'],
        ]);

        $student->update([
            'panchayat_id' => $validated['panchayat_id'] ?? null,
        ]);

        return back()->with('success', 'Panchayat assigned successfully.');
    }
}
