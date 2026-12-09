<?php

namespace App\Http\Controllers;

use App\Traits\RecordsVoteHistory;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class StakeFillController extends Controller
{
    use RecordsVoteHistory;

    // Shared "increase your own stake" mechanism -- built 14 Oct 2026 per the owner's
    // original design as a gap-to-100% fill, capped to whatever gap remained at that
    // moment. 9 Dec 2026 -- owner correction: no stake ceiling, ever, anywhere in this
    // app (the only real restriction anywhere is the 20-member headcount cap). An
    // active member's own increase request is now applied in full, unconditionally --
    // never capped to a "remaining gap," and never refused just because the group is
    // already at or past 100% (consensus/MAQ/exit are what thin a group's membership
    // back down, same as at admission -- see AdminController::approveInterest()).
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

            // Still used below (line ~90) to check whether this fill brings the group's
            // running total to/past 100% -- that's a trigger check, not a cap; $applied
            // itself is never reduced to fit it.
            $total = $members->sum('stake_pct');
            $applied = (float) $request->increase_pct;

            $group = DB::table('groups')->where('id', $groupId)->first();
            $newStakePct = $member->stake_pct + $applied;
            $newStakeInr = $group->property_cost ? ($newStakePct / 100) * $group->property_cost : null;

            DB::table('group_members')->where('id', $member->id)->update([
                'stake_pct' => $newStakePct,
                'stake_inr' => $newStakeInr,
                'updated_at' => now(),
            ]);

            // Fixed 14 Oct 2026 -- stake-fill requests wrote nothing to
            // vote_history, so a share change had no audit trail at all.
            $this->recordVoteHistory(
                $groupId,
                $member->id,
                null,
                null,
                null,
                'stake_change',
                sprintf('%s -> %s', $member->stake_pct, $newStakePct)
            );

            // 25 Nov 2026 -- a fill while the group sits at consensus_stalled is exactly the
            // "Share Increase trigger conditions met" path out of a MAQ failure -- a raised
            // stake can itself push an aligned bloc's anchor_pct over threshold, so re-run the
            // DB-basket recompute and let it decide whether this actually resolves anything,
            // rather than silently leaving the group stuck once someone has acted.
            //
            // Real bug caught re-checking this exact line: an earlier version of this fix set
            // status='maq' here (without stamping stage_entered_at) purely to stop
            // RecalculateConsensus's own "else" branch from misreading the status as
            // 'window_closed' and wrongly jumping the group back to kr2_pending. But leaving
            // status at 'maq' with a STALE stage_entered_at (from whenever the group originally
            // entered consensus_stalled, possibly days earlier) meant CheckMaqWindow's very next
            // run would see MAQ's response window as already expired and immediately re-run
            // the forced-reservation logic a second time. Simplest correct fix: don't touch
            // status at all here. 'consensus_stalled' isn't 'window_closed' either, so
            // RecalculateConsensus's else-branch already no-ops correctly without any
            // intermediate flip -- and its own "if all resolved" branch (unconditional) still
            // advances the group the moment this fill actually resolves things.
            $wasStalled = $group->status === 'consensus_stalled';
            if ($wasStalled) {
                (new \App\Jobs\RecalculateConsensus($groupId, 4, 'DB'))->handle();
                // 'stall_fill_retry' -- vote_history.response_type is varchar(20); the obvious
                // longer name overflowed it, same class of bug caught once already in this
                // exact column (see VoterController's own 'maq_consent' comment).
                $this->recordVoteHistory($groupId, $member->id, null, null, null, 'stall_fill_retry', 'retried');
                $group = DB::table('groups')->where('id', $groupId)->first();
            }

            if (round($total + $applied, 2) >= 100 && $group->status === 'stake_reconciliation') {
                // Fixed 14 Oct 2026 -- found during a fact-check pass: FireMaq's
                // reserveForQuestion() sets groups.status='stake_reconciliation' the moment ANY
                // single DB question's exclusion happens, independent of whether OTHER
                // questions are resolved yet (unlike RecalculateConsensus's own transition into
                // this status, which already requires all of them). Without this check, filling
                // the gap from a single early question's exclusion would prematurely flip the
                // group to 'seller_discussion' -- signalling "ready for buy process" while DB2/
                // DB3 might still be unresolved. Only advance once every applicable question has
                // actually resolved.
                if ($this->allQuestionsResolved($groupId)) {
                    // 24 Nov 2026 -- Purchase Vote restored (owner decision, reversing the 14
                    // Oct retirement): DB consensus + 100% stake no longer jump straight to
                    // seller_discussion. They now open Valuation Q first, then Purchase Vote;
                    // only a real GO vote there fires GenerateAccordCard and opens seller
                    // discussion. See VoterController::purchaseVoteSubmit().
                    DB::table('groups')->where('id', $groupId)->update(['status' => 'valuation', 'updated_at' => now()]);
                    \App\Jobs\FireValuationQ::dispatch($groupId);
                }
            }
        });

        // 25 Nov 2026 -- a stake change is exactly the kind of event Concept (i)/(ii) need to
        // re-check (it can newly cross the 40%-tendered floor, or change who's aligned).
        (new \App\Services\ConsensusTimelineService())->fireConceptTriggers($groupId);

        return back()->with('status', 'Stake increase applied.');
    }

    // 24 Nov 2026 -- scoped to the DB basket specifically (the deal-breaker set). MH/MI run as
    // their own parallel governance tracks and don't gate this transition.
    // 27 Nov 2026 -- delegates to ConsensusEngineService::allQuestionsResolved(), the single
    // canonical copy of this check (FireValuationQ had its own separate, stale DB2/DB3-only
    // copy -- fixed to call the same shared method so the two can never drift apart again).
    private function allQuestionsResolved(string $groupId): bool
    {
        return (new \App\Services\ConsensusEngineService())->allQuestionsResolved($groupId, 'DB');
    }
}
