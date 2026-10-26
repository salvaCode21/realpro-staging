<?php
namespace App\Jobs;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

// "Exit Your Investment" -- automatic 7-day claim window, built 26 Oct 2026 per the owner's
// own direct instruction ("No fixed waiting window was specified for an unclaimed Exit... it
// is to be fixed by you") -- replaces the earlier admin-only manual-judgment-call mechanism.
// Same scheduling pattern as Check48hrWindow/CheckSelfFormedGroupActionWindow (registered via
// bootstrap/app.php's ->withSchedule()).
//
// Deliberately does NOT call any diffIn*() on a past timestamp -- that exact pattern has
// already produced a silent, never-fires bug TWICE this session (Check48hrWindow.php's
// diffInHours(), then CheckSelfFormedGroupActionWindow.php's diffInDays(), both because this
// Carbon version's diffIn*() defaults to a SIGNED difference unless passed an explicit
// absolute=true). Avoided entirely here by comparing the stored claim_deadline_at timestamp
// directly against now() at the query level (`<=`), the same safe pattern
// CheckSelfFormedGroupActionWindow's own grace_deadline_at check already uses -- no sign
// ambiguity possible.
class CheckExitClaimWindow implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public function handle(): void
    {
        $expired = DB::table('group_member_exits')
            ->where('status', 'open_for_claim')
            ->whereNotNull('claim_deadline_at')
            ->where('claim_deadline_at', '<=', now())
            ->get();

        foreach ($expired as $exit) {
            app(\App\Http\Controllers\GroupExitController::class)->autoDistribute($exit->group_id, $exit->id);
            Log::info("Exit {$exit->id} (group {$exit->group_id}) auto-distributed -- 7-day claim window closed with nobody claiming.");
        }
    }
}
