<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class StakeFillController extends Controller
{
    // Shared "fill the gap to 100%" mechanism -- built 14 Oct 2026 per the
    // owner's design: any active member may voluntarily increase their own
    // stake, applied chronologically/real-time as requests arrive, each one
    // capped against whatever gap remains AT THAT MOMENT so the request that
    // closes the gap is automatically capped to land exactly on 100%. Used
    // both for a group-formation/interest-approval shortfall and for the
    // gap a MAQ Phase-3 exclusion leaves behind. If nobody fills the gap,
    // nothing is forced -- the group simply stays open for new members via
    // the existing property_interests approval pipeline.
    public function store(Request $request, string $groupId)
    {
        $request->validate(['increase_pct' => 'required|numeric|min:0.01']);

        $user = Auth::user();

        DB::transaction(function () use ($request, $groupId, $user) {
            $members = DB::table('group_members')
                ->where('group_id', $groupId)
                ->where('status', 'active')
                ->lockForUpdate()
                ->get();

            $member = $members->firstWhere('user_id', $user->id);
            if (!$member) abort(403);

            $total = $members->sum('stake_pct');
            $gap = round(100 - $total, 2);
            if ($gap <= 0) abort(422, 'This group already holds 100% stake — nothing to fill.');

            $applied = min((float) $request->increase_pct, $gap);

            $group = DB::table('groups')->where('id', $groupId)->first();
            $newStakePct = $member->stake_pct + $applied;
            $newStakeInr = $group->property_cost ? ($newStakePct / 100) * $group->property_cost : null;

            DB::table('group_members')->where('id', $member->id)->update([
                'stake_pct' => $newStakePct,
                'stake_inr' => $newStakeInr,
                'updated_at' => now(),
            ]);

            if (round($total + $applied, 2) >= 100 && $group->status === 'stake_reconciliation') {
                DB::table('groups')->where('id', $groupId)->update(['status' => 'active', 'updated_at' => now()]);
            }
        });

        return back()->with('status', 'Stake increase applied.');
    }
}
