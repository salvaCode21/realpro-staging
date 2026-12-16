<?php

namespace App\Services;

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

// Delivers login / seller-verification OTPs by SMS. The OTP itself is still generated and
// checked by the app (users.otp / otp_expires_at); this class only delivers it.
//
// Drivers (SMS_DRIVER in .env):
//   log   -- default; writes the OTP to storage/logs/laravel.log (local development)
//   msg91 -- MSG91 OTP API, using a DLT-approved SMS template (required for Indian numbers)
class SmsOtpSender
{
    // New 6-digit OTP for $phone (full number, e.g. 919876543210). On local and staging only,
    // numbers listed in TEST_OTP_PHONES always get TEST_OTP_CODE so testers can log in without
    // reading the log; this never applies in production. On staging (a public site holding a
    // copy of real users), list ONLY dummy numbers that belong to no real person.
    public function generateCode(string $phone): string
    {
        if (app()->environment(['local', 'staging'])) {
            $testPhones = array_filter(array_map('trim', explode(',', (string) config('services.sms.test_phones'))));
            $testCode = (string) config('services.sms.test_code');
            if (preg_match('/^\d{6}$/', $testCode) && in_array($phone, $testPhones, true)) {
                return $testCode;
            }
        }

        return str_pad((string) random_int(0, 999999), 6, '0', STR_PAD_LEFT);
    }

    // $phone is the full number with country code and no '+', as stored in users.phone
    // (e.g. 919876543210). Returns false if the provider rejected or never received it.
    public function send(string $phone, string $otp): bool
    {
        $driver = config('services.sms.driver', 'log');

        if ($driver === 'msg91') {
            return $this->sendViaMsg91($phone, $otp);
        }

        Log::info("SMS OTP for {$phone}: {$otp}");
        return true;
    }

    private function sendViaMsg91(string $phone, string $otp): bool
    {
        $authKey = config('services.msg91.auth_key');
        $templateId = config('services.msg91.otp_template_id');

        if (!$authKey || !$templateId) {
            Log::error('MSG91 is the SMS driver but MSG91_AUTH_KEY / MSG91_OTP_TEMPLATE_ID is not set.');
            return false;
        }

        try {
            $response = Http::timeout(10)
                ->withHeaders(['authkey' => $authKey])
                ->post('https://control.msg91.com/api/v5/otp?' . http_build_query([
                    'template_id' => $templateId,
                    'mobile'      => $phone,
                    'otp'         => $otp,
                    'otp_expiry'  => 10,
                ]));
        } catch (\Throwable $e) {
            Log::error("MSG91 OTP request failed for {$phone}: {$e->getMessage()}");
            return false;
        }

        if ($response->successful() && $response->json('type') === 'success') {
            return true;
        }

        Log::error("MSG91 rejected OTP for {$phone}: " . $response->body());
        return false;
    }
}
