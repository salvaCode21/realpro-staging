<?php

namespace App\Providers;

use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        // Found 19 Oct 2026, full controller audit: OtpController::verify()/resend() had no
        // rate limiting at all -- a correct OTP is this platform's entire authentication (no
        // password exists), so this let anyone hammer every 6-digit code for a known phone
        // number within its 10-minute window and log in as that user. Keyed by phone (the
        // real attack surface -- one phone, many IPs) with a broader per-IP cap alongside it
        // (one IP, many phones).
        RateLimiter::for('otp-verify', function (Request $request) {
            $phone = (string) $request->input('phone');
            return [
                Limit::perMinute(5)->by('otp-verify-phone:' . $phone),
                Limit::perMinute(20)->by('otp-verify-ip:' . $request->ip()),
            ];
        });

        RateLimiter::for('otp-resend', function (Request $request) {
            $phone = (string) $request->input('phone');
            return [
                Limit::perMinute(1)->by('otp-resend-phone:' . $phone),
                Limit::perMinute(10)->by('otp-resend-ip:' . $request->ip()),
            ];
        });
    }
}
