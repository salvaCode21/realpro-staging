<?php
namespace App\Jobs;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use App\Services\ConsensusEngineService;

class RecalculateConsensus implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    // 24 Nov 2026 -- generalised to run per-basket (DB/MH/MI), per the owner's restoration
    // of the original 3-basket design. $basket defaults to 'DB' so every existing call site
    // (WindowController's 48hr-window submit) keeps its original behaviour unchanged.
    public function __construct(public string $groupId, public int $round = 1, public string $basket = 'DB') {}

    public function handle(): void
    {
        $engine = new ConsensusEngineService();
        $questions = $engine->questionsForBasket($this->groupId, $this->basket);

        foreach ($questions as $question) {
            $t = $engine->tally($this->groupId, $question);
            $cosine = $engine->cosineConcentration($t['non_anchor_voters']);
            $driver = $engine->driverDecision($t);

            // 20 Nov 2026 audit finding, fixed here: the prior version seeded
            // $compatiblePct with $anchorPct and THEN summed every is_anchor_compatible
            // option into it again -- since the real seed data always flags the anchor
            // option itself as is_anchor_compatible=true, the anchor's own stake was
            // counted twice, inflating compatiblePct to roughly double the real
            // stake-weighted anchor %. A group at genuine 70% anchor alignment could
            // read as 140% and falsely resolve 20+ points under its real threshold,
            // skipping BATNA/MAQ entirely. Fixed: resolution now compares the real,
            // single-counted anchor_pct (from ConsensusEngineService::tally()) directly
            // against the threshold -- no separate "compatible" accumulator.
            $pinned = DB::table('group_question_thresholds')
                ->where('group_id', $this->groupId)->where('question_id', $question->id)
                ->value('consensus_threshold_pct');
            $threshold = $pinned ?? $question->consensus_threshold ?? 90;
            $resolved = $t['anchor_pct'] >= $threshold;

            DB::table('group_consensus')->updateOrInsert(
                ['group_id' => $this->groupId, 'question_id' => $question->id],
                [
                    'id' => $this->existingConsensusId($question->id) ?? \Illuminate\Support\Str::uuid()->toString(),
                    'anchor_pct' => $t['anchor_pct'],
                    'majority_option_id' => $t['majority_option_id'],
                    'majority_pct' => $t['majority_pct'],
                    'cosine_signal' => $cosine['score'],
                    'driver_decision' => $driver['driver'],
                    'mass_position' => $driver['mass_position'],
                    'updated_at' => now(),
                ]
            );
            if ($resolved) {
                DB::table('group_consensus')
                    ->where('group_id', $this->groupId)->where('question_id', $question->id)
                    ->update(['status' => 'resolved', 'resolved_at' => now()]);
            }
            Log::info("{$question->code} [{$this->basket}]: anchor={$t['anchor_pct']}% threshold={$threshold}% driver={$driver['driver']} resolved=" . ($resolved ? 'YES' : 'NO'));
        }

        if ($this->basket !== 'DB') {
            // MH/MI don't gate the group's own status machine -- only the DB basket
            // advances groups.status (matches the original 7-stage framework: Valuation Q
            // and Purchase Vote fire off DB consensus, MH/MI run as their own parallel
            // governance tracks).
            $unresolvedIds = DB::table('group_consensus')
                ->whereIn('question_id', $questions->pluck('id'))->where('group_id', $this->groupId)
                ->where('status', '!=', 'resolved')->pluck('question_id');

            if ($unresolvedIds->isEmpty()) return;

            if ($this->round === 1) {
                // KR1 just ran -- give it one persuasion pass before concluding anything.
                FireGoalEngine::dispatch($this->groupId, $this->round, $this->basket);
                return;
            }

            // Restored from the V15 MH-block's own header: "...R2 votes → R2 distribution →
            // R2 cosine → R2 driver → R2 KR / Final Proposition (if R1+R2 KR fails)". MH (and
            // MI, once unlocked) get exactly two persuasion rounds, not BATNA/MAQ -- if a
            // question is still unresolved after round 2, every non-anchor voter on it gets
            // the Final Proposition instead of a third, indefinite GOAL-engine pass.
            $this->fireFinalProposition($engine, $unresolvedIds->all());
            return;
        }

        $questionIds = $questions->pluck('id');
        $resolvedCount = DB::table('group_consensus')
            ->whereIn('question_id', $questionIds)->where('group_id', $this->groupId)
            ->where('status', 'resolved')->count();

        if ($questionIds->count() > 0 && $resolvedCount === $questionIds->count()) {
            $totalStake = DB::table('group_members')->where('group_id', $this->groupId)->where('status', 'active')->sum('stake_pct');
            DB::table('groups')->where('id', $this->groupId)->update(['status' => 'stake_reconciliation', 'updated_at' => now()]);
            Log::info("All DB questions resolved" . (round($totalStake, 2) >= 100 ? ", stake at 100%" : "") . " — group {$this->groupId} ready for stake reconciliation");
        } else {
            // 25 Nov 2026 -- the deadline-driven closure chain replaces this method's own old
            // "unresolved -> immediately re-fire GOAL" behaviour. Which, if anything, happens
            // next now depends on WHAT PHASE this recompute was called from (read off the
            // group's own current status, since this method itself never advances it blindly):
            //   - 'window_closed' (Check48hrWindow / WindowController::submit() just closed the
            //     window): the window's own persuasion is spent -- move to kr2_pending and let
            //     the 3-day clock (or an early member request) fire KR2's own GOAL round.
            //   - 'kr2' (a member revising mid-KR2-response-window): a live recompute is useful
            //     to catch early resolution, but must NOT jump the group forward on its own --
            //     CheckKr2Window's own deadline job is the only thing that closes this phase.
            //   - anything else: already progressed past this point by another path, or this
            //     recompute was itself speculative (e.g. a stale dispatch) -- do nothing further.
            $group = DB::table('groups')->where('id', $this->groupId)->first();
            if ($group && $group->status === 'window_closed') {
                DB::table('groups')->where('id', $this->groupId)->update([
                    'status' => 'kr2_pending', 'stage_entered_at' => now(), 'updated_at' => now(),
                ]);
                Log::info("Consensus not reached — group {$this->groupId} entering kr2_pending (3-day wait before KR2)");
            } else {
                Log::info("Consensus not reached — group {$this->groupId} recompute only (status={$group?->status}), no stage advance");
            }
        }

        (new \App\Services\ConsensusTimelineService())->fireConceptTriggers($this->groupId);
    }

    private function existingConsensusId(string $questionId): ?string
    {
        return DB::table('group_consensus')
            ->where('group_id', $this->groupId)->where('question_id', $questionId)
            ->value('id');
    }

    // Restored from Consensus_Engine_Closeout_Complete's own Final Proposition wording
    // ("...invited to revise your position to join the group consensus. If you are unable to
    // align, consensus will proceed with the aligned buyers. Your participation in subsequent
    // questions remains welcome.") Written once per non-anchor voter, round 5 -- distinct from
    // DB's BATNA (round 3)/MAQ (round 4), since MH/MI never go through those at all.
    private function fireFinalProposition(ConsensusEngineService $engine, array $questionIds): void
    {
        $members = DB::table('group_members')->where('group_id', $this->groupId)->where('status', 'active')->get();
        foreach ($questionIds as $qid) {
            $question = DB::table('db_questions')->where('id', $qid)->first();
            $t = $engine->tally($this->groupId, $question);
            $anchorName = $t['anchor_option']?->display_name ?? $question->label;
            foreach ($t['non_anchor_voters'] as $v) {
                $member = $members->firstWhere('id', $v['member_id']);
                if (!$member) continue;
                $text = "FINAL PROPOSITION — {$question->label}\n\n"
                    ."The group has reached near-consensus on this question (currently {$t['anchor_pct']}%, needs {$question->consensus_threshold}%). "
                    ."Your current position is the remaining gap. You are invited to revise your position to join the group consensus -- anchor position: {$anchorName}.\n\n"
                    ."If you are unable to align, consensus will proceed with the aligned buyers. Your participation in subsequent questions remains welcome.";
                DB::table('goal_assignments')->updateOrInsert(
                    ['group_id' => $this->groupId, 'member_id' => $member->id, 'question_id' => $qid, 'round' => 5],
                    ['id' => \Illuminate\Support\Str::uuid()->toString(), 'goal_code' => 'FPROP', 'goal_label' => 'Final Proposition',
                        'kr_text_id' => null, 'kr_text_final' => $text, 'dispatched' => false, 'voter_moved_after' => null,
                        'created_at' => now(), 'updated_at' => now()]
                );
            }
        }
        SendKrTexts::dispatch($this->groupId, 5);
        Log::info("Final Proposition fired for {$this->basket} group {$this->groupId} on ".count($questionIds)." question(s)");
    }
}
