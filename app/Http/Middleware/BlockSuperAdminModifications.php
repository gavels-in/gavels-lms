<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

class BlockSuperAdminModifications
{
    /**
     * Handle an incoming request.
     * Block Super Admin from POST, PUT, PATCH, DELETE requests
     */
    public function handle(Request $request, Closure $next): Response
    {
        if (Auth::check() && Auth::user()->isSuperAdmin()) {
            // Block all modification methods
            if (in_array($request->method(), ['POST', 'PUT', 'PATCH', 'DELETE'])) {
                abort(403, 'Super Admin has read-only access. Modifications are not allowed.');
            }
        }

        return $next($request);
    }
}
