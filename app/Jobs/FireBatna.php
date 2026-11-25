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
use App\Services\ConsensusEngineService;

// 25 Nov 2026 -- PARKED. This job has no caller anywhere in the app anymore -- its full
// content was cut into ConsensusTimelineService::fireBatnaDialogue(), per the owner's
// explicit instruction that the new deadline-chain build own this logic directly rather than
// calling out to this file. Kept in place, unused, as a reference copy -- same "never delete"
// convention as every other retired mechanism in this app.
class FireBatna implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;
    public function __construct(public string $groupId) {}

    // Rebuilt 24 Nov 2026 restoring the original "BATNA Engine — Rules" design (owner's
    // uploaded BATNA_Complete_Package file, Rule 1 R1-A..E). The old version always pushed
    // every off-anchor voter toward the fixed anchor option. The restored rule is adaptive:
    // if the real majority has drifted far enough from the anchor (gap > 30 weighted points),
    // BATNA pushes toward the MAJORITY instead -- the anchor argument alone won't work at
    // that point, and insisting on it is the thing the original design explicitly warns
    // against ("anchor argument alone will not work... social proof of majority is the
    // primary lever"). Also restores Rule 5: every BATNA voter gets the FULL bundled KR
    // package (every GOAL message that applies to them), not one fixed generic paragraph.
    public function handle(): void
    {
        $engine = new ConsensusEngineService();
        $members = DB::table("group_members")->where("group_id",$this->groupId)->where("status","active")->get();
        $questions = $engine->questionsForBasket($this->groupId, 'DB');
        foreach ($members as $member) {
            foreach ($questions as $question) {
                $kr1Vote = DB::table("votes")->where("group_id",$this->groupId)->where("member_id",$member->id)->where("question_id",$question->id)->where("round",1)->where("is_current",true)->first();
                if (!$kr1Vote) continue; // never voted on this question at all

                $latestVote = DB::table("votes")->where("group_id",$this->groupId)->where("member_id",$member->id)->where("question_id",$question->id)->where("is_current",true)->orderByDesc("round")->first();
                $currentOption = DB::table("options")->where("id",$latestVote->option_id)->first();
                if ($currentOption?->is_anchor) continue;

                $t = $engine->tally($this->groupId, $question);
                $target = $engine->batnaTarget($t);
                $targetOption = $target === 'anchor'
                    ? $t['anchor_option']
                    : ($t['majority_option_id'] ? DB::table('options')->where('id', $t['majority_option_id'])->first() : $t['anchor_option']);

                // Bundle every applicable GOAL message this member has already received on
                // this question (G/F/B/E from KR1-KR2) into one package, per Rule 5, plus the
                // fixed BATNA framing and warning text. Rounds 1 and 3 are KR1 and KR2's own
                // GOAL firings. 25 Nov 2026 -- round 2 removed from this list: it's BATNA's
                // OWN round now (moved here from 3 to resolve the KR2 write collision -- see
                // this file's own round=2 comment below). Leaving it in would have bundled a
                // member's own PRIOR BATNA message into a RE-fired BATNA message as if it were
                // separate prior guidance, on any re-trigger.
                $priorGoals = DB::table('goal_assignments')
                    ->where('group_id', $this->groupId)->where('member_id', $member->id)->where('question_id', $question->id)
                    ->whereIn('round', [1, 3])->pluck('kr_text_final');
                $bundle = $priorGoals->filter()->unique()->implode("\n\n---\n\n");

                $batnaText = "BATNA — FINAL DIALOGUE on {$question->label}\n\n"
                    ."Your current position: {$currentOption->display_name}\n"
                    .($target === 'anchor'
                        ? "Group anchor: {$targetOption?->display_name}\n\nThe group's position is close enough to the anchor that moving there is still the clearest path to consensus."
                        : "Group's real direction: {$targetOption?->display_name} ({$t['majority_pct']}% weighted)\n\nThe group's actual direction has moved past the original anchor option. Rather than ask you to move to a position the group itself has moved away from, this asks whether you can accept the group's real direction instead.")
                    ."\n\nIMPORTANT — PLEASE READ BEFORE YOUR BATNA RESPONSE: this is the final consensus dialogue round before the group moves to decision. If you do not move your vote toward the target above, you will be placed on the Reserve List for this question. This is never a permanent exit — you may rejoin at any time by confirming agreement with the current consensus."
                    .($bundle ? "\n\n--- Prior guidance you received on this question ---\n\n{$bundle}" : "");

                // 25 Nov 2026 -- was round=3 here, which collided head-on with KR2's own new
                // goal_assignments firing (ConsensusTimelineService::triggerKr2() also writes
                // round=3, via FireGoalEngine). Since BATNA fires after KR2 in the real chain,
                // that collision meant BATNA's own updateOrInsert silently overwrote and
                // destroyed KR2's stored message for the same (group,member,question) --
                // confirmed by reading both write sites directly, not assumed. Moved to round=2,
                // confirmed free (grepped every goal_assignments.round reference in the app).
                DB::table("goal_assignments")->updateOrInsert(
                    ["group_id"=>$this->groupId,"member_id"=>$member->id,"question_id"=>$question->id,"round"=>2],
                    ["id"=>Str::uuid()->toString(),"goal_code"=>"BATNA","goal_label"=>"BATNA Final Dialogue","kr_text_id"=>null,"kr_text_final"=>$batnaText,"batna_target"=>$target,"batna_target_option_id"=>$targetOption?->id,"dispatched"=>false,"voter_moved_after"=>null,"created_at"=>now(),"updated_at"=>now()]
                );
                Log::info("BATNA fired for {$member->anonymous_label} on {$question->code} target={$target}");
            }
        }
        // 25 Nov 2026 -- stamps stage_entered_at too, so CheckBatnaWindow's 5-day response
        // clock has a correct start time whichever path triggered BATNA (the automatic
        // deadline, a member's early request, or admin's own manual button).
        DB::table("groups")->where("id",$this->groupId)->update(["status"=>"batna","stage_entered_at"=>now(),"updated_at"=>now()]);
        // 25 Nov 2026 -- was dispatch(..., 3), left stale after moving this job's own
        // goal_assignments write (above) to round=2. Calling SendKrTexts with the wrong round
        // meant it queried round=3 -- KR2's rows, already dispatched by KR2 itself -- so this
        // call silently did nothing, and BATNA's own round=2 rows never got marked dispatched
        // at all. Found by re-checking every SendKrTexts::dispatch() call site against its
        // matching goal_assignments round after the round-2/3 fix, not assumed consistent.
        SendKrTexts::dispatch($this->groupId, 2);
    }
}
