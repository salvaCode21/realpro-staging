<?php

namespace App\Services;

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\RateLimiter;

/**
 * Proves "this browser session controls mobile number X" for one purpose (register / reset),
 * using either provider:
 *   - server:   we generate the OTP, send it via SmsOtpSender, and check it here.
 *   - firebase: Firebase sends/checks the OTP in the browser; FirebaseAuthController verifies
 *               Firebase's signed ID token and then calls markVerified().
 *
 * The pending number lives in the session (set when the OTP is requested), so a verification
 * can only ever unlock the number that this same session asked about. The proof expires after
 * 15 minutes and is consumed once.
 *
 * Phones are stored like the users table: 91 + 10 digits.
 */
class PhoneVerification
{
    private const CODE_TTL_MINUTES = 10;
    private const PROOF_TTL_SECONDS = 900;
    private const MAX_ATTEMPTS = 5;

    public function __construct(private SmsOtpSender $sms) {}

    public static function provider(): string
    {
        return config('services.otp_provider') === 'firebase' ? 'firebase' : 'server';
    }

    /** 9876543298 -> 9*******98 */
    public static function mask(string $tenDigits): string
    {
        $d = substr(preg_replace('/\D/', '', $tenDigits), -10);
        return strlen($d) === 10 ? $d[0] . str_repeat('*', 7) . substr($d, -2) : '**********';
    }

    /**
     * Seconds the caller must wait before another OTP may be sent to this number (0 = may send).
     * Counted here, after the form has validated, so a form with a missing field doesn't use up
     * the allowance. Limits: 1 send per number per minute, 10 sends per IP per 10 minutes.
     */
    public function secondsUntilCanSend(string $phone): int
    {
        foreach ([["otp-send-phone:$phone", 1, 60], ['otp-send-ip:' . request()->ip(), 10, 600]] as [$key, $max, $decay]) {
            if (RateLimiter::tooManyAttempts($key, $max)) {
                return max(1, RateLimiter::availableIn($key));
            }
        }
        RateLimiter::hit("otp-send-phone:$phone", 60);
        RateLimiter::hit('otp-send-ip:' . request()->ip(), 600);
        return 0;
    }

    /** Remember which number this session is verifying, and (server provider) send the OTP. */
    public function start(string $purpose, string $phone): bool
    {
        session(["phone_verify.$purpose" => ['phone' => $phone, 'verified_at' => null]]);

        if (self::provider() === 'firebase') {
            return true; // the browser asks Firebase to send the SMS
        }

        $code = $this->sms->generateCode($phone);
        Cache::put($this->codeKey($purpose, $phone), [
            'hash' => Hash::make($code),
            'attempts' => 0,
        ], now()->addMinutes(self::CODE_TTL_MINUTES));

        return $this->sms->send($phone, $code);
    }

    public function pendingPhone(string $purpose): ?string
    {
        return session("phone_verify.$purpose.phone");
    }

    /** Server provider: check the typed code against the pending number. */
    public function checkCode(string $purpose, string $code): bool
    {
        $phone = $this->pendingPhone($purpose);
        if (!$phone) {
            return false;
        }

        $key = $this->codeKey($purpose, $phone);
        $entry = Cache::get($key);
        if (!$entry || $entry['attempts'] >= self::MAX_ATTEMPTS) {
            Cache::forget($key);
            return false;
        }

        if (!Hash::check($code, $entry['hash'])) {
            $entry['attempts']++;
            Cache::put($key, $entry, now()->addMinutes(self::CODE_TTL_MINUTES));
            return false;
        }

        Cache::forget($key);
        $this->markVerified($purpose, $phone);
        return true;
    }

    /** Called once a provider has proven the number. Refuses a number this session didn't ask about. */
    public function markVerified(string $purpose, string $phone): bool
    {
        if ($this->pendingPhone($purpose) !== $phone) {
            return false;
        }
        session(["phone_verify.$purpose.verified_at" => time()]);
        return true;
    }

    /** Returns the verified phone (and clears the proof) if verification is complete and fresh. */
    public function consume(string $purpose): ?string
    {
        $state = session("phone_verify.$purpose");
        if (!$state || empty($state['verified_at']) || time() - $state['verified_at'] > self::PROOF_TTL_SECONDS) {
            return null;
        }
        session()->forget("phone_verify.$purpose");
        return $state['phone'];
    }

    /** Same check as consume() without clearing -- for pages that need to know the step. */
    public function isVerified(string $purpose): bool
    {
        $at = session("phone_verify.$purpose.verified_at");
        return $at && time() - $at <= self::PROOF_TTL_SECONDS;
    }

    private function codeKey(string $purpose, string $phone): string
    {
        return "phone_otp:$purpose:$phone";
    }
}
