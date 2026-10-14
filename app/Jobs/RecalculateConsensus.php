<?php
namespace App\Jobs;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class RecalculateConsensus implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;
    public function __construct(public string $groupId, public int $round = 1) {}

    public function handle(): void
    {
        // Fixed 14 Oct 2026 -- this job previously wrote compatible_pct/
        // threshold/is_resolved/winning_option_id and matched on a `round`
        // column, none of which exist on group_consensus (confirmed against
        // migration 2026_09_02_135217: real columns are anchor_pct,
        // majority_option_id, majority_pct, status). It would have thrown a
        // real "column does not exist" error the first time it ran. It also
        // only ever looked at votes from the exact $round passed in, so a
        // member who kept their round-1 vote unchanged through the 48hr
        // window (no revision submitted) was silently excluded from the
        // round-2 recalculation instead of counting on their round-1
        // position -- fixed to use each member's latest current vote
        // regardless of round.
        $members = DB::table("group_members")->where("group_id", $this->groupId)->where("status", "active")->get();
        $totalStake = $members->sum("stake_pct") ?: 1;
        $questions = DB::table("db_questions")
            ->whereNotIn("code", ["VAL", "PUR"])
            ->where(function ($q) {
                $q->whereNull("group_id")->orWhere("group_id", $this->groupId);
            })
            ->where("is_active", true)
            ->orderBy("sequence")
            ->get();

        foreach ($questions as $question) {
            $latestVotes = DB::table("votes")
                ->where("group_id", $this->groupId)
                ->where("question_id", $question->id)
                ->where("is_current", true)
                ->orderByDesc("round")
                ->get()
                ->unique("member_id"); // highest round per member wins -- the member's latest position

            $weightedByOption = [];
            foreach ($latestVotes as $vote) {
                $member = $members->firstWhere("id", $vote->member_id);
                if (!$member) continue;
                $weightedByOption[$vote->option_id] = ($weightedByOption[$vote->option_id] ?? 0) + $member->stake_pct;
            }

            $options = DB::table("options")->where("question_id", $question->id)->get();
            $anchorOption = $options->firstWhere("is_anchor", true);
            $anchorPct = $anchorOption ? (($weightedByOption[$anchorOption->id] ?? 0) / $totalStake) * 100 : 0;

            $compatiblePct = $anchorPct;
            foreach ($options->where("is_anchor_compatible", true) as $opt) {
                $compatiblePct += ($weightedByOption[$opt->id] ?? 0) / $totalStake * 100;
            }

            arsort($weightedByOption);
            $majorityOptionId = array_key_first($weightedByOption);
            $majorityPct = $majorityOptionId ? ($weightedByOption[$majorityOptionId] / $totalStake) * 100 : 0;

            // Pinned 14 Oct 2026 -- a group must keep running on the threshold that applied
            // when it was formed, even if admin later changes the default for new groups.
            // Falls back to the question's live column for groups formed before this fix.
            $pinned = DB::table('group_question_thresholds')
                ->where('group_id', $this->groupId)->where('question_id', $question->id)
                ->value('consensus_threshold_pct');
            $threshold = $pinned ?? $question->consensus_threshold ?? 90;
            $resolved = $compatiblePct >= $threshold;

            DB::table("group_consensus")->updateOrInsert(
                ["group_id" => $this->groupId, "question_id" => $question->id],
                [
                    "id" => $this->existingConsensusId($question->id) ?? \Illuminate\Support\Str::uuid()->toString(),
                    "anchor_pct" => round($anchorPct, 2),
                    "majority_option_id" => $majorityOptionId,
                    "majority_pct" => round($majorityPct, 2),
                    "updated_at" => now(),
                ]
            );
            if ($resolved) {
                DB::table("group_consensus")
                    ->where("group_id", $this->groupId)->where("question_id", $question->id)
                    ->update(["status" => "resolved", "resolved_at" => now()]);
            }
            Log::info("{$question->code}: anchor={$anchorPct}% compatible={$compatiblePct}% threshold={$threshold}% resolved=" . ($resolved ? "YES" : "NO"));
        }

        $questionIds = $questions->pluck("id");
        $resolvedCount = DB::table("group_consensus")
            ->whereIn("question_id", $questionIds)->where("group_id", $this->groupId)
            ->where("status", "resolved")->count();

        if ($questionIds->count() > 0 && $resolvedCount === $questionIds->count()) {
            // All of the group's DB questions resolved. Per the owner's 14
            // Oct 2026 design, the next stop is stake reconciliation (the
            // >100%/<100% cleanup), not straight to Valuation Q -- that
            // screen is a later checkpoint, not yet built; this only
            // advances the status for it to pick up.
            // Fixed 14 Oct 2026 -- found during a fact-check pass: if the group's active stake
            // is already exactly 100% at this moment (no gap at all), nobody would ever call
            // StakeFillController (there's nothing to fill), so the group would have sat at
            // 'stake_reconciliation' forever with no path to 'seller_discussion'. Only park
            // there if a real gap exists; otherwise advance straight through.
            if (round($totalStake, 2) >= 100) {
                DB::table("groups")->where("id", $this->groupId)->update(["status" => "seller_discussion", "updated_at" => now()]);
                if (!DB::table("accord_records")->where("group_id", $this->groupId)->exists()) {
                    \App\Jobs\GenerateAccordCard::dispatch($this->groupId);
                }
                Log::info("All DB questions resolved, stake already at 100% — group {$this->groupId} entering seller discussion directly");
            } else {
                DB::table("groups")->where("id", $this->groupId)->update(["status" => "stake_reconciliation", "updated_at" => now()]);
                Log::info("All DB questions resolved — group {$this->groupId} entering stake reconciliation");
            }
        } else {
            FireGoalEngine::dispatch($this->groupId, $this->round);
            Log::info("Consensus not reached — GOAL engine fired for group {$this->groupId}");
        }
    }

    private function existingConsensusId(string $questionId): ?string
    {
        return DB::table("group_consensus")
            ->where("group_id", $this->groupId)->where("question_id", $questionId)
            ->value("id");
    }
}