<?php

namespace App\Services;

use Illuminate\Support\Facades\DB;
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

    /** kr2_pending -> kr2, either the 3-day wait elapsing or a member's early request. */
    public function triggerKr2(string $groupId, string $eventType = 'kr2_triggered'): void
    {
        DB::table('groups')->where('id', $groupId)->update([
            'status' => 'kr2', 'stage_entered_at' => now(), 'updated_at' => now(),
        ]);
        \App\Jobs\FireGoalEngine::dispatch($groupId, 3, 'DB');
        $this->notifyGroup($groupId, 'An effort via KR2 is being tried to attempt consensus. Please check your updated position on each open question.');
        $this->logEvent($groupId, $eventType);
        $this->fireConceptTriggers($groupId);
    }

    /** batna_pending -> batna, either the 3-day wait elapsing or a member's early request. */
    public function triggerBatna(string $groupId, string $eventType = 'batna_triggered'): void
    {
        DB::table('groups')->where('id', $groupId)->update([
            'status' => 'batna', 'stage_entered_at' => now(), 'updated_at' => now(),
        ]);
        \App\Jobs\FireBatna::dispatch($groupId);
        $this->notifyGroup($groupId, 'An effort via BATNA is being tried to attempt consensus. Please respond to the final dialogue sent to you.');
        $this->logEvent($groupId, $eventType);
        $this->fireConceptTriggers($groupId);
    }

    /** batna response window closing -> maq, fires immediately, no further wait. */
    public function triggerMaq(string $groupId): void
    {
        DB::table('groups')->where('id', $groupId)->update([
            'status' => 'maq', 'stage_entered_at' => now(), 'updated_at' => now(),
        ]);
        \App\Jobs\FireMaq::dispatch($groupId);
        $this->notifyGroup($groupId, 'An effort via MAQ is being tried to attempt consensus. Please respond to the Majority Acceptance Question sent to you.');
        $this->logEvent($groupId, 'maq_triggered');
        $this->fireConceptTriggers($groupId);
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
