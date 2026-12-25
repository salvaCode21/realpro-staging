<?php

namespace App\Services;

use Illuminate\Support\Facades\DB;

/**
 * 25 Dec 2026 -- the first writer goal_assignments.voter_moved_after has ever had.
 *
 * Called right after a member saves a new vote. If that member received a KR message for
 * this question before this vote, and the new option differs from the option they held
 * when the message was prepared, the message is marked as "member moved afterwards".
 * The KR Texts screen's move rate is moved / sent from these flags (kr_texts.move_count is
 * never written and is no longer read).
 *
 * Only the most recent un-judged message for that question is marked, so one vote change
 * credits one message. Never throws: a tracking failure must not break voting.
 */
class KrMoveTracker
{
    public static function record(string $groupId, string $memberId, string $questionId, string $newOptionId): void
    {
        try {
            $ga = DB::table('goal_assignments')
                ->where('group_id', $groupId)->where('member_id', $memberId)->where('question_id', $questionId)
                ->whereNotNull('kr_text_id')->whereNull('voter_moved_after')
                ->orderByDesc('fired_at')->first(['id', 'fired_at']);
            if (!$ga) return;

            // The option the member held when the message was prepared.
            $before = DB::table('votes')
                ->where('group_id', $groupId)->where('member_id', $memberId)->where('question_id', $questionId)
                ->where('created_at', '<=', $ga->fired_at)
                ->orderByDesc('created_at')->value('option_id');

            if ($before && $before !== $newOptionId) {
                DB::table('goal_assignments')->where('id', $ga->id)->update(['voter_moved_after' => true, 'updated_at' => now()]);
            }
        } catch (\Throwable $e) {
            report($e);
        }
    }
}
