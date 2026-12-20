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

        // Onboarding v2 (15 Dec 2026): OTP checks no longer carry the phone in the request (the
        // pending number lives in the session), so they're keyed by session + IP instead.
        RateLimiter::for('phone-otp-verify', function (Request $request) {
            return [
                Limit::perMinute(5)->by('phone-otp-verify-session:' . $request->session()->getId()),
                Limit::perMinute(20)->by('phone-otp-verify-ip:' . $request->ip()),
            ];
        });

        // Password login: per phone (one account, many IPs) and per IP (one IP, many accounts).
        RateLimiter::for('login', function (Request $request) {
            $phone = (string) $request->input('phone');
            return [
                Limit::perMinute(5)->by('login-phone:' . $phone),
                Limit::perMinute(20)->by('login-ip:' . $request->ip()),
            ];
        });

        // Admin ID + password login (19 Dec 2026): 5 tries a minute per Admin ID, 15 per IP.
        RateLimiter::for('admin-login', function (Request $request) {
            return [
                Limit::perMinute(5)->by('admin-login-id:' . mb_strtolower((string) $request->input('username'))),
                Limit::perMinute(15)->by('admin-login-ip:' . $request->ip()),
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
