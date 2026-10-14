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
                    // 'seller_discussion' already existed in the enum (unused, zero writers,
                    // already labeled "Seller Discussion" in Dashboard.vue) -- exactly the right
                    // existing value for the post-reconciliation buy process, not 'active'
                    // (which already means "fresh group, start voting" in
                    // GroupController::getNextAction() -- reusing it here would have shown the
                    // wrong message on screen).
                    DB::table('groups')->where('id', $groupId)->update(['status' => 'seller_discussion', 'updated_at' => now()]);
                    $this->maybeFireAccordCard($groupId);
                }
            }
        });

        return back()->with('status', 'Stake increase applied.');
    }

    private function allQuestionsResolved(string $groupId): bool
    {
        $questionIds = DB::table('db_questions')
            ->whereNotIn('code', ['VAL', 'PUR'])
            ->where(function ($q) use ($groupId) { $q->whereNull('group_id')->orWhere('group_id', $groupId); })
            ->pluck('id');
        if ($questionIds->isEmpty()) return false;

        $resolvedCount = DB::table('group_consensus')->where('group_id', $groupId)->whereIn('question_id', $questionIds)->where('status', 'resolved')->count();
        return $resolvedCount === $questionIds->count();
    }

    // Built 14 Oct 2026 -- Purchase Vote is retired (owner decision, see CLAUDE.md Still Open
    // #15): the buy decision is the moment DB consensus resolves AND stake is back at 100%, not
    // a separate GO/NO-GO poll. This is now where GenerateAccordCard dispatches from, instead of
    // purchaseVoteSubmit(). Guarded against double-dispatch by checking no accord_records row
    // exists yet for this group.
    private function maybeFireAccordCard(string $groupId): void
    {
        if (DB::table('accord_records')->where('group_id', $groupId)->exists()) return;

        \App\Jobs\GenerateAccordCard::dispatch($groupId);
    }
}
