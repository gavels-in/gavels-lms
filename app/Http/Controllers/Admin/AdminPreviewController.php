<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Illuminate\Support\Facades\Auth;

class AdminPreviewController extends Controller
{
    public function admission()
    {
        $admin = Auth::user();
        if (!$admin || (!method_exists($admin, 'isAdmin') || !$admin->isAdmin())) {
            abort(403);
        }

        return view('admin.preview.admission');
    }

    public function exam()
    {
        $admin = Auth::user();
        if (!$admin || (!method_exists($admin, 'isAdmin') || !$admin->isAdmin())) {
            abort(403);
        }

        return view('admin.preview.exam');
    }
}
