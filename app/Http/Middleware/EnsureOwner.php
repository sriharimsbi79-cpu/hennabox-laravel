<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/** Owner-only admin pages (stores, shades, sizes, staff, stock changes). */
class EnsureOwner
{
    public function handle(Request $request, Closure $next): Response
    {
        if (! $request->user()?->admin?->isOwner()) {
            if ($request->isMethod('GET')) {
                return response()->view('admin.owner-only', [], 403);
            }
            abort(403, 'Only the owner can do this.');
        }

        return $next($request);
    }
}
