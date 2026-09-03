<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class OtpController extends Controller
{
    public function verify(Request $request)
    {
        $request->validate([
            'phone' => 'required',
            'otp'   => 'required|digits:6',
        ]);

        $phone = '91' . $request->phone;

        $user = DB::table('users')
            ->where('phone', $phone)
            ->where('otp', $request->otp)
            ->where('otp_expires_at', '>', now())
            ->first();

        if (!$user) {
            return back()->withErrors([
                'otp' => 'Invalid or expired OTP. Please try again.'
            ]);
        }

        // Clear OTP
        DB::table('users')->where('phone', $phone)->update([
            'otp'            => null,
            'otp_expires_at' => null,
            'updated_at'     => now(),
        ]);

        // Log the user in
        $userModel = \App\Models\User::where('phone', $phone)->first();
        Auth::login($userModel);

        // Clear session
        session()->forget('pending_phone');

        // Redirect based on profile completion
        if (!$user->city) {
            return redirect()->route('profile.setup');
        }

        // Add XP for first login
        if ($user->rounds_completed === 0) {
            DB::table('users')->where('phone', $phone)->increment('consensus_score', 10);
        }

        return redirect()->route('dashboard');
    }

    public function resend(Request $request)
    {
        $request->validate([
            'phone' => 'required',
        ]);

        $phone = '91' . $request->phone;

        $otp = str_pad(rand(0, 999999), 6, '0', STR_PAD_LEFT);

        DB::table('users')->where('phone', $phone)->update([
            'otp'            => $otp,
            'otp_expires_at' => now()->addMinutes(10),
            'updated_at'     => now(),
        ]);

        // TODO: Send via WhatsApp
        \Log::info("Resend OTP for {$phone}: {$otp}");

        return back()->with('status', 'OTP resent.');
    }
}
