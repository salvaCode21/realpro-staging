<?php

namespace App\Http\Controllers;

use App\Traits\RecordsVoteHistory;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Inertia\Inertia;

class WindowController extends Controller
{
    use RecordsVoteHistory;

    // 24 Nov 2026 -- $basket added so MH gets its own revision round (its "KR2") without
    // touching groups.status, which stays the DB basket's own stage tracker. Defaults to
    // 'DB' so the original route is completely unchanged.
    public function show($groupId, $basket = 'DB')
    {
        $basket = strtoupper($basket);
        $user = Auth::user();
        $member = DB::table('group_members')->where('group_id', $groupId)->where('user_id', $user->id)->first();
        // Admin oversight bypass -- see GroupController::show()'s same 19 Oct 2026 fix.
        if (!$member && !$user->is_admin) abort(403);
        $memberId = $member->id ?? null;

        $group = DB::table('groups')->where('id', $groupId)->first();

        // 25 Nov 2026 -- during the 3-day wait before KR2 actually triggers, this screen has
        // nothing yet to revise -- show the waiting/request-early state instead of the
        // revision form (which would otherwise default to round=2 content, confusingly, mid-wait).
        if ($basket === 'DB' && $group && $group->status === 'kr2_pending') {
            return Inertia::render('SelfCorrectionWindow', [
                'groupId' => $groupId, 'basket' => $basket, 'round' => null, 'memberId' => $memberId,
                'questions' => [], 'windowDeadline' => null,
                'kr2Pending' => true,
                'kr2WaitDeadline' => $group->stage_entered_at
                    ? \Carbon\Carbon::parse($group->stage_entered_at)->addDays((int) config('consensus.kr2_wait_days', 3))->toIso8601String()
                    : null,
            ]);
        }

        // 25 Nov 2026 -- this screen now also serves KR2's own real response round (round=3),
        // genuinely separate from the 48hr window's round=2 revision -- see
        // ConsensusTimelineService::triggerKr2(). Which round applies is driven by the group's
        // OWN current status, not the route: 'kr2' means this is KR2's response window.
        $round = ($basket === 'DB' && $group && $group->status === 'kr2') ? 3 : 2;

        // Get questions with spread — only show questions needing revision.
        // Group-scoped (14 Oct 2026) — see VoteController::show() for why.
        $questions = DB::table('db_questions')
            ->where('basket', $basket)
            ->where(function ($q) use ($groupId) {
                $q->whereNull('group_id')->orWhere('group_id', $groupId);
            })
            ->orderBy('sequence')
            ->get()
            ->map(function($q) use ($groupId, $memberId, $round) {

                $options = DB::table('options')
                    ->where('question_id', $q->id)
                    ->orderBy('sequence')
                    ->get();

                // 25 Nov 2026 -- was hardcoded to round=1 for both "my vote" and "majority",
                // which was correct for the ORIGINAL 48hr window (nothing later existed yet)
                // but stale once a member can revise a second time during KR2 -- now reads
                // each member's real LATEST current vote (whatever round it's actually at),
                // the same definition ConsensusEngineService::tally()/latestVotes() use.
                $myVote = DB::table('votes')
                    ->where('group_id', $groupId)
                    ->where('member_id', $memberId)
                    ->where('question_id', $q->id)
                    ->where('is_current', true)
                    ->orderByDesc('round')
                    ->first();

                $allCurrent = DB::table('votes')
                    ->where('group_id', $groupId)
                    ->where('question_id', $q->id)
                    ->where('is_current', true)
                    ->get()
                    ->sortByDesc('round')
                    ->unique('member_id');
                $tally = $allCurrent->groupBy('option_id')->map->count()->sortDesc();
                $majorityOptionId = $tally->keys()->first();

                $majorityOpt = $majorityOptionId ? DB::table('options')->where('id', $majorityOptionId)->first() : null;
                $myOpt = $myVote ? DB::table('options')->where('id', $myVote->option_id)->first() : null;

                return [
                    'id'            => $q->id,
                    'code'          => $q->code,
                    'label'         => $q->label,
                    'question_text' => $q->question_text,
                    'options'       => $options->map(fn($o) => [
                        'id'           => $o->id,
                        'code'         => $o->code,
                        'display_name' => $o->display_name,
                        'is_anchor'    => (bool)$o->is_anchor,
                        'deviance_score' => $o->deviance_score,
                    ]),
                    'my_vote_id'         => $myVote?->option_id,
                    'my_vote_code'       => $myOpt?->code,
                    'my_vote_name'       => $myOpt?->display_name,
                    'majority_option_id' => $majorityOptionId,
                    'majority_code'      => $majorityOpt?->code,
                    'majority_name'      => $majorityOpt?->display_name,
                    'has_spread'         => $myVote && $majorityOptionId && $myVote->option_id !== $majorityOptionId,
                ];
            });

        // Window/KR2 deadline, for display only -- the real server-side close is timed off
        // groups.stage_entered_at by Check48hrWindow/CheckKr2Window, not this value.
        // 25 Nov 2026 -- for round=3 (KR2) this was computed as now()+kr2_response_days,
        // i.e. from the moment the member happened to load the page, not from when KR2
        // actually triggered. Visiting partway through the real response window showed a
        // fresh full countdown instead of the real remaining time, and could auto-submit (via
        // the client-side timer in SelfCorrectionWindow.vue) well after the real deadline had
        // already passed. Anchored to the real stage_entered_at now.
        if ($round === 3 && $group && $group->stage_entered_at) {
            $windowDeadline = \Carbon\Carbon::parse($group->stage_entered_at)
                ->addDays((int) config('consensus.kr2_response_days', 3))->toIso8601String();
        } else {
            $windowDeadline = now()->addHours(48)->toIso8601String();
        }

        // Update group status -- only for a real member's own visit to the ORIGINAL 48hr
        // window, and only for the DB basket (MH has no status of its own to set -- see the
        // class-level note above). 25 Nov 2026 -- must NOT fire while the group is already in
        // its KR2 phase ($round===3), or a visit here would wrongly reset it back to
        // 'window_open', undoing the KR2 status CheckKr2Window's deadline clock depends on.
        if ($memberId && $basket === 'DB' && $round === 2) {
            DB::table('groups')->where('id', $groupId)->update([
                'status'     => 'window_open',
                'updated_at' => now(),
            ]);
        }

        return Inertia::render('SelfCorrectionWindow', [
            'groupId'        => $groupId,
            'basket'         => $basket,
            'round'          => $round,
            'memberId'       => $memberId,
            'questions'      => $questions,
            'windowDeadline' => $windowDeadline,
        ]);
    }

