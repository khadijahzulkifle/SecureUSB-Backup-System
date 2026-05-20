<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * OWASP A01: Broken Access Control — restrict routes to staff role only.
 * Admin accounts are redirected to the admin dashboard; they must not
 * use staff-side functionality (backup, encrypt, decrypt) as themselves.
 */
class StaffMiddleware
{
    public function handle(Request $request, Closure $next): Response
    {
        if ($request->user()?->isAdmin()) {
            return redirect()->route('admin.dashboard');
        }

        return $next($request);
    }
}
