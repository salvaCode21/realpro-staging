<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

/**
 * 27 Dec 2026 -- the role picker is gone (owner: "on onboarding user should be buyer directly").
 * Any account that still has no role (created before roles existed) simply becomes a Buyer.
 * The old /onboarding/role address is kept so bookmarks/redirects still land somewhere sensible.
 */
class RoleController extends Controller
{
    /** Give a role-less (non-admin) account the default Buyer role. */
    public static function ensureDefault($user): void
    {
        if ($user && !$user->role && !$user->is_admin) {
            DB::table('users')->where('id', $user->id)->whereNull('role')->update(['role' => 'buyer', 'updated_at' => now()]);
            $user->role = 'buyer';
        }
    }

    public function show(Request $request)
    {
        self::ensureDefault($request->user());

        return $request->user()->city
            ? redirect()->route('dashboard')
            : redirect()->route('profile.setup');
    }
}