    public function submit(Request $request, $groupId, $basket = 'DB')
    {
        $basket = strtoupper($basket);
        $user = Auth::user();
        $member = DB::table('group_members')->where('group_id', $groupId)->where('user_id', $user->id)->first();
        if (!$member) abort(403);

        // 25 Nov 2026 -- round-aware, same basis as show() above: KR2's own response window
        // (group.status==='kr2') writes round=3, the original 48hr window writes round=2.
        $group = DB::table('groups')->where('id', $groupId)->first();
        $round = ($basket === 'DB' && $group && $group->status === 'kr2') ? 3 : 2;

        if ($request->revisions) {
            foreach ($request->revisions as $questionId => $optionId) {
                DB::table('votes')
                    ->where('group_id', $groupId)
                    ->where('member_id', $member->id)
                    ->where('question_id', $questionId)
                    ->where('round', $round)
                    ->update(['is_current' => false]);

                $option = DB::table('options')->where('id', $optionId)->first();

                DB::table('votes')->insert([
                    'id'            => Str::uuid()->toString(),
                    'group_id'      => $groupId,
                    'member_id'     => $member->id,
                    'question_id'   => $questionId,
                    'round'         => $round,
                    'option_id'     => $optionId,
                    'is_current'    => true,
                    'deviance_score'=> $option?->deviance_score,
                    'created_at'    => now(),
                    'updated_at'    => now(),
                ]);

                // 25 Dec 2026 -- credit the KR message this member received, if they moved.
                \App\Services\KrMoveTracker::record($groupId, $member->id, $questionId, $optionId);

                // Fixed 14 Oct 2026 -- the 48hr revision never wrote to
                // vote_history at all, so a self-correction change left no
                // audit trail. Logged the same way VoteController::store()
                // already logs every other round.
                $this->recordVoteHistory(
                    $groupId,
                    $member->id,
                    $this->questionCodeFor($questionId),
                    $round,
                    $option?->code,
                    'vote',
                    $option?->code,
                    $option?->deviance_score
                );
            }
        }

        // Add XP
        DB::table('users')->where('id', $user->id)->update([
            'consensus_score' => DB::raw('consensus_score + 100'),
            'updated_at'      => now(),
        ]);

        // Update group status -- DB basket only, and only for the ORIGINAL window close
        // ($round===2). A revision during KR2's own response window ($round===3) must NOT
        // touch status -- CheckKr2Window's own deadline job is the only thing that closes
        // that phase (see RecalculateConsensus's 25 Nov 2026 comment on why).
        if ($basket === 'DB' && $round === 2) {
            DB::table('groups')->where('id', $groupId)->update([
                'status'     => 'window_closed',
                'updated_at' => now(),
            ]);
        }

        // Nothing dispatched this before (confirmed 13 Oct 2026 -- zero
        // WindowClosed::dispatch call sites anywhere), so the self-correction
        // window never actually triggered a recalculation. Dispatching the
        // job directly, same pattern purchaseVoteSubmit() already uses for
        // GenerateAccordCard, rather than routing through the dead
        // WindowClosed event.
        \App\Jobs\RecalculateConsensus::dispatch($groupId, $round, $basket);

        return redirect()->route('groups.show', $groupId)
            ->with('status', $basket === 'DB' ? 'Self-correction submitted. GOAL Engine will analyse shortly.' : strtoupper($basket).' revision submitted.');
    }
}
