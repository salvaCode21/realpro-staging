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

// 25 Nov 2026 -- PARKED. This job has no caller anywhere in the app anymore -- its full
// content (the MAQ notice firing) was cut into ConsensusTimelineService::fireMaqNotice(), per
// the owner's explicit instruction. Kept in place, unused, as a reference copy. (MAQ's
// RESOLUTION once responses land in -- VoterController::evaluateMaq() -- is genuinely shared,
// live infrastructure, not exclusive to this build, and was deliberately NOT moved.)
class FireMaq implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;
    public function __construct(public string $groupId) {}

    // Rebuilt 14 Oct 2026 per the owner's design. This job's only job now is
    // Phase 1 -- fire the MAQ notice to whoever said BATNA "no" (i.e. did not
    // move to anchor). The old trigger checked votes.round=3, a row
    // batnaSubmit() never writes (it writes to batna_responses) -- so this
    // never actually fired before. Phase 2/3 (the stake-weighted resolution
    // once responses come in) now lives in VoterController::evaluateMaq(),
    // run after every response, since resolution happens "in real time" as
    // responses arrive, not on a batch timer.
    public function handle(): void
    {
        $members = DB::table("group_members")->where("group_id",$this->groupId)->where("status","active")->get();
        $questions = DB::table("db_questions")
            ->where("basket", "DB")
            ->where(function ($q) { $q->whereNull("group_id")->orWhere("group_id", $this->groupId); })
            ->orderBy("sequence")->get();
        // Pinned 14 Oct 2026 -- read the group's own snapshot so the notice text matches
        // whatever evaluateMaq() actually resolves against, not a possibly-since-changed default.
        $group = DB::table('groups')->where('id',$this->groupId)->first();
        $threshold = (float) ($group->pinned_maq_threshold_pct ?? config('consensus.maq_threshold_pct', 75));
        $maqText = "MAJORITY ACCEPTANCE QUESTION\n\nThe group will proceed on the basis that all critical financial and ownership decisions are decided by the majority of active members, where {$threshold}% of cast votes constitutes a valid decision.\n\nFor the question(s) where you have not reached the consensus position — do you accept this ruling?\n\nYES — I accept majority governance. I remain a full active member.\nNO — I need more time. I will be placed on the Reserve List for this question only. I can rejoin at any time.";
        foreach ($members as $member) {
            foreach ($questions as $question) {
                $batnaResponse = DB::table("batna_responses")->where("group_id",$this->groupId)->where("member_id",$member->id)->where("question_id",$question->id)->first();
                if (!$batnaResponse) continue; // never went through BATNA on this question yet
                if ($batnaResponse->response === "yes") continue; // already moved to anchor via BATNA -- no MAQ needed

                if ($question->code === "DB1" && $batnaResponse->option_id) {
                    $optCode = DB::table("options")->where("id",$batnaResponse->option_id)->value("code");
                    if ($optCode === "d") continue; // GOAL-D self-ownership pathway, not MAQ
                }

                DB::table("goal_assignments")->updateOrInsert(
                    ["group_id"=>$this->groupId,"member_id"=>$member->id,"question_id"=>$question->id,"round"=>4],
                    ["id"=>Str::uuid()->toString(),"goal_code"=>"MAQ","goal_label"=>"Majority Acceptance Question","kr_text_id"=>null,"kr_text_final"=>$maqText,"dispatched"=>false,"voter_moved_after"=>null,"created_at"=>now(),"updated_at"=>now()]
                );
                Log::info("MAQ fired for {$member->anonymous_label} on {$question->code}");
            }
        }
        // 25 Nov 2026 -- stamps stage_entered_at too, so CheckMaqWindow's response-period
        // clock has a correct start time whichever path triggered MAQ.
        DB::table("groups")->where("id",$this->groupId)->update(["status"=>"maq","stage_entered_at"=>now(),"updated_at"=>now()]);
        SendKrTexts::dispatch($this->groupId, 4);
    }
}
