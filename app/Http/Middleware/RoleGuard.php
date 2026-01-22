<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

class RoleGuard
{
    public function handle(Request $request, Closure $next, string ...$roles): Response
    {
        if (!Auth::check()) {
            return redirect('/login');
        }

        $user = Auth::user();
        $userRole = $user->role ?? null;

        if (!$userRole || !in_array($userRole, $roles)) {
            if ($userRole === 'super_admin') {
                return redirect('/super-admin/dashboard');
            }
            if ($userRole === 'admin') {
                return redirect('/admin/dashboard');
            }
            return redirect('/login');
        }

        return $next($request);
    }
}
