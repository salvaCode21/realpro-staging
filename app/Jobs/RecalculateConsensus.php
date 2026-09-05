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
        $group = DB::table("groups")->where("id", $this->groupId)->first();
        $members = DB::table("group_members")->where("group_id", $this->groupId)->where("status","active")->get();
        $totalStake = $members->sum("stake_pct");
        $questions = DB::table("db_questions")->whereIn("code",["DB1","DB2","DB3"])->orderBy("sequence")->get();
        $threshold = $group->consensus_threshold ?? 90;
        $allResolved = true;

        foreach ($questions as $question) {
            $votes = DB::table("votes")->where("group_id",$this->groupId)->where("question_id",$question->id)->where("round",$this->round)->where("is_current",true)->get();
            $weightedByOption = [];
            foreach ($votes as $vote) {
                $member = $members->firstWhere("id",$vote->member_id);
                if (!$member) continue;
                $weightedByOption[$vote->option_id] = ($weightedByOption[$vote->option_id] ?? 0) + $member->stake_pct;
            }
            $anchorOption = DB::table("options")->where("question_id",$question->id)->where("is_anchor",true)->first();
            $anchorPct = $anchorOption && isset($weightedByOption[$anchorOption->id]) ? ($weightedByOption[$anchorOption->id] / $totalStake) * 100 : 0;
            $compatibleOptions = DB::table("options")->where("question_id",$question->id)->where("is_anchor_compatible",true)->get();
            $compatiblePct = 0;
            foreach ($compatibleOptions as $opt) { $compatiblePct += ($weightedByOption[$opt->id] ?? 0); }
            $compatiblePct = $totalStake > 0 ? ($compatiblePct / $totalStake) * 100 : 0;
            $resolved = $anchorPct >= $threshold || $compatiblePct >= $threshold;
            $allResolved = $allResolved && $resolved;
            DB::table("group_consensus")->updateOrInsert(
                ["group_id"=>$this->groupId,"question_id"=>$question->id,"round"=>$this->round],
                ["anchor_pct"=>round($anchorPct,2),"compatible_pct"=>round($compatiblePct,2),"threshold"=>$threshold,"is_resolved"=>$resolved,"winning_option_id"=>$resolved?($anchorOption?->id??null):null,"updated_at"=>now()]
            );
            Log::info("{$question->code}: anchor={$anchorPct}% threshold={$threshold}% resolved=".($resolved?"YES":"NO"));
        }

        if ($allResolved) {
            DB::table("groups")->where("id",$this->groupId)->update(["status"=>"valuation","updated_at"=>now()]);
            Log::info("All DB resolved — Valuation Q triggered for group {$this->groupId}");
        } else {
            FireGoalEngine::dispatch($this->groupId, $this->round);
            Log::info("Consensus not reached — GOAL engine fired for group {$this->groupId}");
        }
    }
}