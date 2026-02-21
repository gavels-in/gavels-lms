<?php

namespace App\Http\Middleware;

use App\Models\AdminSlug;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class ResolveAdminBySlug
{
    public function handle(Request $request, Closure $next): Response
    {
        $slug = (string) $request->route('slug');

        if ($slug === '' || strlen($slug) > 150) {
            abort(404);
        }

        $row = AdminSlug::query()
            ->where('slug', $slug)
            ->with('admin:id,name,email,role,institute_id')
            ->first();

        if (!$row || !$row->admin || ($row->admin->role ?? null) !== 'admin') {
            abort(404);
        }

        $request->attributes->set('resolved_admin', $row->admin);
        $request->session()->put('admin_context_id', (int) $row->admin_id);
        $request->session()->put('admin_context_slug', (string) $slug);

        return $next($request);
    }
}
