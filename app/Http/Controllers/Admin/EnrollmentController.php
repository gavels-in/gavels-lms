<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Enrollment;
use Illuminate\Http\Request;

class EnrollmentController extends Controller
{
    public function index()
    {
        $enrollments = Enrollment::with(['user', 'course'])
            ->latest('created_at')
            ->get();

        return view('admin.enrollments.index', compact('enrollments'));
    }

    public function toggleStatus(Enrollment $enrollment)
    {
        $enrollment->status = $enrollment->status === 'enrolled' ? 'blocked' : 'enrolled';
        $enrollment->save();

        return back()->with('success', 'Enrollment status updated successfully.');
    }
}
