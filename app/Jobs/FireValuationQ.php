<?php
namespace App\Jobs;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class FireValuationQ implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;
    public function __construct(public string $groupId) {}

    public function handle(): void
    {
        // Fixed 14 Oct 2026 -- group_consensus has no is_resolved column
        // (confirmed against migration 2026_09_02_135217; the real column is
        // status, set to 'resolved'). Same bug class already found and
        // fixed in GenerateAccordCard.php on 12 Oct -- this job had it too,
        // just never dispatched before now so it never surfaced.
        //
        // Fixed again 27 Nov 2026 -- the check above still only ever looked at DB2/DB3, stale
        // since the 24 Nov restoration made the real DB basket 5 questions (DB1-DB5). Every
        // caller that pre-checks (StakeFillController) already uses the generic all-5 check, but
        // AdminController::triggerValuation() (the admin manual-trigger route) does NOT pre-check
        // at all -- it relies entirely on this job's own internal gate. With the stale DB2/DB3-
        // only check, a group with DB2+DB3 resolved but DB1/DB4/DB5 still open would have been
        // incorrectly allowed into the Valuation stage, skipping 1-3 still-unresolved deal-
        // breaker questions. Fixed to the same canonical, generic check StakeFillController now
        // delegates to -- one source of truth, not two that can silently drift apart again.
        if (!(new \App\Services\ConsensusEngineService())->allQuestionsResolved($this->groupId, 'DB')) {
            Log::warning("Not every DB question is resolved yet for group {$this->groupId} -- Valuation Q not fired");
            return;
        }
        DB::table("groups")->where("id",$this->groupId)->update(["status"=>"valuation","updated_at"=>now()]);
        Log::info("Valuation Q triggered for group {$this->groupId}");
    }
}