<?php
namespace App\Jobs;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;

class FireGoalEngine implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public function __construct(public string $groupId, public int $round = 1) {}

    public function handle(): void
    {
        $group = DB::table("groups")->where("id", $this->groupId)->first();
        $members = DB::table("group_members")->where("group_id", $this->groupId)->where("status","active")->get();
        $questions = DB::table("db_questions")
            ->whereNotIn("code", ["VAL", "PUR"])
            ->where(function ($q) { $q->whereNull("group_id")->orWhere("group_id", $this->groupId); })
            ->orderBy("sequence")->get();
        $allOptions = DB::table("options")->get()->keyBy("id");

        foreach ($questions as $question) {
            $votes = DB::table("votes")->where("group_id",$this->groupId)->where("question_id",$question->id)->where("round",$this->round)->where("is_current",true)->get();
            if ($votes->isEmpty()) continue;

            $weightedByOption = [];
            foreach ($votes as $vote) {
                $member = $members->firstWhere("id",$vote->member_id);
                if (!$member) continue;
                $weightedByOption[$vote->option_id] = ($weightedByOption[$vote->option_id] ?? 0) + $member->stake_pct;
            }

            $anchorOption = DB::table("options")->where("question_id",$question->id)->where("is_anchor",true)->first();
            $anchorPct = $anchorOption ? ($weightedByOption[$anchorOption->id] ?? 0) : 0;
            $gapPct = 100 - $anchorPct;

            arsort($weightedByOption);
            $majorityOptionId = array_key_first($weightedByOption);
            $majorityPct = $weightedByOption[$majorityOptionId] ?? 0;

            $groupVotesSummary = $votes->map(function($v) use ($members,$allOptions) {
                $m = $members->firstWhere("id",$v->member_id);
                $opt = $allOptions[$v->option_id] ?? null;
                return ($m->anonymous_label ?? "?")."(".($m->stake_pct ?? 0)."%)→(".($opt->code ?? "?").")".($opt->is_anchor ? "★" : "");
            })->implode(" | ");

            foreach ($members as $member) {
                $memberVote = $votes->firstWhere("member_id",$member->id);
                if (!$memberVote) continue;

                $voterOption = $allOptions[$memberVote->option_id] ?? null;
                $voterCode = $voterOption->code ?? "";
                $voterDev = $voterOption->deviance_score ?? 0;
                $voterUser = DB::table("users")->where("id",$member->user_id)->first();

                // GOAL Priority: D > E > F > G > C > B > A
                if ($question->code === "DB1" && $voterCode === "d") { $goalCode = "D"; }
                elseif ($voterOption?->is_anchor) { $goalCode = "E"; }
                elseif ($this->round >= 2 && $this->hasNegativeMovement($member->id,$question->id,$voterDev)) { $goalCode = "F"; }
                elseif ($voterDev >= 2 && abs($voterDev - ($anchorOption?->deviance_score ?? 3)) <= 1) { $goalCode = "G"; }
                elseif ($majorityPct < 40) { $goalCode = "C"; }
                elseif ($voterDev < 0) { $goalCode = "B"; }
                else { $goalCode = "A"; }

                $krText = DB::table("kr_texts")->where("goal_code",$goalCode)->where("is_active",true)->first();
                if (!$krText) { Log::warning("No KR text for GOAL-$goalCode"); continue; }

                $stakeInr = ($member->stake_pct / 100) * ($group->property_cost ?? 0);
                $upsideInr = $stakeInr * 1.20;

                $personalised = str_replace(
                    ["[VOTER_NAME]","[STAKE_PCT]","[STAKE_INR]","[PROPERTY_COST]","[ANCHOR_OPTION]","[VOTER_OPTION]","[GROUP_VOTES]","[GAP_PCT]","[CONSENSUS_PCT]","[UPSIDE_INR]","[COMBINED_STAKE_PCT]"],
                    [$voterUser->name ?? $member->anonymous_label, $member->stake_pct."%", "₹".number_format($stakeInr), "₹".number_format($group->property_cost ?? 0), $anchorOption?->display_name ?? "", $voterOption?->display_name ?? "", $groupVotesSummary, $gapPct."%", $anchorPct."%", "₹".number_format($upsideInr), $majorityPct."%"],
                    $krText->template_text
                );

                // Fixed 14 Oct 2026 -- goal_assignments has no personalised_text/
                // moved_after columns (confirmed against migration
                // 2026_09_02_135218; real columns: kr_text_final,
                // voter_moved_after), and goal_label is NOT NULL with no
                // default, never supplied. Every one of these inserts would
                // have thrown a real "column does not exist" / NOT NULL
                // violation the first time a real group's votes reached
                // this job -- caught by actually running it against
                // Postgres, not by reading the code.
                DB::table("goal_assignments")->updateOrInsert(
                    ["group_id"=>$this->groupId,"member_id"=>$member->id,"question_id"=>$question->id,"round"=>$this->round],
                    ["id"=>Str::uuid()->toString(),"goal_code"=>$goalCode,"goal_label"=>$krText->title,"kr_text_id"=>$krText->id,"kr_text_final"=>$personalised,"dispatched"=>false,"voter_moved_after"=>null,"created_at"=>now(),"updated_at"=>now()]
                );

                Log::info("GOAL-$goalCode assigned to {$member->anonymous_label} on {$question->code}");
            }
        }

        DB::table("groups")->where("id",$this->groupId)->update(["status"=>"goal_fired","updated_at"=>now()]);
        // Nothing previously dispatched this for round 1 at all (confirmed
        // 13 Oct 2026 -- zero ::dispatch( call sites anywhere) -- KR texts
        // sat permanently un-sent. FireBatna/FireMaq already do the same
        // dispatch for their own rounds (3/4); this generalises it to
        // whichever round FireGoalEngine itself just fired for.
        SendKrTexts::dispatch($this->groupId, $this->round);
        Log::info("GOAL Engine complete for group {$this->groupId}");
    }

    private function hasNegativeMovement(string $memberId, string $questionId, int $currentDev): bool
    {
        $prevVote = DB::table("votes")->where("member_id",$memberId)->where("question_id",$questionId)->where("round",$this->round - 1)->where("is_current",true)->first();
        if (!$prevVote) return false;
        $prevOption = DB::table("options")->where("id",$prevVote->option_id)->first();
        return $currentDev < ($prevOption->deviance_score ?? 0);
    }
}