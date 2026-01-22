<?php

namespace App\Http\Controllers;

use Illuminate\Support\Facades\Auth;

class PanchayatDashboardController extends Controller
{
    public function dashboard()
    {
        return view('panchayat.dashboard');
    }
}
