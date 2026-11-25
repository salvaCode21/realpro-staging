<?php

namespace App\Services;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;

/**
 * 25 Nov 2026 -- the deadline-driven closure chain agreed this session (window close -> 3-day
 * wait -> KR2 -> 3-day response -> 3-day wait -> BATNA -> 5-day response -> MAQ -> reserve/
 * stall), plus Concept (i)/(ii) notifications. Shared here so the scheduled deadline jobs and
 * the member-early-request routes trigger each stage through the exact same code -- never two
 * places that could drift apart on what "triggering KR2" actually does.
 *
 * Notification channel: this app has no real email/WhatsApp send anywhere (confirmed
 * elsewhere in this codebase -- those are logged placeholders only). group_messages (the
 * group chat) is the one real, working, in-app channel every member already checks, so every
 * "notify all members" call here posts there -- named/addressed to specific members within
 * the message body where a notice is meant for a sub-group, since this app has no private-
 * messaging primitive at all.
 */
class ConsensusTimelineService
{
    public function logEvent(string $groupId, string $eventType, ?string $questionId = null, array $detail = []): void
    {
        DB::table('consensus_timeline_events')->insert([
            'id' => Str::uuid()->toString(),
            'group_id' => $groupId,
            'event_type' => $eventType,
            'question_id' => $questionId,
            'detail' => json_encode($detail),
            'created_at' => now(),
        ]);
    }

