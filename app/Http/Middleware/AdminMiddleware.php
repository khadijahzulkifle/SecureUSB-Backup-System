<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Symfony\Component\HttpFoundation\Response;

/**
 * OWASP A01: Broken Access Control — restrict routes to admin role only.
 * This is enforced at the server level independent of any UI visibility logic.
 */
class AdminMiddleware
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if (!$user || !$user->isAdmin()) {
            // Log the unauthorised access attempt for audit trail
            Log::warning('Unauthorised admin access attempt', [
                'user_id'  => $user?->id,
                'username' => $user?->username ?? 'unauthenticated',
                'role'     => $user?->role ?? 'none',
                'url'      => $request->fullUrl(),
                'ip'       => $request->ip(),
            ]);

            abort(403, 'Access denied. Admin privileges required.');
        }

        return $next($request);
    }
}
