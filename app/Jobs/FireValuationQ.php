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
        $db2Id = DB::table("db_questions")->where("code","DB2")->value("id");
        $db3Id = DB::table("db_questions")->where("code","DB3")->value("id");
        $db2Resolved = DB::table("group_consensus")->where("group_id",$this->groupId)->where("question_id",$db2Id)->where("status","resolved")->exists();
        $db3Resolved = DB::table("group_consensus")->where("group_id",$this->groupId)->where("question_id",$db3Id)->where("status","resolved")->exists();
        if (!$db2Resolved || !$db3Resolved) { Log::warning("DB2/DB3 not resolved for group {$this->groupId}"); return; }
        DB::table("groups")->where("id",$this->groupId)->update(["status"=>"valuation","updated_at"=>now()]);
        Log::info("Valuation Q triggered for group {$this->groupId}");
    }
}