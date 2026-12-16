<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;

/**
 * Onboarding v2 (15 Dec 2026): every logged-in user must have a main role (users.role).
 * Accounts from before roles existed are sent to the one-time role picker on their next page
 * view. Admins are exempt. Only page views (GET) are redirected, never form posts.
 */
class EnsureRoleChosen
{
    public function handle(Request $request, Closure $next)
    {
        $user = $request->user();

        if ($user && !$user->role && !$user->is_admin
            && $request->isMethod('GET')
            && !$request->routeIs('onboarding.role', 'onboarding.role.store', 'logout')) {
            return redirect()->route('onboarding.role');
        }

        return $next($request);
    }
}
