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
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions) {
        //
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
    })
    ->create();
