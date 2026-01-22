<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

class CheckPanchayatAccess
{
    public function handle(Request $request, Closure $next): Response
    {
        if (!Auth::check() || !Auth::user()->isPanchayat()) {
            abort(403, 'Unauthorized. Panchayat access required.');
        }

        $panchayat = Auth::user()->panchayat;

        if (!$panchayat) {
            abort(403, 'You are not assigned to a panchayat.');
        }

        return $next($request);
    }
}
