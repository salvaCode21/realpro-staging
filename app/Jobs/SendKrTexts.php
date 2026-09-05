<?php
namespace App\Jobs;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class SendKrTexts implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;
    public function __construct(public string $groupId, public int $round = 1) {}

    public function handle(): void
    {
        $assignments = DB::table("goal_assignments")->where("group_id",$this->groupId)->where("round",$this->round)->where("dispatched",false)->get();
        foreach ($assignments as $assignment) {
            $member = DB::table("group_members")->where("id",$assignment->member_id)->first();
            $user = DB::table("users")->where("id",$member?->user_id)->first();
            if (!$user?->phone) { Log::warning("No phone for member {$member?->anonymous_label}"); continue; }
            Log::info("KR DISPATCH: To={$user->phone} Member={$member->anonymous_label} GOAL={$assignment->goal_code}");
            // WhatsApp API dispatch goes here when connected
            DB::table("goal_assignments")->where("id",$assignment->id)->update(["dispatched"=>true,"dispatched_at"=>now(),"updated_at"=>now()]);
            if ($assignment->kr_text_id) { DB::table("kr_texts")->where("id",$assignment->kr_text_id)->increment("send_count"); }
        }
        Log::info("KR texts dispatched for group {$this->groupId} round {$this->round}");
    }
}