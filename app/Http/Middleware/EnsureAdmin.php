<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/** /admin pages: signed in AND listed in the admins table. */
class EnsureAdmin
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();
        if (! $user) {
            return redirect()->guest(route('admin.login'));
        }
        if (! $user->admin) {
            return response()->view('admin.no-access', ['email' => $user->email], 403);
        }

        return $next($request);
    }
}
