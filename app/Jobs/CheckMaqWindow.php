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
use App\Services\ConsensusTimelineService;

// 25 Nov 2026 -- forced closure of MAQ's response period, per the owner's own wording this
// session: "MAQ failure means... the members are rigid about their voting and are not relaxing
// on their voting. Then the reserve list shall be considered." VoterController::evaluateMaq()
// still resolves a question live, the moment enough YES responses land (and never forces
// anyone) -- this job is what's genuinely new: once config('consensus.maq_response_hours')
// (default 72) passes with the combined accept-stake still short, anyone who hasn't said YES
// by then (an explicit NO, or simply never responding) is read as rigid and FORCIBLY moved to
// Reserve List -- a deadline-only escalation the live, voluntary-only path never does.
//
// Real correctness point found while testing a harder scenario (a mix of rigid non-responders
// AND members who said MAQ-yes but never actually moved their own vote to anchor): resolving
// this must reuse the SAME "aligned + yes" stake formula VoterController::evaluateMaq() already
// uses, not a plain tally()/anchor_pct recompute -- a yes-accepter stays bound by the majority
// without having to change their recorded vote, so a naive anchor_pct check would wrongly still
// see them as "off anchor" and understate resolution.
//
// And a forced reservation can't be unconditional either: if the rigid bloc is too large,
// forcibly reserving all of it could let a small minority dictate to a majority -- exactly what
// the pre-existing min_consensus_bloc_pct floor (from the original MAQ design) already guards
// against. Reusing it here: reservation only proceeds if the remaining (non-rigid) stake would
// still be >= that floor; otherwise this is the genuine failure case and nobody is moved.
class CheckMaqWindow implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public function handle(): void
    {
        $engine = new ConsensusEngineService();
        $timeline = new ConsensusTimelineService();
        $responseHours = (int) config('consensus.maq_response_hours', 72);

        foreach (DB::table('groups')->where('status', 'maq')->get() as $group) {
            if (!$group->stage_entered_at) continue;
            $elapsedHours = now()->diffInHours(\Carbon\Carbon::parse($group->stage_entered_at), true);
            if ($elapsedHours < $responseHours) continue;

            $minBlocPct = (float) ($group->pinned_min_consensus_bloc_pct ?? config('consensus.min_consensus_bloc_pct', 50));
            $activeMembers = DB::table('group_members')->where('group_id', $group->id)->where('status', 'active')->get();
            $totalStake = $activeMembers->sum('stake_pct') ?: 1;

            $questions = $engine->questionsForBasket($group->id, 'DB')
                ->reject(fn($q) => DB::table('group_consensus')->where('group_id', $group->id)->where('question_id', $q->id)->where('status', 'resolved')->exists());

            $anyStalled = false;
            foreach ($questions as $question) {
                $nonAlignedIds = DB::table('goal_assignments')
                    ->where('group_id', $group->id)->where('question_id', $question->id)->where('round', 4)
                    ->pluck('member_id');
                if ($nonAlignedIds->isEmpty()) continue; // MAQ never fired for this question

                $nonAligned = $activeMembers->whereIn('id', $nonAlignedIds);
                $aligned = $activeMembers->reject(fn($m) => $nonAlignedIds->contains($m->id));
                $alignedStake = $aligned->sum('stake_pct');

                $yesIds = DB::table('maq_responses')
                    ->where('group_id', $group->id)->where('question_id', $question->id)->where('response', 'yes')
                    ->whereIn('member_id', $nonAlignedIds)->pluck('member_id');
                $yesStake = $nonAligned->whereIn('id', $yesIds)->sum('stake_pct');
                $rigidIds = $nonAlignedIds->diff($yesIds);
                if ($rigidIds->isEmpty()) continue; // everyone already said yes -- the live path would already have resolved this

                $rigidStake = $nonAligned->whereIn('id', $rigidIds)->sum('stake_pct');
                $remainingPct = round((($totalStake - $rigidStake) / $totalStake) * 100, 2);

                if ($remainingPct < $minBlocPct) {
                    // Forcibly reserving this bloc would leave too little of the group's real
                    // stake remaining (a minority would be dictating to a majority) -- this is
                    // the genuine failure case. Nobody is moved on this question.
                    $anyStalled = true;
                    Log::info("MAQ deadline passed on {$question->code} for group {$group->id} -- rigid bloc too large to reserve (remaining {$remainingPct}% < floor {$minBlocPct}%), not resolved");
                    continue;
                }

                $achievedPct = round((($alignedStake + $yesStake) / $totalStake) * 100, 2);
                $engine->reserveForQuestion($group->id, $question->id, $rigidIds);
                $engine->resolveConsensusViaMaq($group->id, $question->id, $achievedPct);
                $timeline->logEvent($group->id, 'maq_failed_reserved', $question->id, ['rigid_member_ids' => $rigidIds->values()->all(), 'achieved_pct' => $achievedPct]);
                Log::info("MAQ deadline passed, rigid members forcibly reserved on {$question->code} for group {$group->id} (achieved {$achievedPct}%): " . $rigidIds->implode(','));
            }

            if ($anyStalled) {
                $timeline->sendStallNotice($group->id);
                Log::info("MAQ failed (rigid bloc too large to reserve) — group {$group->id} marked consensus_stalled");
                continue;
            }

            // Every open question either had nothing to do, or was just resolved by forced
            // reservation above -- re-check whether that now completes the whole DB basket.
            $allResolved = $engine->questionsForBasket($group->id, 'DB')->every(
                fn($q) => DB::table('group_consensus')->where('group_id', $group->id)->where('question_id', $q->id)->where('status', 'resolved')->exists()
            );
            if ($allResolved && DB::table('groups')->where('id', $group->id)->value('status') === 'maq') {
                // A reservation happened but left the group's own status at 'maq' only if
                // reserveForQuestion() was never called this pass (e.g. nothing to resolve) --
                // guard kept explicit rather than assumed.
                DB::table('groups')->where('id', $group->id)->update(['status' => 'stake_reconciliation', 'updated_at' => now()]);
            }
        }
    }
}
