<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Services\SmsOtpSender;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class OtpController extends Controller
{
    public function verify(Request $request, SmsOtpSender $sms)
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

        // Owner's items 8/10 (23 Oct 2026): a guest who filled Sell/Lease Stage 1 without
        // logging in gets that exact draft claimed the moment they do log in, from any entry
        // point -- straight back into their own listing (the seller-mobile-verification OTP,
        // not this login OTP) rather than a generic dashboard/profile-setup landing. Checked
        // before profile-setup so resuming the thing they actually came to do isn't blocked on
        // an unrelated step.
        $pendingPropertyId = session('pending_guest_property_id');
        if ($pendingPropertyId) {
            $claimed = DB::table('properties')->where('id', $pendingPropertyId)->whereNull('seller_user_id')->exists();
            if ($claimed) {
                DB::table('properties')->where('id', $pendingPropertyId)->update([
                    'seller_user_id' => $userModel->id, 'is_guest_lead' => false, 'updated_at' => now(),
                ]);
                session()->forget('pending_guest_property_id');

                $sellerOtp = $sms->generateCode($phone);
                DB::table('users')->where('id', $userModel->id)->update([
                    'otp' => $sellerOtp, 'otp_expires_at' => now()->addMinutes(10), 'updated_at' => now(),
                ]);
                $sms->send($phone, $sellerOtp);

                return redirect()->route('sell.verify-otp', $pendingPropertyId)
                    ->with('status', 'Welcome back! Verify your mobile to continue your listing.');
            }
            session()->forget('pending_guest_property_id');
        }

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

    public function resend(Request $request, SmsOtpSender $sms)
    {
        $request->validate([
            'phone' => 'required',
        ]);

        $phone = '91' . $request->phone;

        $otp = $sms->generateCode($phone);

        DB::table('users')->where('phone', $phone)->update([
            'otp'            => $otp,
            'otp_expires_at' => now()->addMinutes(10),
            'updated_at'     => now(),
        ]);

        if (!$sms->send($phone, $otp)) {
            return back()->withErrors(['otp' => 'We could not resend the OTP by SMS. Please try again.']);
        }

        return back()->with('status', 'OTP resent.');
    }
}
