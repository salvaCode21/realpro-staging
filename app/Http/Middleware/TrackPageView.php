<?php

namespace App\Http\Middleware;

use App\Services\Marketing;
use Closure;
use Illuminate\Http\Request;

/** Counts page views for the admin traffic report, after the response is sent (19 Dec 2026). */
class TrackPageView
{
    public function handle(Request $request, Closure $next)
    {
        return $next($request);
    }

    public function terminate(Request $request, $response): void
    {
        Marketing::track($request, $response);
    }
}
