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

    public function show($groupId)
    {
        $user = Auth::user();
        $member = DB::table('group_members')->where('group_id', $groupId)->where('user_id', $user->id)->first();
        // Admin oversight bypass -- see GroupController::show()'s same 19 Oct 2026 fix.
        if (!$member && !$user->is_admin) abort(403);
        $memberId = $member->id ?? null;

        $group = DB::table('groups')->where('id', $groupId)->first();

        // Get questions with spread — only show questions needing revision.
        // Group-scoped (14 Oct 2026) — see VoteController::show() for why.
        $questions = DB::table('db_questions')
            ->whereNotIn('code', ['VAL', 'PUR'])
            ->where(function ($q) use ($groupId) {
                $q->whereNull('group_id')->orWhere('group_id', $groupId);
            })
            ->orderBy('sequence')
            ->get()
            ->map(function($q) use ($groupId, $memberId) {

                $options = DB::table('options')
                    ->where('question_id', $q->id)
                    ->orderBy('sequence')
                    ->get();

                // Member's current vote
                $myVote = DB::table('votes')
                    ->where('group_id', $groupId)
                    ->where('member_id', $memberId)
                    ->where('question_id', $q->id)
                    ->where('round', 1)
                    ->where('is_current', true)
                    ->first();

                // Group majority option
                $majorityOption = DB::table('votes')
                    ->where('group_id', $groupId)
                    ->where('question_id', $q->id)
                    ->where('round', 1)
                    ->where('is_current', true)
                    ->select('option_id', DB::raw('count(*) as cnt'))
                    ->groupBy('option_id')
                    ->orderByDesc('cnt')
                    ->first();

                $majorityOpt = $majorityOption ? DB::table('options')->where('id', $majorityOption->option_id)->first() : null;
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
                    'majority_option_id' => $majorityOption?->option_id,
                    'majority_code'      => $majorityOpt?->code,
                    'majority_name'      => $majorityOpt?->display_name,
                    'has_spread'         => $myVote && $majorityOption && $myVote->option_id !== $majorityOption->option_id,
                ];
            });

        // Window deadline — 48 hours from now if not set
        $windowDeadline = now()->addHours(48)->toIso8601String();

        // Update group status -- only for a real member's own visit. An admin's
        // read-only oversight view must never force every group it looks at into
        // window_open (found 19 Oct 2026 while adding the admin bypass above).
        if ($memberId) {
            DB::table('groups')->where('id', $groupId)->update([
                'status'     => 'window_open',
                'updated_at' => now(),
            ]);
        }

        return Inertia::render('SelfCorrectionWindow', [
            'groupId'        => $groupId,
            'memberId'       => $memberId,
            'questions'      => $questions,
            'windowDeadline' => $windowDeadline,
        ]);
    }

    public function submit(Request $request, $groupId)
    {
        $user = Auth::user();
        $member = DB::table('group_members')->where('group_id', $groupId)->where('user_id', $user->id)->first();
        if (!$member) abort(403);

        // Save revised votes as round 2
        if ($request->revisions) {
            foreach ($request->revisions as $questionId => $optionId) {
                // Mark previous round 2 votes as not current
                DB::table('votes')
                    ->where('group_id', $groupId)
                    ->where('member_id', $member->id)
                    ->where('question_id', $questionId)
                    ->where('round', 2)
                    ->update(['is_current' => false]);

                $option = DB::table('options')->where('id', $optionId)->first();

                DB::table('votes')->insert([
                    'id'            => Str::uuid()->toString(),
                    'group_id'      => $groupId,
                    'member_id'     => $member->id,
                    'question_id'   => $questionId,
                    'round'         => 2,
                    'option_id'     => $optionId,
                    'is_current'    => true,
                    'deviance_score'=> $option?->deviance_score,
                    'created_at'    => now(),
                    'updated_at'    => now(),
                ]);

                // Fixed 14 Oct 2026 -- the 48hr revision never wrote to
                // vote_history at all, so a self-correction change left no
                // audit trail. Logged the same way VoteController::store()
                // already logs every other round.
                $this->recordVoteHistory(
                    $groupId,
                    $member->id,
                    $this->questionCodeFor($questionId),
                    2,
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

        // Update group status
        DB::table('groups')->where('id', $groupId)->update([
            'status'     => 'window_closed',
            'updated_at' => now(),
        ]);

        // Nothing dispatched this before (confirmed 13 Oct 2026 -- zero
        // WindowClosed::dispatch call sites anywhere), so the self-correction
        // window never actually triggered a recalculation. Dispatching the
        // job directly, same pattern purchaseVoteSubmit() already uses for
        // GenerateAccordCard, rather than routing through the dead
        // WindowClosed event.
        \App\Jobs\RecalculateConsensus::dispatch($groupId, 2);

        return redirect()->route('groups.show', $groupId)
            ->with('status', 'Self-correction submitted. GOAL Engine will analyse shortly.');
    }
}
