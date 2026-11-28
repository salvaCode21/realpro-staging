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

class FireGoalEngine implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    // 24 Nov 2026 -- $basket added restoring the original 3-basket design (DB/MH/MI); defaults
    // to DB so every existing call site keeps working unchanged.
    public function __construct(public string $groupId, public int $round = 1, public string $basket = 'DB') {}

    public function handle(): void
    {
        $engine = new ConsensusEngineService();
        $group = DB::table("groups")->where("id", $this->groupId)->first();
        $members = DB::table("group_members")->where("group_id", $this->groupId)->where("status","active")->get();
        $questions = $engine->questionsForBasket($this->groupId, $this->basket);
        $allOptions = DB::table("options")->get()->keyBy("id");

        foreach ($questions as $question) {
            // 25 Nov 2026 -- was an exact round==$this->round filter, which only ever worked
            // because round=1/2 votes already exist by the time GOAL fires for them. KR2
            // (round=3) fires off each member's LATEST current position (most likely their
            // round=2 window revision) -- no round=3 vote exists yet at firing time, so this
            // now reads the real latest-current vote regardless of round, same definition
            // ConsensusEngineService::tally() already uses.
            $votes = $engine->latestVotes($this->groupId, $question->id);
            if ($votes->isEmpty()) continue;

            $t = $engine->tally($this->groupId, $question);
            $cosine = $engine->cosineConcentration($t['non_anchor_voters']);
            $driver = $engine->driverDecision($t);
            $anchorOption = $t['anchor_option'];

            // 27 Nov 2026 -- owner's correction, re-derived exhaustively from every row of File
            // 1's own "1 — Vote Matrix"/"3 — Pivot & KR Engine" sheets (not a sample case): one
            // group-wide broadcast per firing, chosen by ConsensusEngineService::consensusStatus(),
            // separate from each individual voter's own ordinary GOAL message below (unchanged).
            $status = $engine->consensusStatus($t, $question);
            $timeline = new \App\Services\ConsensusTimelineService();
            if ($status === 'INDETERMINATE') {
                $timeline->notifyGroup($this->groupId, $engine->clarificationNeededMessage($question, $anchorOption));
            } elseif ($status === 'DEAL-BLOCKED') {
                $timeline->notifyGroup($this->groupId, $engine->dealBreakerAlertMessage($question, $anchorOption));
            } elseif ($status === 'DIVERGENT') {
                $timeline->notifyGroup($this->groupId, $engine->divergenceAlertMessage($question, $t, $anchorOption));
            } elseif ($status === 'KR ACTIVE') {
                $timeline->notifyGroup($this->groupId, $engine->factualComparisonNoticeMessage($question, $anchorOption));
            }

            $groupVotesSummary = $votes->map(function($v) use ($members,$allOptions) {
                $m = $members->firstWhere("id",$v->member_id);
                $opt = $allOptions[$v->option_id] ?? null;
                return ($m->anonymous_label ?? "?")."(".($m->stake_pct ?? 0)."%)→(".($opt->code ?? "?").")".($opt->is_anchor ? "★" : "");
            })->implode(" | ");

            foreach ($members as $member) {
                $memberVote = $votes->firstWhere("member_id",$member->id);
                if (!$memberVote) continue;

                $voterOption = $allOptions[$memberVote->option_id] ?? null;
                $voterCode = $voterOption->code ?? "";
                $voterDev = $voterOption->deviance_score ?? 0;
                $voterUser = DB::table("users")->where("id",$member->user_id)->first();

                // 24 Nov 2026, restored from the original "SP-01 / Rule 4" hard rule (BATNA_
                // Complete_Package): a 100% self-ownership vote fires an IMMEDIATE New Group
                // offer at the KR stage itself, not after BATNA. Wired to the existing "Form
                // Your own Group" flow rather than a parallel mechanism.
                if ($question->basket === 'DB' && $question->label === 'Ownership Structure' && $voterCode === "d") {
                    $goalCode = "D";
                    $krText = $engine->selectKrText("D", $question->id, $voterCode);
                    // 27 Nov 2026 -- File 2's own real 3-way SP-01 pathway (A/B/C), not the
                    // earlier 2-way version; shared with ConsensusTimelineService's KR2/BATNA.
                    $personalised = $engine->selfOwnershipNewGroupMessage();
                    DB::table("goal_assignments")->updateOrInsert(
                        ["group_id"=>$this->groupId,"member_id"=>$member->id,"question_id"=>$question->id,"round"=>$this->round],
                        ["id"=>Str::uuid()->toString(),"goal_code"=>$goalCode,"goal_label"=>"Self-Ownership — New Group Offer","kr_text_id"=>$krText?->id,"kr_text_final"=>$personalised,"dispatched"=>false,"voter_moved_after"=>null,"created_at"=>now(),"updated_at"=>now()]
                    );
                    Log::info("GOAL-D (immediate New Group offer) assigned to {$member->anonymous_label} on {$question->code}");
                    continue;
                }

                // GOAL Priority, restored combinable form: D is handled above (own branch).
                // E absorbs A's "you're also with the majority" signal when they point to the
                // same option (System Corrections #2/#7 -- majority is only "meaningful" at
                // ≥40% weighted, below that it's a plurality and GOAL-C applies instead).
                $goalCode = null;
                $combinedNote = null;
                if ($voterOption?->is_anchor) {
                    $goalCode = "E";
                    if ($t['majority_is_anchor'] && $t['majority_pct'] >= 40) {
                        $combinedNote = "You are also with the majority of this group ({$t['majority_pct']}%). Your position is both the most popular AND the most efficient choice. Staying here grows consensus fastest — every other voter moving to anchor joins your position, not a different one.";
                    }
                } elseif ($this->round >= 2 && $this->hasNegativeMovement($member->id,$question->id,$voterDev)) {
                    $goalCode = "F";
                } elseif ($voterDev >= 2 && abs($voterDev - ($anchorOption?->deviance_score ?? 3)) <= 1) {
                    $goalCode = "G";
                } elseif ($t['majority_pct'] < 40) {
                    $goalCode = "C";
                } elseif ($voterDev < 0) {
                    $goalCode = "B";
                } else {
                    $goalCode = "A";
                }

                // 26 Nov 2026 -- was a bare goal_code lookup, ignoring the real per-question/
                // per-option targeting the seed data actually carries. See
                // ConsensusEngineService::selectKrText()'s own doc comment for the fix.
                $krText = $engine->selectKrText($goalCode, $question->id, $voterCode);
                if (!$krText) { Log::warning("No KR text for GOAL-$goalCode"); continue; }

                $stakeInr = ($member->stake_pct / 100) * ($group->property_cost ?? 0);
                $upsideInr = $stakeInr * 1.20;

                $personalised = str_replace(
                    ["[VOTER_NAME]","[STAKE_PCT]","[STAKE_INR]","[PROPERTY_COST]","[ANCHOR_OPTION]","[VOTER_OPTION]","[GROUP_VOTES]","[GAP_PCT]","[CONSENSUS_PCT]","[UPSIDE_INR]","[COMBINED_STAKE_PCT]"],
                    [$voterUser->name ?? $member->anonymous_label, $member->stake_pct."%", "₹".number_format($stakeInr), "₹".number_format($group->property_cost ?? 0), $anchorOption?->display_name ?? "", $voterOption?->display_name ?? "", $groupVotesSummary, round(100-$t['anchor_pct'],2)."%", $t['anchor_pct']."%", "₹".number_format($upsideInr), $t['majority_pct']."%"],
                    $krText->template_text
                );

                // Restored sequencing: negative-deviance voters get a concern query FIRST,
                // then the persuasive vector-attack content -- never persuasion alone (V15
                // "R1 Logic/IF/Tag", System Corrections #2).
                if ($voterDev < 0) {
                    $personalised = "CONCERN QUERY — before anything else: what is your specific concern with the group's position on {$question->label}?\n\n" . $personalised;
                }
                if ($combinedNote) {
                    $personalised .= "\n\n" . $combinedNote;
                }
                // 27 Nov 2026 -- System Corrections #3 (Cell E7), corrected per the owner's own
                // review of the xlsx audit: this must be universal, data-driven code that
                // generates a real itemised comparison for ANY question/option, not a one-sided
                // paragraph. Delegates to ConsensusEngineService::comparisonTable(), which pairs
                // each side's own options.comparison_points by dimension when populated, falling
                // back to the plain whole-description comparison otherwise.
                if ($goalCode === "B" && $voterOption && $anchorOption) {
                    $personalised .= "\n\n" . $engine->comparisonTable($voterOption, $anchorOption);
                    // 27 Nov 2026 -- the real trailing sentence File 1 attaches to every
                    // individual non-anchor-voter message, basket-specific: DB's own M-column
                    // text ends "If maintained after KR, DB-block notification issued to all
                    // buyers"; MH/MI's own KR-L2 cells end with the stake-rebalancing warning.
                    $personalised .= $question->basket === 'DB'
                        ? "\n\nIf you maintain this position after this KR, a DB-block notification will be issued to all buyers."
                        : "\n\nNote: if you maintain this position and anchor stake stays below {$question->consensus_threshold}%, stake rebalancing or pool expansion review will be triggered.";
                }

                // 27 Nov 2026 -- System Corrections #4: GOAL-V resolution text, keyed on the
                // voter's own stated concern mentioning valuation, or the anchor option's own
                // description doing so. Was gated to goalCode E/F only -- a faithful but overly
                // narrow transcription of the one worked correction-row example, which happened
                // to involve an E/F voter. Confirmed wrong by File 8's own audit: 3 independent
                // real scenarios in that file (V2/V3 on DB3, V3/V4 on the restored DB6) raise a
                // genuine valuation concern while landing on GOAL-B/C/G under the live priority
                // chain -- the concern is orthogonal to which GOAL a voter's deviance/movement
                // puts them in, so the gate is removed; this now fires whenever the concern
                // text itself calls for it, regardless of goalCode.
                $mentionsValuation = fn($s) => $s && str_contains(mb_strtolower($s), 'valuation');
                if ($mentionsValuation($memberVote->concern_text ?? null) || $mentionsValuation($anchorOption?->description)) {
                    $personalised .= "\n\nGOAL-V RESOLUTION — Valuation Concern Addressed\n\n"
                        ."Valuation complexity is a real concern. Here is how the platform resolves it:\n"
                        ."(1) Agreed Upfront Formula: Stamp Duty Circle Rate + annual appreciation % (e.g. 8% per year held) = simple, verifiable, public data.\n"
                        ."(2) Obligation Continuity: Exit seller continues paying maintenance obligations until valuation is finalised — protects remaining members from cost burden.\n"
                        ."(3) Platform as Reference: Platform records each year's agreed valuation benchmark. No ad-hoc negotiation at time of exit.\n\n"
                        ."This resolves the concern without changing the anchor option.";
                }

                if ($cosine['label'] && count($t['non_anchor_voters']) > 1) {
                    $personalised .= "\n\n[Engine note — not shown to other voters: {$cosine['label']}, driver={$driver['driver']}]";
                }

                DB::table("goal_assignments")->updateOrInsert(
                    ["group_id"=>$this->groupId,"member_id"=>$member->id,"question_id"=>$question->id,"round"=>$this->round],
                    ["id"=>Str::uuid()->toString(),"goal_code"=>$goalCode,"goal_label"=>$krText->title,"kr_text_id"=>$krText->id,"kr_text_final"=>$personalised,"dispatched"=>false,"voter_moved_after"=>null,"created_at"=>now(),"updated_at"=>now()]
                );

                Log::info("GOAL-$goalCode assigned to {$member->anonymous_label} on {$question->code} [driver={$driver['driver']}]");
            }
        }

        // 25 Nov 2026 -- guarded to round===1 only. KR2 (round=3, DB basket) no longer flows
        // through this file at all -- its own cut copy now lives in
        // ConsensusTimelineService::fireKr2GoalEngine(), so this file is used only by KR1
        // (round=1, via AllMembersVoted->TriggerGoalEngine) and MH/MI's own round=1 firing
        // (RecalculateConsensus/VoteController), neither of which is part of the KR2/BATNA/MAQ
        // deadline-chain build. Kept exactly as-is for those two live, unrelated uses.
        if ($this->basket === 'DB' && $this->round === 1) {
            DB::table("groups")->where("id",$this->groupId)->update(["status"=>"goal_fired","updated_at"=>now()]);
        }
        SendKrTexts::dispatch($this->groupId, $this->round);
        Log::info("GOAL Engine complete for group {$this->groupId} [{$this->basket}]");
    }

    private function hasNegativeMovement(string $memberId, string $questionId, int $currentDev): bool
    {
        $prevVote = DB::table("votes")->where("member_id",$memberId)->where("question_id",$questionId)->where("round",$this->round - 1)->where("is_current",true)->first();
        if (!$prevVote) return false;
        $prevOption = DB::table("options")->where("id",$prevVote->option_id)->first();
        return $currentDev < ($prevOption->deviance_score ?? 0);
    }
}
