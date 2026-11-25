<?php

namespace App\Http\Controllers;

use App\Traits\RecordsVoteHistory;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class StakeFillController extends Controller
{
    use RecordsVoteHistory;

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
    private function allQuestionsResolved(string $groupId): bool
    {
        $questionIds = DB::table('db_questions')
            ->where('basket', 'DB')->where('is_active', true)
            ->where(function ($q) use ($groupId) { $q->whereNull('group_id')->orWhere('group_id', $groupId); })
            ->pluck('id');
        if ($questionIds->isEmpty()) return false;

        $resolvedCount = DB::table('group_consensus')->where('group_id', $groupId)->whereIn('question_id', $questionIds)->where('status', 'resolved')->count();
        return $resolvedCount === $questionIds->count();
    }
}
