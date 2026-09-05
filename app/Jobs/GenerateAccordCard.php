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
        $consensus = DB::table("group_consensus")->where("group_id",$this->groupId)->where("is_resolved",true)->get();
        $terms = [];
        foreach ($consensus as $c) {
            $question = DB::table("db_questions")->where("id",$c->question_id)->first();
            $winningOption = DB::table("options")->where("id",$c->winning_option_id)->first();
            if ($question && $winningOption) { $terms[] = $question->label.": ".$winningOption->display_name; }
        }
        DB::table("accord_records")->updateOrInsert(
            ["group_id"=>$this->groupId],
            ["id"=>Str::uuid()->toString(),"go_decision_at"=>now(),"member_count"=>$members->count(),"agreed_terms"=>json_encode($terms),"charter_pdf_url"=>null,"accord_card_url"=>null,"blockchain_hash"=>null,"created_at"=>now(),"updated_at"=>now()]
        );
        DB::table("groups")->where("id",$this->groupId)->update(["status"=>"communications","updated_at"=>now()]);
        Log::info("Accord card generated for group {$this->groupId}");
    }
}