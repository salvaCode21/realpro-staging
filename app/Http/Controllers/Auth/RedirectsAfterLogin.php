<?php

namespace App\Http\Controllers\Auth;

use App\Models\User;
use App\Services\SmsOtpSender;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

/**
 * Shared "user is authenticated, log them in and send them on" step for sign-up, password
 * login and password reset. Keeps the pre-existing post-login behaviour (guest draft listing
 * claim, profile setup, first-login XP) and adds the role check.
 */
trait RedirectsAfterLogin
{
    protected function loginAndRedirect(User $user, SmsOtpSender $sms)
    {
        Auth::login($user, true);
        request()->session()->regenerate();

        $row = DB::table('users')->where('id', $user->id)->first();

        // Owner's items 8/10 (23 Oct 2026): a guest who filled Sell/Lease Stage 1 without
        // logging in gets that exact draft claimed the moment they do log in, from any entry
        // point -- straight back into their own listing (the seller-mobile-verification OTP,
        // not this login) rather than a generic dashboard/profile-setup landing.
        $pendingPropertyId = session('pending_guest_property_id');
        if ($pendingPropertyId) {
            $claimed = DB::table('properties')->where('id', $pendingPropertyId)->whereNull('seller_user_id')->exists();
            if ($claimed) {
                DB::table('properties')->where('id', $pendingPropertyId)->update([
                    'seller_user_id' => $user->id, 'is_guest_lead' => false, 'updated_at' => now(),
                ]);
                session()->forget('pending_guest_property_id');

                $sellerOtp = $sms->generateCode($row->phone);
                DB::table('users')->where('id', $user->id)->update([
                    'otp' => $sellerOtp, 'otp_expires_at' => now()->addMinutes(10), 'updated_at' => now(),
                ]);
                $sms->send($row->phone, $sellerOtp);

                return redirect()->route('sell.verify-otp', $pendingPropertyId)
                    ->with('status', 'Welcome back! Verify your mobile to continue your listing.');
            }
            session()->forget('pending_guest_property_id');
        }

        // Existing users from before roles existed pick one now (admins are exempt).
        if (!$row->role && !$row->is_admin) {
            return redirect()->route('onboarding.role');
        }

        if (!$row->city) {
            return redirect()->route('profile.setup');
        }

        // Add XP for first login (unchanged behaviour)
        if ($row->rounds_completed === 0) {
            DB::table('users')->where('id', $user->id)->increment('consensus_score', 10);
        }

        return redirect()->intended(route('dashboard'));
    }
}
