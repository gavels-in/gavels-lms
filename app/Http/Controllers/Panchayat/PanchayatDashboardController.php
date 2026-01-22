<?php

namespace App\Http\Controllers\Panchayat;

use App\Http\Controllers\Controller;
use Illuminate\Support\Facades\Auth;

class PanchayatDashboardController extends Controller
{
    public function index()
    {
        abort_unless(Auth::user()?->isPanchayat(), 403);
        return view('panchayat.dashboard');
    }
}
