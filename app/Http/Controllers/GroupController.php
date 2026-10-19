<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;

class GroupController extends Controller
{
    public function show($id)
    {
        $user = Auth::user();
        $group = DB::table('groups')->where('id', $id)->first();
        if (!$group) abort(404);

        $member = DB::table('group_members')
            ->where('group_id', $id)
            ->where('user_id', $user->id)
            ->first();
        if (!$member) abort(403);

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

        $nextAction = $this->getNextAction($group->status, $id);

        // Found 19 Oct 2026, live testing: getNextAction() keys purely off the group's own
        // status, which a member joining LATE (via a new property_interests approval closing
        // a stake gap after KR1 has already fired/moved on -- a real, supported path, see
        // StakeFillController's own design) would never see reflected. They'd be shown
        // whatever dead-end message the group's current stage carries (e.g. "GOAL Guidance
        // sent"), with no link to cast the KR1 vote they've never had a chance to cast.
        // Override for this one member only, regardless of the group's overall stage --
        // VoteController::store() was fixed the same day to no longer clobber group status
        // when it records this kind of catch-up vote.
        $hasVotedKr1 = DB::table('votes')
            ->where('group_id', $id)
            ->where('member_id', $member->id)
            ->where('round', 1)
            ->exists();
        if (!$hasVotedKr1 && $group->status !== 'forming') {
            $nextAction = ['label' => 'Cast Your KR1 Vote →', 'url' => "/groups/{$id}/vote", 'btn' => true];
        }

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
            ],
        ]);
    }

    private function getNextAction($status, $groupId)
    {
        return match($status) {
            'forming'       => ['label' => 'Waiting for admin to permit group', 'url' => null, 'btn' => false],
            'active'        => ['label' => 'Start Voting →', 'url' => "/groups/{$groupId}/vote", 'btn' => true],
            'voting'        => ['label' => 'Continue Voting →', 'url' => "/groups/{$groupId}/vote", 'btn' => true],
            'polis_shown'   => ['label' => 'View Values Reveal →', 'url' => "/groups/{$groupId}/polis", 'btn' => true],
            'doodle_shown'  => ['label' => 'View Position Map →', 'url' => "/groups/{$groupId}/position-map", 'btn' => true],
            'window_open'   => ['label' => 'Open 48hr Window →', 'url' => "/groups/{$groupId}/window", 'btn' => true],
            'window_closed' => ['label' => 'GOAL Engine Processing — check WhatsApp', 'url' => null, 'btn' => false],
            'goal_fired'    => ['label' => 'KR Guidance sent — check WhatsApp', 'url' => null, 'btn' => false],
            'kr2'           => ['label' => 'Cast KR2 Vote →', 'url' => "/groups/{$groupId}/vote", 'btn' => true],
            'batna'         => ['label' => 'BATNA Round — check WhatsApp', 'url' => "/groups/{$groupId}/batna", 'btn' => true],
            'maq'           => ['label' => 'MAQ — Answer Required →', 'url' => "/groups/{$groupId}/maq", 'btn' => true],
            // Both URLs below were wrong (404) -- fixed 14 Oct 2026 to match
            // the real routes in routes/web.php.
            'reserve_list'  => ['label' => 'You are on Reserve List — tap to view →', 'url' => "/groups/{$groupId}/reserve-list", 'btn' => true],
            'stake_reconciliation' => ['label' => 'Stake Reconciliation — check WhatsApp', 'url' => null, 'btn' => false],
            'valuation'     => ['label' => 'Valuation Q — Vote Now →', 'url' => "/groups/{$groupId}/valuation", 'btn' => true],
            'purchase_vote' => ['label' => 'Cast Purchase Vote →', 'url' => "/groups/{$groupId}/purchase-vote", 'btn' => true],
            // Built 14 Oct 2026 -- consensus resolved + stake back at 100%, no second vote
            // (Purchase Vote retired). Seller joins the chat once admin admits them.
            'seller_discussion' => ['label' => 'Deal Negotiation — Open Group Chat →', 'url' => "/groups/{$groupId}/chat", 'btn' => true],
            'communications'=> ['label' => 'Group Communications in progress', 'url' => null, 'btn' => false],
            'llp_formation' => ['label' => 'LLP-SPV Formation in progress', 'url' => null, 'btn' => false],
            'agreement'     => ['label' => 'Agreement and Payment →', 'url' => null, 'btn' => false],
            'complete'      => ['label' => 'View Accord Card →', 'url' => "/groups/{$groupId}/accord", 'btn' => true],
            default         => ['label' => 'Next step coming soon', 'url' => null, 'btn' => false],
        };
    }
}
