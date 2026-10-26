<?php
namespace App\Jobs;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

// Form Your own Group, 26 Oct 2026 -- per-action timing, same scheduling pattern as
// Check48hrWindow (registered via bootstrap/app.php's ->withSchedule(), NOT the dead
// app/Console/Kernel.php pattern this project already found and fixed once -- see CLAUDE.md
// Still Open #24). The 7-day/3-day clock is per self_formed_group_actions row, started at
// that specific action's own initiation (SelfFormedGroupController::initiateAction()), not a
// single group-wide timer -- admitting the group itself is just a general disclosure that
// this policy exists, per the owner's own instruction.
class CheckSelfFormedGroupActionWindow implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public function handle(): void
    {
        // Still within the initial 7 days, no warning sent yet -- check if 7 days have passed.
        $toWarn = DB::table('self_formed_group_actions')
            ->where('status', 'in_progress')
            ->whereNull('warning_sent_at')
            ->get();
        foreach ($toWarn as $action) {
            // Real bug caught by live simulated-elapsed-time testing, not static review: this
            // Carbon version's diffInDays($other) defaults to a SIGNED difference (negative
            // when $other is in the past), not the unsigned one Check48hrWindow's own
            // diffInHours() call assumes -- so ">= 7" silently never fired without the
            // explicit $absolute=true argument. Flagged in the build report: Check48hrWindow
            // itself likely carries the exact same latent bug, unrelated to this task's scope,
            // not fixed here.
            $daysElapsed = now()->diffInDays(\Carbon\Carbon::parse($action->window_started_at), true);
            if ($daysElapsed >= 7) {
                DB::table('self_formed_group_actions')->where('id', $action->id)->update([
                    'status' => 'warned',
                    'warning_sent_at' => now(),
                    'grace_deadline_at' => now()->addDays(3),
                    'status_note' => 'Warning: not every co-owner has completed this action yet -- 3 days left before this specific action is eliminated.',
                    'updated_at' => now(),
                ]);
                Log::info("Self-formed group action {$action->id} warned -- 7 days elapsed with incomplete members.");
            }
        }

        // Already warned -- check if the further 3-day grace period has also lapsed.
        $toEliminate = DB::table('self_formed_group_actions')
            ->where('status', 'warned')
            ->whereNotNull('grace_deadline_at')
            ->where('grace_deadline_at', '<=', now())
            ->get();
        foreach ($toEliminate as $action) {
            DB::table('self_formed_group_actions')->where('id', $action->id)->update([
                'status' => 'eliminated',
                'eliminated_at' => now(),
                'status_note' => 'Eliminated: failed to complete formalities as a genuine buyer group.',
                'updated_at' => now(),
            ]);
            Log::info("Self-formed group action {$action->id} eliminated -- grace period lapsed with incomplete members.");
        }
    }
}
