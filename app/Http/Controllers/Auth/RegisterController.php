<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Services\SmsOtpSender;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class RegisterController extends Controller
{
    public function store(Request $request, SmsOtpSender $sms)
    {
        $request->validate([
            'name'  => 'required|string|min:2|max:100',
            'phone' => 'required|digits:10',
            'city'  => 'required|string|min:2|max:50',
        ]);

        $phone = '91' . $request->phone;

        // Check if user exists
        $user = DB::table('users')->where('phone', $phone)->first();

        if (!$user) {
            // Create new user
            DB::table('users')->insert([
                'id'         => Str::uuid()->toString(),
                'name'       => $request->name,
                'phone'      => $phone,
                'city'       => $request->city,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        } else {
            // Update name and city
            DB::table('users')->where('phone', $phone)->update([
                'name'       => $request->name,
                'city'       => $request->city,
                'updated_at' => now(),
            ]);
        }

        // Generate OTP
        $otp = $sms->generateCode($phone);

        // Store OTP in DB
        DB::table('users')->where('phone', $phone)->update([
            'otp'            => $otp,
            'otp_expires_at' => now()->addMinutes(10),
            'updated_at'     => now(),
        ]);

        // Store phone in session (kept as a fallback only — see the 9 Dec 2026 fix note on
        // the GET /verify-otp route: a session read-back failure here made every OTP
        // verification fail with an empty phone number, regardless of the code typed).
        session(['pending_phone' => $request->phone]);

        if (!$sms->send($phone, $otp)) {
            return back()->withErrors(['phone' => 'We could not send the OTP by SMS. Please try again.']);
        }

        return redirect()->route('verify.otp', ['phone' => $request->phone]);
    }
}
