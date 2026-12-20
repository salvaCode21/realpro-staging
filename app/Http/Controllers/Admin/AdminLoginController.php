<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Services\AdminAccess;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Inertia\Inertia;

/**
 * Admin login with Admin ID + password, no OTP (19 Dec 2026). Only active admins with an
 * Admin ID can use it. Users still log in at /login with mobile + password.
 */
class AdminLoginController extends Controller
{
    public function show()
    {
        return Inertia::render('Admin/Login');
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'username' => 'required|string|max:40',
            'password' => 'required|string|max:200',
        ]);

        $user = \App\Models\User::whereRaw('lower(username) = ?', [mb_strtolower(trim($data['username']))])->first();

        // Same message for every failure so the form doesn't reveal which IDs exist.
        if (!$user || !$user->password || !Hash::check($data['password'], $user->password)) {
            AdminAccess::log(null, 'admin.login_failed', 'user', $user?->id, ['username' => trim($data['username'])], $request);
            return back()->withErrors(['form' => 'Incorrect Admin ID or password.']);
        }
        if (!$user->is_admin) {
            AdminAccess::log(null, 'admin.login_blocked', 'user', $user->id, ['reason' => 'not an active admin'], $request);
            return back()->withErrors(['form' => 'This admin account is deactivated. Contact a Super Admin.']);
        }

        Auth::login($user);
        $request->session()->regenerate();
        DB::table('users')->where('id', $user->id)->update(['last_admin_login_at' => now()]);
        AdminAccess::log($user->id, 'admin.login', 'user', $user->id, [], $request);

        return redirect()->intended('/admin');
    }
}
