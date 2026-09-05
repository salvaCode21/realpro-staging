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

class FireBatna implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;
    public function __construct(public string $groupId) {}

    public function handle(): void
    {
        $members = DB::table("group_members")->where("group_id",$this->groupId)->where("status","active")->get();
        $questions = DB::table("db_questions")->whereIn("code",["DB1","DB2","DB3"])->orderBy("sequence")->get();
        foreach ($members as $member) {
            foreach ($questions as $question) {
                $kr1Vote = DB::table("votes")->where("group_id",$this->groupId)->where("member_id",$member->id)->where("question_id",$question->id)->where("round",1)->where("is_current",true)->first();
                $kr2Vote = DB::table("votes")->where("group_id",$this->groupId)->where("member_id",$member->id)->where("question_id",$question->id)->where("round",2)->where("is_current",true)->first();
                if (!$kr1Vote || !$kr2Vote) continue;
                $kr1Option = DB::table("options")->where("id",$kr1Vote->option_id)->first();
                $kr2Option = DB::table("options")->where("id",$kr2Vote->option_id)->first();
                if (!$kr1Option?->is_anchor && !$kr2Option?->is_anchor) {
                    $anchorName = DB::table("options")->where("question_id",$question->id)->where("is_anchor",true)->value("display_name");
                    $batnaText = "BATNA FINAL DIALOGUE\n\nYour group is ready to move forward on {$question->label}.\n\nThis is the final decision point.\n\nYour current position: {$kr2Option->display_name}\nGroup anchor: {$anchorName}\n\nPositive movement toward anchor = participation continues.\nNo movement = Reserve List.\n\nYou can rejoin at any time by accepting the current consensus.";
                    DB::table("goal_assignments")->updateOrInsert(
                        ["group_id"=>$this->groupId,"member_id"=>$member->id,"question_id"=>$question->id,"round"=>3],
                        ["id"=>Str::uuid()->toString(),"goal_code"=>"BATNA","kr_text_id"=>null,"personalised_text"=>$batnaText,"dispatched"=>false,"moved_after"=>false,"created_at"=>now(),"updated_at"=>now()]
                    );
                    Log::info("BATNA fired for {$member->anonymous_label} on {$question->code}");
                }
            }
        }
        DB::table("groups")->where("id",$this->groupId)->update(["status"=>"batna","updated_at"=>now()]);
        SendKrTexts::dispatch($this->groupId, 3);
    }
}