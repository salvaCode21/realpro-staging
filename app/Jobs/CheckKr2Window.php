<?php
namespace App\Jobs;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use App\Services\ConsensusTimelineService;

// 25 Nov 2026 -- KR2 half of the owner-agreed deadline chain. Two transitions, both timed off
// groups.stage_entered_at (never updated_at, which churns for unrelated reasons):
//   kr2_pending -> kr2      after config('consensus.kr2_wait_days') (3), or a member's early
//                           request (ConsensusTimelineController::requestKr2()).
//   kr2 -> batna_pending    after config('consensus.kr2_response_days') (3) of no resolution.
// Uses diffInDays(..., true) deliberately -- an unsigned diff, per the Check48hrWindow/
// CheckExitClaimWindow/CheckSelfFormedGroupActionWindow sign-bug already found and fixed
// elsewhere in this app this same build.
class CheckKr2Window implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public function handle(): void
    {
        $timeline = new ConsensusTimelineService();
        $waitDays = (int) config('consensus.kr2_wait_days', 3);
        $responseDays = (int) config('consensus.kr2_response_days', 3);

        foreach (DB::table('groups')->where('status', 'kr2_pending')->get() as $group) {
            if (!$group->stage_entered_at) continue;
            $elapsed = now()->diffInDays(\Carbon\Carbon::parse($group->stage_entered_at), true);
            if ($elapsed >= $waitDays) {
                $timeline->triggerKr2($group->id);
                Log::info("KR2 triggered (3-day wait elapsed) for group {$group->id}");
            }
        }

        foreach (DB::table('groups')->where('status', 'kr2')->get() as $group) {
            if (!$group->stage_entered_at) continue;
            $elapsed = now()->diffInDays(\Carbon\Carbon::parse($group->stage_entered_at), true);
            if ($elapsed < $responseDays) continue;

            // Synchronous recompute -- if this resolves everything, RecalculateConsensus's own
            // unconditional "if" branch already moves the group to stake_reconciliation. If not,
            // its "else" branch deliberately no-ops for status==='kr2' (see that job's own 25 Nov
            // 2026 comment) -- so we check the group's status again here and, if it's still
            // sitting at 'kr2', this response window is genuinely over: move to batna_pending.
            (new RecalculateConsensus($group->id, 3, 'DB'))->handle();
            $fresh = DB::table('groups')->where('id', $group->id)->first();
            if ($fresh && $fresh->status === 'kr2') {
                DB::table('groups')->where('id', $group->id)->update([
                    'status' => 'batna_pending', 'stage_entered_at' => now(), 'updated_at' => now(),
                ]);
                Log::info("KR2 response window closed, still unresolved — group {$group->id} entering batna_pending");
            }
        }
    }
}
