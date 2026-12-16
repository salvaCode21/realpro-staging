<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Inertia\Inertia;

/** One-time role pick for accounts created before roles existed. New sign-ups choose it at step 1. */
class RoleController extends Controller
{
    public function show(Request $request)
    {
        if ($request->user()->role) {
            return redirect()->route('dashboard');
        }

        return Inertia::render('Onboarding/Role', ['roleGroups' => config('roles.groups')]);
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'role' => ['required', Rule::in(RegisterController::roleKeys())],
        ], ['role.required' => 'Please choose a role.']);

        DB::table('users')->where('id', $request->user()->id)->update([
            'role' => $data['role'], 'updated_at' => now(),
        ]);

        return $request->user()->city
            ? redirect()->route('dashboard')
            : redirect()->route('profile.setup');
    }
}
