<?php

namespace App\Http\Controllers\Panchayat;

use App\Http\Controllers\Controller;
use App\Models\Enrollment;
use App\Models\User;
use Illuminate\Support\Facades\Auth;

class StudentController extends Controller
{
    public function index()
    {
        $panchayat = Auth::user()->panchayat;

        if (!$panchayat) {
            abort(403, 'You are not assigned to a panchayat.');
        }

        $students = User::where('panchayat_id', $panchayat->id)
            ->where('role', 'student')
            ->latest()
            ->get();

        return view('panchayat.students.index', compact('students', 'panchayat'));
    }

    public function enrollments()
    {
        $panchayat = Auth::user()->panchayat;

        if (!$panchayat) {
            abort(403, 'You are not assigned to a panchayat.');
        }

        $enrollments = Enrollment::with(['user', 'course'])
            ->whereHas('user', function ($query) use ($panchayat) {
                $query->where('panchayat_id', $panchayat->id)
                    ->where('role', 'student');
            })
            ->latest('created_at')
            ->get();

        return view('panchayat.enrollments.index', compact('enrollments', 'panchayat'));
    }
}
