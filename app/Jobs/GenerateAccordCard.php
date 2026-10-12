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

class GenerateAccordCard implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;
    public function __construct(public string $groupId) {}

    public function handle(): void
    {
        $group = DB::table("groups")->where("id",$this->groupId)->first();
        $members = DB::table("group_members")->where("group_id",$this->groupId)->where("status","active")->get();
        // group_consensus has no is_resolved/winning_option_id columns (confirmed against
        // migration 2026_09_02_135217) -- the real columns are status='resolved' and
        // majority_option_id. The old reference would have thrown a real "column does not
        // exist" error the first time a real group reached 75% GO and this job actually ran.
        $consensus = DB::table("group_consensus")->where("group_id",$this->groupId)->where("status","resolved")->get();
        $terms = [];
        foreach ($consensus as $c) {
            $question = DB::table("db_questions")->where("id",$c->question_id)->first();
            $winningOption = DB::table("options")->where("id",$c->majority_option_id)->first();
            if ($question && $winningOption) { $terms[] = $question->label.": ".$winningOption->display_name; }
        }
        // go_decision_at/member_count/agreed_terms were never real columns on accord_records
        // (confirmed against migration 2026_09_02_135220) and nothing reads them -- both real
        // consumers (VoterController::accordCard()/purchaseVote()) already recompute the same
        // "agreed terms" live from db1/db2/db3/valuation_option_id instead. Dropped rather than
        // migrated in, since adding write-only columns nothing reads would just be guessing.
        DB::table("accord_records")->updateOrInsert(
            ["group_id"=>$this->groupId],
            ["id"=>Str::uuid()->toString(),"charter_pdf_url"=>null,"accord_card_url"=>null,"blockchain_hash"=>null,"created_at"=>now(),"updated_at"=>now()]
        );
        // 'communications' is not a valid groups.status value (confirmed against migration
        // 2026_09_02_135212's enum -- 13 real values, 'communications' isn't one). This would
        // have thrown a real CHECK-constraint error. purchaseVoteSubmit() already sets
        // status='agreement' right before dispatching this job, so there's nothing left for
        // this job to set -- removed rather than guessed at a replacement value.
        Log::info("Accord card generated for group {$this->groupId}");
    }
}