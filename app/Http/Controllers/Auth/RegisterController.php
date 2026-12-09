<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class RegisterController extends Controller
{
    public function store(Request $request)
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
        $otp = str_pad(rand(0, 999999), 6, '0', STR_PAD_LEFT);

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

        // TODO: Send OTP via WhatsApp Business API
        // For now — log it for testing
        \Log::info("OTP for {$phone}: {$otp}");

        return redirect()->route('verify.otp', ['phone' => $request->phone]);
    }
}
