<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

/**
 * 24 Dec 2026 -- admin user management.
 * 1. Records users.last_seen_at (at most once every 5 minutes) so admins can filter
 *    active / inactive users.
 * 2. A restricted user (users.restricted_at set by an admin) can still sign in and look
 *    around, but cannot change anything: every non-GET request is refused, except signing
 *    out and acknowledging a warning.
 */
class TrackUserStatus
{
    private const ALLOWED_WHEN_RESTRICTED = ['logout', 'member.warnings.read'];

    public function handle(Request $request, Closure $next)
    {
        $user = $request->user();
        if (!$user) return $next($request);

        if (!$user->last_seen_at || now()->diffInSeconds($user->last_seen_at, true) > 300) {
            // Never break a page over this bookkeeping (e.g. the moment between a deploy's
            // code pull and its migration).
            try {
                DB::table('users')->where('id', $user->id)->update(['last_seen_at' => now()]);
            } catch (\Throwable $e) {
                report($e);
            }
        }

        if ($user->restricted_at && !$request->isMethod('GET') && !$request->isMethod('HEAD')
            && !$request->routeIs(...self::ALLOWED_WHEN_RESTRICTED)) {
            $msg = 'Your account is restricted by the WeGrowTogetherr team, so you cannot make changes right now.'
                . ($user->restricted_reason ? ' Reason: ' . $user->restricted_reason : '');
            if ($request->header('X-Inertia')) return back()->with('warning', $msg);
            if ($request->expectsJson()) return response()->json(['message' => $msg], 403);
            abort(403, $msg);
        }

        return $next($request);
    }
}
