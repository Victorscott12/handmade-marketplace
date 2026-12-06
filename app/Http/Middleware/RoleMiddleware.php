<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Restrict access by role and block suspended accounts.
 * Usage: ->middleware('role:admin')  or  ->middleware('role:seller,admin')
 */
class RoleMiddleware
{
    public function handle(Request $request, Closure $next, string ...$roles): Response
    {
        $user = $request->user();

        if (! $user) {
            return redirect()->route('login');
        }

        if ($user->isBlocked()) {
            auth()->logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();

            return redirect()->route('login')->withErrors(['email' => 'Your account has been blocked.']);
        }

        abort_unless(in_array($user->role, $roles, true), 403, 'You do not have permission to access this page.');

        return $next($request);
    }
}
