<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

class PanchayatMiddleware
{
    public function handle(Request $request, Closure $next): Response
    {
        if (!Auth::check() || (!Auth::user()->isPanchayat() && !Auth::user()->isAdmin())) {
            abort(403, 'Unauthorized. Panchayat or Admin access required.');
        }

        return $next($request);
    }
}
