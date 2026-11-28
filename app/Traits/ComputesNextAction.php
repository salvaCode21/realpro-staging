<?php

namespace App\Traits;

use Illuminate\Support\Facades\DB;

// Extracted 19 Oct 2026 from GroupController's own private getNextAction() so the same
// status-to-action mapping can be reused by the Dashboard's "Your Actions" feed without the
// two drifting out of sync -- exactly the "specified once, built twice" pattern this project
// has repeatedly found and avoided elsewhere.
trait ComputesNextAction
{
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
            // 25 Nov 2026 -- kr2_pending/batna_pending are the real "waiting on the clock (or
            // request it early)" states; 'kr2' now routes to the window screen (which serves
            // KR2's own real round=3 response window, see WindowController), not the plain
            // KR1 vote screen it pointed at before this build.
            'kr2_pending'   => ['label' => 'KR2 starts soon — Request KR2 Now →', 'url' => "/groups/{$groupId}/window", 'btn' => true],
            'kr2'           => ['label' => 'Revise Your Position (KR2) →', 'url' => "/groups/{$groupId}/window", 'btn' => true],
            'batna_pending' => ['label' => 'BATNA starts soon — Request BATNA Now →', 'url' => "/groups/{$groupId}/batna", 'btn' => true],
            'batna'         => ['label' => 'BATNA Round — check WhatsApp', 'url' => "/groups/{$groupId}/batna", 'btn' => true],
            'maq'           => ['label' => 'MAQ — Answer Required →', 'url' => "/groups/{$groupId}/maq", 'btn' => true],
            'consensus_stalled' => ['label' => 'Consensus Not Succeeding — View Status →', 'url' => "/groups/{$groupId}/chat", 'btn' => true],
            'reserve_list'  => ['label' => 'You are on Reserve List — tap to view →', 'url' => "/groups/{$groupId}/reserve-list", 'btn' => true],
            'stake_reconciliation' => ['label' => 'Stake Reconciliation — check WhatsApp', 'url' => null, 'btn' => false],
            'valuation'     => ['label' => 'Valuation Q — Vote Now →', 'url' => "/groups/{$groupId}/valuation", 'btn' => true],
            'purchase_vote' => ['label' => 'Cast Purchase Vote →', 'url' => "/groups/{$groupId}/purchase-vote", 'btn' => true],
            'seller_discussion' => ['label' => 'Deal Negotiation — Open Group Chat →', 'url' => "/groups/{$groupId}/chat", 'btn' => true],
            'communications'=> ['label' => 'Group Communications in progress', 'url' => null, 'btn' => false],
            // 26 Nov 2026 -- was "LLP-SPV Formation in progress", leftover wording from the
            // pre-restoration question this status was written against -- see
            // AdminController::triggerLlp()'s own matching fix.
            'llp_formation' => ['label' => 'Entity Formation in progress', 'url' => null, 'btn' => false],
            'agreement'     => ['label' => 'Agreement and Payment →', 'url' => null, 'btn' => false],
            'complete'      => ['label' => 'View Accord Card →', 'url' => "/groups/{$groupId}/accord", 'btn' => true],
            default         => ['label' => 'Next step coming soon', 'url' => null, 'btn' => false],
        };
    }

    // Found 19 Oct 2026, live testing: a member who hasn't cast their KR1 vote yet must always
    // be offered it, regardless of the group's overall stage -- a late joiner via a
    // stake-fill-closing property_interests approval after KR1 has already fired is a real,
    // supported path (StakeFillController's own design), not a misuse. Shared here so
    // GroupController::show() and the Dashboard's actionables feed can never show two different
    // answers for the same member/group.
    private function resolveNextActionForMember($group, $memberId)
    {
        $nextAction = $this->getNextAction($group->status, $group->id);

        // Found 19 Oct 2026: an admin viewing a group they're not a member of (see
        // GroupController::show()'s admin bypass) has no real $memberId -- skip the
        // late-joiner override entirely rather than wrongly telling admin "Cast Your
        // KR1 Vote", which they have no vote to cast.
        if (!$memberId) {
            return $nextAction;
        }

        $hasVotedKr1 = DB::table('votes')
            ->where('group_id', $group->id)
            ->where('member_id', $memberId)
            ->where('round', 1)
            ->exists();

        if (!$hasVotedKr1 && $group->status !== 'forming') {
            $nextAction = ['label' => 'Cast Your KR1 Vote →', 'url' => "/groups/{$group->id}/vote", 'btn' => true];
        }

        return $nextAction;
    }
}
