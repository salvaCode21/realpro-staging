<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Services\FirebaseTokenVerifier;
use App\Services\PhoneVerification;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;

/**
 * Firebase Phone Auth: the browser sends and confirms the OTP with Firebase, then posts
 * Firebase's signed ID token here. We verify the token server-side and, if its phone number is
 * the one this session started verifying, mark that number verified for the given purpose
 * (register / reset). Accounts are created/updated later, at the password step.
 */
class FirebaseAuthController extends Controller
{
    public function store(Request $request, FirebaseTokenVerifier $verifier, PhoneVerification $verification)
    {
        abort_unless(PhoneVerification::provider() === 'firebase', 404);

        $data = $request->validate([
            'id_token' => 'required|string|max:4096',
            'purpose'  => 'required|in:register,reset',
        ]);

        try {
            $verified = $verifier->verify($data['id_token']);
        } catch (\Throwable $e) {
            Log::warning('Firebase phone verification rejected: ' . $e->getMessage());
            return back()->withErrors(['otp' => 'We could not verify your OTP. Please try again.']);
        }

        // Firebase gives E.164 (+919876543210); this app stores 91 + 10 digits.
        if (!preg_match('/^\+91([6-9]\d{9})$/', $verified['phone'], $m)
            || !$verification->markVerified($data['purpose'], '91' . $m[1])) {
            return back()->withErrors(['otp' => 'That OTP was for a different number. Please start again.']);
        }

        return back();
    }
}
