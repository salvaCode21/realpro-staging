<?php

use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware) {
        $middleware->web(append: [
            \App\Http\Middleware\HandleInertiaRequests::class,
            \App\Http\Middleware\EnsureRoleChosen::class,
            \App\Http\Middleware\TrackPageView::class,
            \App\Http\Middleware\TrackUserStatus::class,
        ]);
        $middleware->alias(['admin' => \App\Http\Middleware\AdminAccessMiddleware::class]);
        // Logged-out visitors of /admin pages go to the admin login, everyone else to /login.
        $middleware->redirectGuestsTo(fn (\Illuminate\Http\Request $r) => $r->is('admin', 'admin/*') ? '/admin/login' : '/login');
    })
    ->withExceptions(function (Exceptions $exceptions) {
        // Rate limits on the login / OTP forms (15 Dec 2026): show a normal form error
        // instead of Inertia's raw 429 error popup.
        $exceptions->render(function (\Illuminate\Http\Exceptions\ThrottleRequestsException $e, \Illuminate\Http\Request $request) {
            if ($request->header('X-Inertia')) {
                $wait = (int) ($e->getHeaders()['Retry-After'] ?? 60);
                return back()->withErrors(['form' => "Too many attempts. Please wait {$wait} seconds and try again."]);
            }
        });
    })
    // Found 19 Oct 2026 during EC2 deploy prep: a real, working app/Console/Kernel.php
    // existed ONLY on the production server, registering this same schedule -- but this
    // app's bootstrap/app.php (Laravel 11+ style) never loads that file at all, and
    // `php artisan schedule:list` on the real box confirmed it: "No scheduled tasks have
    // been defined." There was also no crontab entry calling `schedule:run` in the first
    // place. Net effect: the 48hr self-correction window has never been auto-closing in
    // production. Registered here instead, the way this app's Laravel version actually
    // expects -- `php artisan schedule:list` must show this task, and the EC2 crontab still
    // needs `* * * * * cd /var/www/realpro && php artisan schedule:run >> /dev/null 2>&1`
    // added (a server config step, not something a code deploy can do on its own).
    ->withSchedule(function (Schedule $schedule) {
        $schedule->job(new \App\Jobs\Check48hrWindow)->everyMinute();
        // Form Your own Group's per-action 7-day/3-day timing, 26 Oct 2026 -- same
        // registration pattern as Check48hrWindow above, deliberately not the dead
        // app/Console/Kernel.php pattern (see CLAUDE.md Still Open #24 for why that one never
        // actually ran in production).
        $schedule->job(new \App\Jobs\CheckSelfFormedGroupActionWindow)->everyMinute();
        // Exit Your Investment's automatic 7-day claim window, 26 Oct 2026 -- same
        // registration pattern, compares a stored deadline timestamp directly rather than any
        // diffIn*() call (see CheckExitClaimWindow's own doc-comment for why, given the sign
        // bug already found twice in this exact scheduling pattern this session).
        $schedule->job(new \App\Jobs\CheckExitClaimWindow)->everyMinute();
        // 25 Nov 2026 -- the deadline-driven consensus closure chain (window close -> KR2 ->
        // BATNA -> MAQ -> reserve/stall), same registration pattern as the three jobs above.
        $schedule->job(new \App\Jobs\CheckKr2Window)->everyMinute();
        $schedule->job(new \App\Jobs\CheckBatnaWindow)->everyMinute();
        $schedule->job(new \App\Jobs\CheckMaqWindow)->everyMinute();
        $schedule->job(new \App\Jobs\CheckConsensusStall)->everyMinute();
    })
    ->create();
