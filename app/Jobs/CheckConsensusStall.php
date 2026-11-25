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

// 25 Nov 2026 -- re-fires the group-wide "consensus is not succeeding" notice every
// config('consensus.stall_notice_interval_days') (7) days for as long as a group stays at
// consensus_stalled. sendStallNotice() itself re-stamps stage_entered_at each time it runs,
// which is exactly what gives this its own 7-day cadence rather than firing every minute.
class CheckConsensusStall implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public function handle(): void
    {
        $timeline = new ConsensusTimelineService();
        $intervalDays = (int) config('consensus.stall_notice_interval_days', 7);

        foreach (DB::table('groups')->where('status', 'consensus_stalled')->get() as $group) {
            if (!$group->stage_entered_at) continue;
            $elapsed = now()->diffInDays(\Carbon\Carbon::parse($group->stage_entered_at), true);
            if ($elapsed >= $intervalDays) {
                $timeline->sendStallNotice($group->id, isRefire: true);
                Log::info("Stall notice re-fired for group {$group->id}");
            }
        }
    }
}
