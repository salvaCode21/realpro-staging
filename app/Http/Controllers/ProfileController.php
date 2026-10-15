<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class ProfileController extends Controller
{
    public function store(Request $request)
    {
        $request->validate([
            'liquidity_tier'      => 'required|integer|between:1,4',
            'investment_interest' => 'required|integer|between:1,3',
            'joint_preference'    => 'required|integer|between:1,3',
            'ui_flow_preference'  => 'required|in:classic,swipe',
        ]);

        DB::table('users')->where('id', Auth::id())->update([
            'liquidity_tier'      => $request->liquidity_tier,
            'investment_interest' => $request->investment_interest,
            'joint_preference'    => $request->joint_preference,
            'ui_flow_preference'  => $request->ui_flow_preference,
            'updated_at'          => now(),
        ]);

        // Add XP for completing profile
        DB::table('users')->where('id', Auth::id())->update([
            'consensus_score' => DB::raw('consensus_score + 50'),
        ]);

        return redirect()->route('dashboard');
    }
}
