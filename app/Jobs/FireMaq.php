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

class FireMaq implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;
    public function __construct(public string $groupId) {}

    public function handle(): void
    {
        $members = DB::table("group_members")->where("group_id",$this->groupId)->where("status","active")->get();
        $questions = DB::table("db_questions")->whereIn("code",["DB1","DB2","DB3"])->orderBy("sequence")->get();
        $maqText = "MAJORITY ACCEPTANCE QUESTION\n\nThe group will proceed on the basis that all critical financial and ownership decisions are decided by the majority of active members, where 75% of cast votes constitutes a valid decision.\n\nFor the question(s) where you have not reached the consensus position — do you accept this ruling?\n\nYES — I accept majority governance. I remain a full active member.\nNO — I need more time. I will be placed on the Reserve List for this question only. I can rejoin at any time.";
        foreach ($members as $member) {
            foreach ($questions as $question) {
                $batnaVote = DB::table("votes")->where("group_id",$this->groupId)->where("member_id",$member->id)->where("question_id",$question->id)->where("round",3)->where("is_current",true)->first();
                if (!$batnaVote) continue;
                $batnaOption = DB::table("options")->where("id",$batnaVote->option_id)->first();
                $kr2Vote = DB::table("votes")->where("group_id",$this->groupId)->where("member_id",$member->id)->where("question_id",$question->id)->where("round",2)->where("is_current",true)->first();
                $kr2Option = DB::table("options")->where("id",$kr2Vote?->option_id)->first();
                $atAnchor = $batnaOption?->is_anchor ?? false;
                $positiveDirection = ($batnaOption?->deviance_score ?? 0) >= ($kr2Option?->deviance_score ?? 0);
                if ($question->code === "DB1" && $batnaOption?->code === "d") continue;
                if ($atAnchor) continue;
                if ($positiveDirection) continue;
                if ($member->maq_response === "yes") continue;
                DB::table("goal_assignments")->updateOrInsert(
                    ["group_id"=>$this->groupId,"member_id"=>$member->id,"question_id"=>$question->id,"round"=>4],
                    ["id"=>Str::uuid()->toString(),"goal_code"=>"MAQ","kr_text_id"=>null,"personalised_text"=>$maqText,"dispatched"=>false,"moved_after"=>false,"created_at"=>now(),"updated_at"=>now()]
                );
                Log::info("MAQ fired for {$member->anonymous_label} on {$question->code}");
            }
        }
        DB::table("groups")->where("id",$this->groupId)->update(["status"=>"maq","updated_at"=>now()]);
        SendKrTexts::dispatch($this->groupId, 4);
    }
}