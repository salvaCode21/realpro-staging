<?php
namespace App\Jobs;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class Check48hrWindow implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public function handle(): void
    {
        $groups = DB::table("groups")->where("status","window_open")->get();
        foreach ($groups as $group) {
            $windowOpenedAt = \Carbon\Carbon::parse($group->updated_at);
            // Found 26 Oct 2026 while fixing the same bug in CheckSelfFormedGroupActionWindow:
            // this Carbon version's diffInHours() defaults to a SIGNED difference (negative when
            // the argument is in the past), so ">= 48" could never fire -- confirmed live, the
            // window has only ever been able to close via the all-members-voted path below, never
            // by time actually elapsing.
            $hoursElapsed = now()->diffInHours($windowOpenedAt, true);
            if ($hoursElapsed >= 48) {
                DB::table("groups")->where("id",$group->id)->update(["status"=>"window_closed","updated_at"=>now()]);
                // 9 Dec 2026 -- owner correction: "the same app shall recalculate all codes
                // for it" -- this used to default to the DB basket only, so MH/MI never got
                // recalculated when the window closed. One engine, all 3 baskets.
                foreach (\App\Services\ConsensusEngineService::BASKETS as $basket) {
                    RecalculateConsensus::dispatch($group->id, 1, $basket);
                }
                Log::info("48hr window closed for group {$group->id}");
                continue;
            }
            $totalMembers = DB::table("group_members")->where("group_id",$group->id)->where("status","active")->count();
            $updatedVotes = DB::table("votes")->where("group_id",$group->id)->where("round",2)->where("is_current",true)->distinct("member_id")->count("member_id");
            if ($updatedVotes >= $totalMembers && $totalMembers > 0) {
                DB::table("groups")->where("id",$group->id)->update(["status"=>"window_closed","updated_at"=>now()]);
                foreach (\App\Services\ConsensusEngineService::BASKETS as $basket) {
                    RecalculateConsensus::dispatch($group->id, 1, $basket);
                }
                Log::info("All members updated — window closed early for group {$group->id}");
            }
        }
    }
}