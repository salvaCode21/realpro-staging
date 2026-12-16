<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Services\PhoneVerification;
use App\Services\SmsOtpSender;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rules\Password;
use Inertia\Inertia;

/**
 * Forgot password / first-time password for pre-password accounts:
 *   1. mobile  -> OTP sent to that registered number, shown masked (9*******98)  POST /forgot-password/otp
 *   2. OTP     -> POST /forgot-password/verify (server) or POST /auth/firebase (firebase)
 *   3. new password -> POST /forgot-password/complete, then logged in.
 */
class PasswordResetController extends Controller
{
    use RedirectsAfterLogin;

    public function show(Request $request)
    {
        return Inertia::render('ForgotPassword', [
            'otpProvider' => PhoneVerification::provider(),
            'prefillPhone' => preg_match('/^[6-9]\d{9}$/', (string) $request->query('phone')) ? $request->query('phone') : '',
        ]);
    }

    public function sendOtp(Request $request, PhoneVerification $verification)
    {
        $data = $request->validate([
            'phone' => ['required', 'regex:/^[6-9]\d{9}$/'],
        ], ['phone.regex' => 'Enter your 10-digit mobile number.']);

        $phone = '91' . $data['phone'];
        if (!DB::table('users')->where('phone', $phone)->exists()) {
            return back()->withErrors(['phone' => 'No account found with this number.']);
        }

        if ($wait = $verification->secondsUntilCanSend($phone)) {
            return back()->withErrors(['form' => "Please wait {$wait} seconds before requesting another OTP."]);
        }

        if (!$verification->start('reset', $phone)) {
            return back()->withErrors(['phone' => 'We could not send the OTP by SMS. Please try again.']);
        }

        return back();
    }

    public function verifyOtp(Request $request, PhoneVerification $verification)
    {
        $request->validate(['otp' => 'required|digits:6']);

        if (!$verification->checkCode('reset', $request->otp)) {
            return back()->withErrors(['otp' => 'Invalid or expired OTP. Please try again.']);
        }

        return back();
    }

    public function complete(Request $request, PhoneVerification $verification, SmsOtpSender $sms)
    {
        $request->validate([
            'password' => ['required', 'confirmed', Password::min(8)->letters()->numbers()],
        ]);

        if (!$verification->isVerified('reset')) {
            return back()->withErrors(['password' => 'Your mobile verification expired. Please start again.']);
        }
        $phone = $verification->consume('reset');

        $user = User::where('phone', $phone)->firstOrFail();
        DB::table('users')->where('id', $user->id)->update([
            'password'          => Hash::make($request->password),
            'phone_verified_at' => now(),
            'remember_token'    => null, // log out "remember me" sessions on other devices
            'updated_at'        => now(),
        ]);

        return $this->loginAndRedirect($user->fresh(), $sms);
    }
}
