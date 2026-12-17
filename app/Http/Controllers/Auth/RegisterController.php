<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Services\PhoneVerification;
use App\Services\SmsOtpSender;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;
use Inertia\Inertia;

/**
 * Sign-up (onboarding v2, 15 Dec 2026):
 *   1. details   -- name, mobile, city                POST /register/otp
 *   2. verify    -- OTP to that mobile                POST /register/verify (server provider)
 *                                                     POST /auth/firebase   (firebase provider)
 *   3. role      -- "I am joining as" (browser-only step; sent with step 4)
 *   4. password  -- create password, account is made  POST /register/complete (password + role)
 *
 * No user row is created until step 3, i.e. never for an unverified number. An existing
 * pre-password user (OTP-only era) who signs up again keeps their account and data; they just
 * gain a password and a role.
 */
class RegisterController extends Controller
{
    use RedirectsAfterLogin;

    public static function roleKeys(): array
    {
        return collect(config('roles.groups'))->flatMap(fn ($g) => array_keys($g['roles']))->all();
    }

    public function show()
    {
        return Inertia::render('Register', [
            'roleGroups' => config('roles.groups'),
            'otpProvider' => PhoneVerification::provider(),
        ]);
    }

    public function sendOtp(Request $request, PhoneVerification $verification)
    {
        $data = $request->validate([
            'name'  => 'required|string|min:2|max:100',
            'phone' => ['required', 'regex:/^[6-9]\d{9}$/'],
            'city'  => 'required|string|min:2|max:50',
        ], [
            'phone.regex' => 'Enter a valid 10-digit mobile number.',
        ]);

        $phone = '91' . $data['phone'];

        if (DB::table('users')->where('phone', $phone)->whereNotNull('password')->exists()) {
            return back()->withErrors(['phone' => 'This number already has an account. Please log in instead.']);
        }

        session(['register.details' => [
            'name' => trim($data['name']), 'city' => trim($data['city']), 'phone' => $phone,
        ]]);

        if ($wait = $verification->secondsUntilCanSend($phone)) {
            return back()->withErrors(['form' => "Please wait {$wait} seconds before requesting another OTP."]);
        }

        if (!$verification->start('register', $phone)) {
            return back()->withErrors(['phone' => 'We could not send the OTP by SMS. Please try again.']);
        }

        return back();
    }

    public function verifyOtp(Request $request, PhoneVerification $verification)
    {
        $request->validate(['otp' => 'required|digits:6']);

        if (!$verification->checkCode('register', $request->otp)) {
            return back()->withErrors(['otp' => 'Invalid or expired OTP. Please try again.']);
        }

        return back();
    }

    public function complete(Request $request, PhoneVerification $verification, SmsOtpSender $sms)
    {
        $request->validate([
            'role'     => ['required', Rule::in(self::roleKeys())],
            'password' => ['required', 'confirmed', Password::min(8)->letters()->numbers()],
        ], [
            'role.required' => 'Please choose how you will use WeGrowTogetherr.',
            'role.in'       => 'Please choose how you will use WeGrowTogetherr.',
        ]);

        $details = session('register.details');
        if (!$details || !$verification->isVerified('register') || $verification->pendingPhone('register') !== $details['phone']) {
            return back()->withErrors(['password' => 'Your mobile verification expired. Please start again.']);
        }
        $phone = $verification->consume('register');

        $existing = DB::table('users')->where('phone', $phone)->first();
        if ($existing && $existing->password) {
            return back()->withErrors(['password' => 'This number already has an account. Please log in instead.']);
        }

        $values = [
            'name'              => $details['name'],
            'city'              => $details['city'],
            'role'              => $request->role,
            'password'          => Hash::make($request->password),
            'phone_verified_at' => now(),
            'otp'               => null,
            'otp_expires_at'    => null,
            'updated_at'        => now(),
        ];

        if ($existing) {
            DB::table('users')->where('id', $existing->id)->update($values);
            $id = $existing->id;
        } else {
            $id = Str::uuid()->toString();
            DB::table('users')->insert($values + ['id' => $id, 'phone' => $phone, 'created_at' => now()]);
        }

        session()->forget('register.details');

        return $this->loginAndRedirect(User::findOrFail($id), $sms);
    }
}
