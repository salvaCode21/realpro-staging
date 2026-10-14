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
        $questions = DB::table("db_questions")
            ->whereNotIn("code", ["VAL", "PUR"])
            ->where(function ($q) { $q->whereNull("group_id")->orWhere("group_id", $this->groupId); })
            ->orderBy("sequence")->get();
        foreach ($members as $member) {
            foreach ($questions as $question) {
                $kr1Vote = DB::table("votes")->where("group_id",$this->groupId)->where("member_id",$member->id)->where("question_id",$question->id)->where("round",1)->where("is_current",true)->first();
                if (!$kr1Vote) continue; // never voted on this question at all

                // Fixed 14 Oct 2026 -- this previously required an explicit
                // round-2 row to consider a member at all, so anyone who
                // never revised during the 48hr window (the realistic
                // majority, if they were comfortable with their round-1
                // vote) was silently skipped, even when stuck off-anchor --
                // the exact case BATNA exists to catch. Fixed to use each
                // member's latest current vote, which naturally falls back
                // to their round-1 position when no revision exists.
                $latestVote = DB::table("votes")->where("group_id",$this->groupId)->where("member_id",$member->id)->where("question_id",$question->id)->where("is_current",true)->orderByDesc("round")->first();
                $currentOption = DB::table("options")->where("id",$latestVote->option_id)->first();
                if ($currentOption?->is_anchor) continue;

                $anchorName = DB::table("options")->where("question_id",$question->id)->where("is_anchor",true)->value("display_name");
                $batnaText = "BATNA FINAL DIALOGUE\n\nYour group is ready to move forward on {$question->label}.\n\nThis is the final decision point.\n\nYour current position: {$currentOption->display_name}\nGroup anchor: {$anchorName}\n\nPositive movement toward anchor = participation continues.\nNo movement = Reserve List.\n\nYou can rejoin at any time by accepting the current consensus.";
                // Same column-name fix as FireGoalEngine (14 Oct 2026).
                DB::table("goal_assignments")->updateOrInsert(
                    ["group_id"=>$this->groupId,"member_id"=>$member->id,"question_id"=>$question->id,"round"=>3],
                    ["id"=>Str::uuid()->toString(),"goal_code"=>"BATNA","goal_label"=>"BATNA Final Dialogue","kr_text_id"=>null,"kr_text_final"=>$batnaText,"dispatched"=>false,"voter_moved_after"=>null,"created_at"=>now(),"updated_at"=>now()]
                );
                Log::info("BATNA fired for {$member->anonymous_label} on {$question->code}");
            }
        }
        DB::table("groups")->where("id",$this->groupId)->update(["status"=>"batna","updated_at"=>now()]);
        SendKrTexts::dispatch($this->groupId, 3);
    }
}