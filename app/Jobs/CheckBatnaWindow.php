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

// 25 Nov 2026 -- BATNA half of the owner-agreed deadline chain:
//   batna_pending -> batna   after config('consensus.batna_wait_days') (3), or a member's
//                            early request.
//   batna -> maq             after config('consensus.batna_response_days') (5) -- fires
//                            immediately, no further wait, matching the owner's own "then try
//                            MAQ" (no pause named between the two).
class CheckBatnaWindow implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public function handle(): void
    {
        $timeline = new ConsensusTimelineService();
        $waitDays = (int) config('consensus.batna_wait_days', 3);
        $responseDays = (int) config('consensus.batna_response_days', 5);

        foreach (DB::table('groups')->where('status', 'batna_pending')->get() as $group) {
            if (!$group->stage_entered_at) continue;
            $elapsed = now()->diffInDays(\Carbon\Carbon::parse($group->stage_entered_at), true);
            if ($elapsed >= $waitDays) {
                $timeline->triggerBatna($group->id);
                Log::info("BATNA triggered (3-day wait elapsed) for group {$group->id}");
            }
        }

        foreach (DB::table('groups')->where('status', 'batna')->get() as $group) {
            if (!$group->stage_entered_at) continue;
            $elapsed = now()->diffInDays(\Carbon\Carbon::parse($group->stage_entered_at), true);
            if ($elapsed < $responseDays) continue;

            $timeline->triggerMaq($group->id);
            Log::info("BATNA response window closed — MAQ triggered for group {$group->id}");
        }
    }
}