    /**
     * Posts a system notice to the group's chat, as "Coordinator" (the existing convention
     * every admin-side message already displays as). Visible to active AND reserve-listed
     * members alike -- see GroupMessageController::roleFor()'s own 25 Nov 2026 broadening.
     */
    public function notifyGroup(string $groupId, string $body): void
    {
        $senderId = $this->systemSenderFor($groupId);
        if (!$senderId) return; // no admin exists at all in this environment -- nothing to post as

        DB::table('group_messages')->insert([
            'id' => Str::uuid()->toString(),
            'group_id' => $groupId,
            'sender_user_id' => $senderId,
            'sender_role' => 'admin',
            'body' => $body,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }

    private function systemSenderFor(string $groupId): ?string
    {
        $group = DB::table('groups')->where('id', $groupId)->first();
        if ($group && $group->business_head_user_id) return $group->business_head_user_id;
        return DB::table('users')->where('is_admin', true)->orderBy('created_at')->value('id');
    }

    /**
     * kr2_pending -> kr2, either the 3-day wait elapsing or a member's early request.
     * 25 Nov 2026 -- was `FireGoalEngine::dispatch($groupId, 3, 'DB')`. That job is shared
     * with KR1 (round=1), so calling it meant this new build's own KR2 trigger still wired
     * directly into an old file. Per the owner's explicit instruction, KR2's own firing is now
     * its own copy, owned by this build -- fireKr2GoalEngine() below, cut from FireGoalEngine
     * and hardcoded to round=3/basket=DB (KR2 is never anything else). FireGoalEngine.php
     * itself is PARKED for this purpose; KR1 (round=1, via AllMembersVoted->TriggerGoalEngine)
     * still uses the original file unchanged, since KR1 is not part of this build.
     */
    public function triggerKr2(string $groupId, string $eventType = 'kr2_triggered'): void
    {
        DB::table('groups')->where('id', $groupId)->update([
            'status' => 'kr2', 'stage_entered_at' => now(), 'updated_at' => now(),
        ]);
        $this->fireKr2GoalEngine($groupId);
        $this->notifyGroup($groupId, 'An effort via KR2 is being tried to attempt consensus. Please check your updated position on each open question.');
        $this->logEvent($groupId, $eventType);
        $this->fireConceptTriggers($groupId);
    }

    /**
     * batna_pending -> batna, either the 3-day wait elapsing or a member's early request.
     * 25 Nov 2026 -- was `FireBatna::dispatch($groupId)`. BATNA has no caller outside this
     * build (confirmed by grep -- only triggerBatna() here and AdminController's gated manual
     * button ever dispatch it), so its entire firing logic is cut in whole below
     * (fireBatnaDialogue()). app/Jobs/FireBatna.php is PARKED, kept only as reference.
     */
    public function triggerBatna(string $groupId, string $eventType = 'batna_triggered'): void
    {
        DB::table('groups')->where('id', $groupId)->update([
            'status' => 'batna', 'stage_entered_at' => now(), 'updated_at' => now(),
        ]);
        $this->fireBatnaDialogue($groupId);
        $this->notifyGroup($groupId, 'An effort via BATNA is being tried to attempt consensus. Please respond to the final dialogue sent to you.');
        $this->logEvent($groupId, $eventType);
        $this->fireConceptTriggers($groupId);
    }

    /**
     * batna response window closing -> maq, fires immediately, no further wait.
     * 25 Nov 2026 -- was `FireMaq::dispatch($groupId)`. Same reasoning as triggerBatna() above
     * -- MAQ's firing (the notice itself, not its resolution -- see fireMaqNotice()'s own
     * comment) has no caller outside this build, cut in whole below.
     * app/Jobs/FireMaq.php is PARKED, kept only as reference.
     */
    public function triggerMaq(string $groupId): void
    {
        DB::table('groups')->where('id', $groupId)->update([
            'status' => 'maq', 'stage_entered_at' => now(), 'updated_at' => now(),
        ]);
        $this->fireMaqNotice($groupId);
        $this->notifyGroup($groupId, 'An effort via MAQ is being tried to attempt consensus. Please respond to the Majority Acceptance Question sent to you.');
        $this->logEvent($groupId, 'maq_triggered');
        $this->fireConceptTriggers($groupId);
    }

    /**
     * 25 Nov 2026 -- cut from app/Jobs/FireGoalEngine.php's own handle(), hardcoded to
     * round=3/basket='DB' (KR2's own GOAL-priority firing never applies to any other round or
     * basket). Content and logic otherwise unchanged from the original -- this is a literal
     * copy, not a rewrite, per the owner's explicit instruction to cut rather than reinvent.
     */
    private function fireKr2GoalEngine(string $groupId): void
    {
        $round = 3;
        $basket = 'DB';
        $engine = new ConsensusEngineService();
        $group = DB::table("groups")->where("id", $groupId)->first();
        $members = DB::table("group_members")->where("group_id", $groupId)->where("status", "active")->get();
        $questions = $engine->questionsForBasket($groupId, $basket);
        $allOptions = DB::table("options")->get()->keyBy("id");

        foreach ($questions as $question) {
            $votes = $engine->latestVotes($groupId, $question->id);
            if ($votes->isEmpty()) continue;

            $t = $engine->tally($groupId, $question);
            $cosine = $engine->cosineConcentration($t['non_anchor_voters']);
            $driver = $engine->driverDecision($t);
            $anchorOption = $t['anchor_option'];

            $groupVotesSummary = $votes->map(function ($v) use ($members, $allOptions) {
                $m = $members->firstWhere("id", $v->member_id);
                $opt = $allOptions[$v->option_id] ?? null;
                return ($m->anonymous_label ?? "?") . "(" . ($m->stake_pct ?? 0) . "%)→(" . ($opt->code ?? "?") . ")" . ($opt->is_anchor ? "★" : "");
            })->implode(" | ");

            foreach ($members as $member) {
                $memberVote = $votes->firstWhere("member_id", $member->id);
                if (!$memberVote) continue;

                $voterOption = $allOptions[$memberVote->option_id] ?? null;
                $voterCode = $voterOption->code ?? "";
                $voterDev = $voterOption->deviance_score ?? 0;
                $voterUser = DB::table("users")->where("id", $member->user_id)->first();

                if ($question->basket === 'DB' && $question->label === 'Ownership Structure' && $voterCode === "d") {
                    $goalCode = "D";
                    $krText = DB::table("kr_texts")->where("goal_code", "D")->where("is_active", true)->first();
                    $personalised = "NEW GROUP OFFER — you voted 100% self-ownership on Ownership Structure.\n\n"
                        . "(A) We can create a new group with you as the founding member — you hold 100% or invite co-buyers from your own network. Visit /form-group/new to start this.\n"
                        . "(B) You remain in this group. The group's chosen structure ring-fences your share — your management rights stay proportional to your stake; other partners cannot override your decisions within your own ownership percentage.\n\n"
                        . "Both run in parallel. Platform participation is never closed — you can dissolve a new group and rejoin this one at any time, stake permitting.";
                    DB::table("goal_assignments")->updateOrInsert(
                        ["group_id" => $groupId, "member_id" => $member->id, "question_id" => $question->id, "round" => $round],
                        ["id" => Str::uuid()->toString(), "goal_code" => $goalCode, "goal_label" => "Self-Ownership — New Group Offer", "kr_text_id" => $krText?->id, "kr_text_final" => $personalised, "dispatched" => false, "voter_moved_after" => null, "created_at" => now(), "updated_at" => now()]
                    );
                    Log::info("GOAL-D (immediate New Group offer) assigned to {$member->anonymous_label} on {$question->code} [KR2]");
                    continue;
                }

                $goalCode = null;
                $combinedNote = null;
                if ($voterOption?->is_anchor) {
                    $goalCode = "E";
                    if ($t['majority_is_anchor'] && $t['majority_pct'] >= 40) {
                        $combinedNote = "You are also with the majority of this group ({$t['majority_pct']}%). Your position is both the most popular AND the most efficient choice. Staying here grows consensus fastest.";
                    }
                } elseif ($this->kr2HasNegativeMovement($groupId, $member->id, $question->id, $voterDev, $round)) {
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

                $krText = DB::table("kr_texts")->where("goal_code", $goalCode)->where("is_active", true)->first();
                if (!$krText) { Log::warning("No KR text for GOAL-$goalCode [KR2]"); continue; }

                $stakeInr = ($member->stake_pct / 100) * ($group->property_cost ?? 0);
                $upsideInr = $stakeInr * 1.20;

                $personalised = str_replace(
                    ["[VOTER_NAME]", "[STAKE_PCT]", "[STAKE_INR]", "[PROPERTY_COST]", "[ANCHOR_OPTION]", "[VOTER_OPTION]", "[GROUP_VOTES]", "[GAP_PCT]", "[CONSENSUS_PCT]", "[UPSIDE_INR]", "[COMBINED_STAKE_PCT]"],
                    [$voterUser->name ?? $member->anonymous_label, $member->stake_pct . "%", "₹" . number_format($stakeInr), "₹" . number_format($group->property_cost ?? 0), $anchorOption?->display_name ?? "", $voterOption?->display_name ?? "", $groupVotesSummary, round(100 - $t['anchor_pct'], 2) . "%", $t['anchor_pct'] . "%", "₹" . number_format($upsideInr), $t['majority_pct'] . "%"],
                    $krText->template_text
                );

                if ($voterDev < 0) {
                    $personalised = "CONCERN QUERY — before anything else: what is your specific concern with the group's position on {$question->label}?\n\n" . $personalised;
                }
                if ($combinedNote) {
                    $personalised .= "\n\n" . $combinedNote;
                }
                if ($cosine['label'] && count($t['non_anchor_voters']) > 1) {
                    $personalised .= "\n\n[Engine note — not shown to other voters: {$cosine['label']}, driver={$driver['driver']}]";
                }

                DB::table("goal_assignments")->updateOrInsert(
                    ["group_id" => $groupId, "member_id" => $member->id, "question_id" => $question->id, "round" => $round],
                    ["id" => Str::uuid()->toString(), "goal_code" => $goalCode, "goal_label" => $krText->title, "kr_text_id" => $krText->id, "kr_text_final" => $personalised, "dispatched" => false, "voter_moved_after" => null, "created_at" => now(), "updated_at" => now()]
                );

                Log::info("GOAL-$goalCode assigned to {$member->anonymous_label} on {$question->code} [driver={$driver['driver']}] [KR2]");
            }
        }

        \App\Jobs\SendKrTexts::dispatch($groupId, $round);
        Log::info("KR2 GOAL Engine complete for group {$groupId}");
    }

    private function kr2HasNegativeMovement(string $groupId, string $memberId, string $questionId, int $currentDev, int $round): bool
    {
        $prevVote = DB::table("votes")->where("group_id", $groupId)->where("member_id", $memberId)->where("question_id", $questionId)->where("round", $round - 1)->where("is_current", true)->first();
        if (!$prevVote) return false;
        $prevOption = DB::table("options")->where("id", $prevVote->option_id)->first();
        return $currentDev < ($prevOption->deviance_score ?? 0);
    }

    /**
     * 25 Nov 2026 -- cut from app/Jobs/FireBatna.php's own handle(). Content and logic
     * unchanged from the original.
     */
    private function fireBatnaDialogue(string $groupId): void
    {
        $engine = new ConsensusEngineService();
        $members = DB::table("group_members")->where("group_id", $groupId)->where("status", "active")->get();
        $questions = $engine->questionsForBasket($groupId, 'DB');
        foreach ($members as $member) {
            foreach ($questions as $question) {
                $kr1Vote = DB::table("votes")->where("group_id", $groupId)->where("member_id", $member->id)->where("question_id", $question->id)->where("round", 1)->where("is_current", true)->first();
                if (!$kr1Vote) continue;

                $latestVote = DB::table("votes")->where("group_id", $groupId)->where("member_id", $member->id)->where("question_id", $question->id)->where("is_current", true)->orderByDesc("round")->first();
                $currentOption = DB::table("options")->where("id", $latestVote->option_id)->first();
                if ($currentOption?->is_anchor) continue;

                $t = $engine->tally($groupId, $question);
                $target = $engine->batnaTarget($t);
                $targetOption = $target === 'anchor'
                    ? $t['anchor_option']
                    : ($t['majority_option_id'] ? DB::table('options')->where('id', $t['majority_option_id'])->first() : $t['anchor_option']);

                $priorGoals = DB::table('goal_assignments')
                    ->where('group_id', $groupId)->where('member_id', $member->id)->where('question_id', $question->id)
                    ->whereIn('round', [1, 3])->pluck('kr_text_final');
                $bundle = $priorGoals->filter()->unique()->implode("\n\n---\n\n");

                $batnaText = "BATNA — FINAL DIALOGUE on {$question->label}\n\n"
                    . "Your current position: {$currentOption->display_name}\n"
                    . ($target === 'anchor'
                        ? "Group anchor: {$targetOption?->display_name}\n\nThe group's position is close enough to the anchor that moving there is still the clearest path to consensus."
                        : "Group's real direction: {$targetOption?->display_name} ({$t['majority_pct']}% weighted)\n\nThe group's actual direction has moved past the original anchor option. Rather than ask you to move to a position the group itself has moved away from, this asks whether you can accept the group's real direction instead.")
                    . "\n\nIMPORTANT — PLEASE READ BEFORE YOUR BATNA RESPONSE: this is the final consensus dialogue round before the group moves to decision. If you do not move your vote toward the target above, you will be placed on the Reserve List for this question. This is never a permanent exit — you may rejoin at any time by confirming agreement with the current consensus."
                    . ($bundle ? "\n\n--- Prior guidance you received on this question ---\n\n{$bundle}" : "");

                DB::table("goal_assignments")->updateOrInsert(
                    ["group_id" => $groupId, "member_id" => $member->id, "question_id" => $question->id, "round" => 2],
                    ["id" => Str::uuid()->toString(), "goal_code" => "BATNA", "goal_label" => "BATNA Final Dialogue", "kr_text_id" => null, "kr_text_final" => $batnaText, "batna_target" => $target, "batna_target_option_id" => $targetOption?->id, "dispatched" => false, "voter_moved_after" => null, "created_at" => now(), "updated_at" => now()]
                );
                Log::info("BATNA fired for {$member->anonymous_label} on {$question->code} target={$target}");
            }
        }
        \App\Jobs\SendKrTexts::dispatch($groupId, 2);
    }

    /**
     * 25 Nov 2026 -- cut from app/Jobs/FireMaq.php's own handle(). Content and logic unchanged
     * from the original. (MAQ's RESOLUTION, once responses land, still lives in
     * VoterController::evaluateMaq()/CheckMaqWindow -- that's genuinely shared, live
     * infrastructure used every time any member responds to MAQ regardless of which build
     * triggered it, not something exclusive to this new chain, so it was not cut here.)
     */
    private function fireMaqNotice(string $groupId): void
    {
        $members = DB::table("group_members")->where("group_id", $groupId)->where("status", "active")->get();
        $questions = DB::table("db_questions")
            ->where("basket", "DB")
            ->where(function ($q) use ($groupId) { $q->whereNull("group_id")->orWhere("group_id", $groupId); })
            ->orderBy("sequence")->get();
        $group = DB::table('groups')->where('id', $groupId)->first();
        $threshold = (float) ($group->pinned_maq_threshold_pct ?? config('consensus.maq_threshold_pct', 75));
        $maqText = "MAJORITY ACCEPTANCE QUESTION\n\nThe group will proceed on the basis that all critical financial and ownership decisions are decided by the majority of active members, where {$threshold}% of cast votes constitutes a valid decision.\n\nFor the question(s) where you have not reached the consensus position — do you accept this ruling?\n\nYES — I accept majority governance. I remain a full active member.\nNO — I need more time. I will be placed on the Reserve List for this question only. I can rejoin at any time.";
        foreach ($members as $member) {
            foreach ($questions as $question) {
                $batnaResponse = DB::table("batna_responses")->where("group_id", $groupId)->where("member_id", $member->id)->where("question_id", $question->id)->first();
                if (!$batnaResponse) continue;
                if ($batnaResponse->response === "yes") continue;

                if ($question->code === "DB1" && $batnaResponse->option_id) {
                    $optCode = DB::table("options")->where("id", $batnaResponse->option_id)->value("code");
                    if ($optCode === "d") continue;
                }

                DB::table("goal_assignments")->updateOrInsert(
                    ["group_id" => $groupId, "member_id" => $member->id, "question_id" => $question->id, "round" => 4],
                    ["id" => Str::uuid()->toString(), "goal_code" => "MAQ", "goal_label" => "Majority Acceptance Question", "kr_text_id" => null, "kr_text_final" => $maqText, "dispatched" => false, "voter_moved_after" => null, "created_at" => now(), "updated_at" => now()]
                );
                Log::info("MAQ fired for {$member->anonymous_label} on {$question->code}");
            }
        }
        \App\Jobs\SendKrTexts::dispatch($groupId, 4);
    }

    /**
     * The group-wide "consensus is not succeeding" notice -- visible to active AND reserved
     * members, re-fired on config('consensus.stall_notice_interval_days') for as long as the
     * group stays stuck. $isRefire only changes the logged event_type/wording, not the logic.
     */
    public function sendStallNotice(string $groupId, bool $isRefire = false): void
    {
        DB::table('groups')->where('id', $groupId)->update([
            'status' => 'consensus_stalled', 'stage_entered_at' => now(), 'updated_at' => now(),
        ]);

        $lines = ["CONSENSUS IS NOT SUCCEEDING at this time."];
        $questions = (new ConsensusEngineService())->questionsForBasket($groupId, 'DB');
        foreach ($questions as $q) {
            $c = DB::table('group_consensus')->where('group_id', $groupId)->where('question_id', $q->id)->first();
            $pct = $c->anchor_pct ?? 0;
            $status = ($c->status ?? 'voting') === 'resolved' ? 'resolved' : 'open';
            $lines[] = "- {$q->label}: {$pct}% ({$status})";
        }
        $lines[] = "The group may now wait for a change in voting, or for more members to join to close the stake gap.";
        $this->notifyGroup($groupId, implode("\n", $lines));
        $this->logEvent($groupId, $isRefire ? 'stall_notice_refire' : 'stall_notice');
    }

    /** Concept (i)/(ii) -- logged and notified every qualifying hit, never deduplicated. */
    public function fireConceptTriggers(string $groupId): void
    {
        $engine = new ConsensusEngineService();
        foreach ($engine->conceptTriggerCandidates($groupId) as $c) {
            DB::table('concept_trigger_events')->insert([
                'id' => Str::uuid()->toString(),
                'group_id' => $groupId,
                'concept' => $c['concept'],
                'excluded_question_id' => $c['excluded_question_id'],
                'excluded_member_id' => $c['excluded_member_id'],
                'member_ids' => json_encode($c['member_ids']),
                'combined_stake_pct' => $c['combined_stake_pct'],
                'created_at' => now(),
            ]);

            $labels = DB::table('group_members')->whereIn('id', $c['member_ids'])->pluck('anonymous_label')->implode(', ');
            $body = "POSSIBILITY: {$labels} are currently aligned together, holding {$c['combined_stake_pct']}% combined.";
            if ($c['excluded_question_id']) {
                $qLabel = DB::table('db_questions')->where('id', $c['excluded_question_id'])->value('label');
                $body .= " This considers setting aside the question \"{$qLabel}\" for now.";
            }
            if ($c['excluded_member_id']) {
                $mLabel = DB::table('group_members')->where('id', $c['excluded_member_id'])->value('anonymous_label');
                $body .= " This considers proceeding without {$mLabel}; {$mLabel} is informed of this possibility and may choose to realign instead.";
            }
            $body .= " You may explore voluntarily raising your own stakes between yourselves to reach 100% on this basis.";
            $this->notifyGroup($groupId, $body);
        }
    }
}
