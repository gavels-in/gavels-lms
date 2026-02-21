<?php

namespace App\Http\Middleware;

use App\Models\User;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

class EnsureUserExists
{
    public function handle(Request $request, Closure $next): Response
    {
        $id = Auth::id();
        if (!$id) {
            return $next($request);
        }

        $exists = User::query()
            ->withoutGlobalScopes()
            ->whereKey((int) $id)
            ->exists();

        if (!$exists) {
            Auth::logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();

            return redirect('/login');
        }

        return $next($request);
    }
}
