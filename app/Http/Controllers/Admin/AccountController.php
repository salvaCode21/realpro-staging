<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Services\AdminAccess;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rules\Password;
use Inertia\Inertia;

/** "My account" for any admin (19 Dec 2026): see your role and change your own password. */
class AccountController extends Controller
{
    public function show(Request $request)
    {
        $u = $request->user();
        $access = AdminAccess::forUser($u);
        $permissions = DB::table('admin_permissions')->whereIn('key', $access['permissions'])->orderBy('sort_order')
            ->get(['name', 'group_name', 'description']);

        return Inertia::render('Admin/Account', [
            'me' => ['name' => $u->name, 'username' => $u->username, 'email' => $u->email, 'role' => $access['role']?->name],
            'permissions' => $permissions,
        ]);
    }

    public function password(Request $request)
    {
        $data = $request->validate([
            'current_password' => 'required|string',
            'password' => ['required', 'confirmed', 'different:current_password', Password::min(10)->letters()->numbers()],
        ], ['password.different' => 'The new password must be different from the current one.']);

        $u = $request->user();
        if (!$u->password || !Hash::check($data['current_password'], $u->password)) {
            return back()->withErrors(['current_password' => 'Your current password is incorrect.']);
        }

        DB::table('users')->where('id', $u->id)->update(['password' => Hash::make($data['password']), 'remember_token' => null, 'updated_at' => now()]);
        AdminAccess::log($u->id, 'staff.password_changed', 'user', $u->id, ['by' => 'self'], $request);

        return back()->with('status', 'Your password has been changed.');
    }
}
