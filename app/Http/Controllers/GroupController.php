<?php

namespace App\Http\Controllers;

use App\Traits\ComputesNextAction;
use App\Traits\RecordsVoteHistory;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;

class GroupController extends Controller
{
    use ComputesNextAction, RecordsVoteHistory;

    public function show($id)
    {
        $user = Auth::user();
        $group = DB::table('groups')->where('id', $id)->first();
        if (!$group) abort(404);

        $member = DB::table('group_members')
            ->where('group_id', $id)
            ->where('user_id', $user->id)
            ->first();
        // Found 19 Oct 2026, live production testing: admin is never a group_members row
        // (same as the seller, confirmed elsewhere in this codebase) -- this hard-aborted
        // 403 on EVERY group page for the admin account, on every group, with no bypass at
        // all. Admin gets read-only oversight access instead; $member stays null for them,
        // handled null-safely below and in ComputesNextAction::resolveNextActionForMember().
        if (!$member && !$user->is_admin) abort(403);

        $members = DB::table('group_members')
            ->where('group_id', $id)
            ->get()
            ->map(function($m) use ($user, $id) {
                $voted = DB::table('votes')
                    ->where('group_id', $id)
                    ->where('member_id', $m->id)
                    ->where('round', 1)
                    ->exists();
                return [
                    'id'          => $m->id,
                    'label'       => $m->anonymous_label,
                    'stake_pct'   => $m->stake_pct,
                    'status'      => $m->status,
                    'is_you'      => $m->user_id === $user->id,
                    'vote_status' => $voted ? 'voted' : 'pending',
                ];
            });

        $propertyLink = DB::table('property_links')
            ->where('group_id', $id)
            ->where('is_selected', true)
            ->first();

        // Found 19 Oct 2026 during live production testing: GroupHome's own PROPERTY block only
        // ever checked the legacy admin-curated property_links table, left over from before the
        // real Seller Listing Pipeline / "Want to Invest" flow existed. Every group formed the
        // real way (AdminController::approveInterest(), which correctly sets groups.property_id)
        // showed "No property selected yet" regardless -- confirmed live, this group's own
        // property_id was correctly set the whole time, the page just never looked at it. Falls
        // back to the real properties table when there's no legacy link row, which is now the
        // common case, not the legacy one.
        $realProperty = $group->property_id
            ? DB::table('properties')->where('id', $group->property_id)->first()
            : null;

        // Moved 19 Oct 2026 into the shared ComputesNextAction trait so GroupHome's own
        // next_action and the Dashboard's "Your Actions" feed can never disagree about what a
        // given member should see for a given group.
        $nextAction = $this->resolveNextActionForMember($group, $member->id ?? null);

        return Inertia::render('GroupHome', [
            'group' => [
                'id'            => $group->id,
                'name'          => $group->name,
                'status'        => $group->status,
                'property_cost' => $group->property_cost,
                'members'       => $members,
                'property_link' => $propertyLink,
                'property'      => $realProperty ? [
                    'id'              => $realProperty->id,
                    'reference_code'  => $realProperty->reference_code,
                    'city'            => $realProperty->city,
                    'property_type'   => $realProperty->property_type,
                    'property_sub_type' => $realProperty->property_sub_type,
                    'price_lacs'      => $realProperty->expected_price_lacs,
                ] : null,
                'next_action'   => $nextAction,
                // 3-stage legal document system, 18 Oct 2026 -- a persistent entry point once
                // the Stage 1 Consensus Record exists, independent of next_action's own
                // single-step-at-a-time prompt (e.g. once status moves past 'seller_discussion'
                // to 'communications'/'llp_formation'/'agreement', next_action no longer points
                // here at all, but the documents themselves are still reachable).
                'has_accord_record' => DB::table('accord_records')->where('group_id', $id)->exists(),
                // Form Your own Group, 25 Oct 2026 -- a founding member who was auto-seeded by
                // admin's approval of a self-formed-group proposal must explicitly confirm their
                // pledged stake before the group can be permitted to vote (AdminController::
                // permitGroup()'s own gate checks the same stake_confirmed_at column). $member is
                // null for admin/seller viewers, handled null-safely here same as elsewhere.
                'needs_stake_confirmation' => $member && !$member->stake_confirmed_at
                    && DB::table('self_formed_group_proposal_members')->where('user_id', $user->id)
                        ->whereIn('proposal_id', function ($q) use ($id) {
                            $q->select('id')->from('self_formed_group_proposals')->where('group_id', $id);
                        })->exists(),
            ],
        ]);
    }

    public function confirmStake($id)
    {
        $user = Auth::user();
        $member = DB::table('group_members')->where('group_id', $id)->where('user_id', $user->id)->first();
        if (!$member) abort(403);

        DB::table('group_members')->where('id', $member->id)->update(['stake_confirmed_at' => now(), 'updated_at' => now()]);
        $this->recordVoteHistory($id, $member->id, null, null, null, 'stake_confirmed', (string) $member->stake_pct);

        return back()->with('status', 'Your pledged stake is confirmed.');
    }
}
