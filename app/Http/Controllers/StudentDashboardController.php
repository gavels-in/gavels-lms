<?php

namespace App\Http\Controllers;

class StudentDashboardController extends Controller
{
    public function dashboard()
    {
        return view('student.dashboard');
    }
}
