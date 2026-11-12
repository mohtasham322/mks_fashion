<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Admin area guard: signed in AND an active staff account.
 * Customers who reach /admin are sent to the admin sign-in with a message (not a bare 403).
 */
class EnsureStaff
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if (! $user || ! $user->canAccessAdmin()) {
            return redirect()->guest(route('admin.login'))
                ->with('toast', ['message' => 'Please sign in with an active staff account.', 'type' => 'error']);
        }

        return $next($request);
    }
}
