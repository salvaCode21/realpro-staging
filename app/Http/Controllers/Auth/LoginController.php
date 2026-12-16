<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Services\SmsOtpSender;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Inertia\Inertia;

/** Mobile number + password login (onboarding v2, 15 Dec 2026). */
class LoginController extends Controller
{
    use RedirectsAfterLogin;

    public function show()
    {
        return Inertia::render('Login');
    }

    public function store(Request $request, SmsOtpSender $sms)
    {
        $data = $request->validate([
            'phone'    => ['required', 'regex:/^[6-9]\d{9}$/'],
            'password' => 'required|string|max:200',
        ], ['phone.regex' => 'Enter your 10-digit mobile number.']);

        $user = User::where('phone', '91' . $data['phone'])->first();

        if (!$user) {
            return back()->withErrors(['phone' => 'No account found with this number.']);
        }

        // Accounts from before passwords existed: verify the mobile once and set a password.
        if (!$user->getAuthPassword()) {
            return back()->withErrors([
                'needs_password' => "Your account doesn't have a password yet. Verify your mobile once to create one.",
            ]);
        }

        if (!Hash::check($data['password'], $user->getAuthPassword())) {
            return back()->withErrors(['password' => 'Incorrect password. Please try again.']);
        }

        return $this->loginAndRedirect($user, $sms);
    }

    public function destroy(Request $request)
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect('/');
    }
}
