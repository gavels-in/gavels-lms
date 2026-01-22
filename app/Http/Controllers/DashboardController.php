<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class DashboardController extends Controller
{
    public function admin()
    {
        Auth::user()->load('role');
        return view('admin.dashboard');
    }

    public function student()
    {
        Auth::user()->load('role');
        return view('student.dashboard');
    }
}
