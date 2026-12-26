<?php

namespace App\Http\Middleware;

use App\Http\Controllers\Auth\RoleController;
use Closure;
use Illuminate\Http\Request;

/**
 * Every logged-in (non-admin) user has a main role (users.role). Since 27 Dec 2026 there is no
 * role picker any more: an account from before roles existed is quietly given the Buyer role.
 */
class EnsureRoleChosen
{
    public function handle(Request $request, Closure $next)
    {
        RoleController::ensureDefault($request->user());

        return $next($request);
    }
}
