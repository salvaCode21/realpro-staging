<?php

namespace App\Http\Controllers;

use App\Traits\RecordsVoteHistory;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Inertia\Inertia;

class VoteController extends Controller
{
    use RecordsVoteHistory;

    // 24 Nov 2026 -- $basket added restoring the 3-basket design. Defaults to 'DB' so the
    // original route (/groups/{id}/vote) is completely unchanged. MH is reachable at
    // /groups/{id}/vote/mh; MI at /groups/{id}/vote/mi, gated behind the precipitation
    // trigger (see ConsensusEngineService::miIsUnlocked()).
    public function show($groupId, $basket = 'DB')
    {
        $basket = strtoupper($basket);
        $user = Auth::user();

        $member = DB::table('group_members')
            ->where('group_id', $groupId)
            ->where('user_id', $user->id)
            ->first();
        // Admin oversight bypass -- see GroupController::show()'s same 19 Oct 2026 fix.
        // Read-only: submit() below still requires a real member row, so admin can view
        // this screen but cannot cast a vote on a group they don't belong to.
        if (!$member && !$user->is_admin) abort(403);

        if ($basket === 'MI' && !(new \App\Services\ConsensusEngineService())->miIsUnlocked($groupId)) {
            abort(403, 'Lifecycle (MI) questions open once the Deal-Breaker and Must-Have baskets are mostly resolved.');
        }

        // Group-scoped (14 Oct 2026): includes any ad-hoc question admin has added for this
        // specific group, alongside the global catalog for this basket.
        $questions = DB::table('db_questions')
            ->where('is_active', true)
            ->where('basket', $basket)
            ->where(function ($q) use ($groupId) {
                $q->whereNull('group_id')->orWhere('group_id', $groupId);
            })
            ->orderBy('sequence')
            ->get()
            ->map(function($q) {
                $options = DB::table('options')
                    ->where('question_id', $q->id)
                    ->orderBy('sequence')
                    ->get()
                    ->map(fn($o) => [
                        'id'               => $o->id,
                        'code'             => $o->code,
                        'display_name'     => $o->display_name,
                        'description'      => $o->description,
                        'deviance_score'   => $o->deviance_score,
                        'is_anchor'        => (bool)$o->is_anchor,
                        'is_anchor_compatible' => (bool)$o->is_anchor_compatible,
                    ]);

                return [
                    'id'            => $q->id,
                    'code'          => $q->code,
                    'label'         => $q->label,
                    'question_text' => $q->question_text,
                    'anchor_option_code' => $q->anchor_option_code,
                    'options'       => $options,
                ];
            });

        // 24 Nov 2026 -- MH/MI's own Final Proposition (RecalculateConsensus::
        // fireFinalProposition()) has no dedicated screen; surfaced here as a banner on the
        // same vote page for whichever of this member's own questions in this basket got one.
        $finalPropositions = $member ? DB::table('goal_assignments')
            ->where('group_id', $groupId)->where('member_id', $member->id)->where('round', 5)
            ->whereIn('question_id', $questions->pluck('id'))
            ->get()->map(fn($ga) => ['question_code' => $questions->firstWhere('id', $ga->question_id)['code'] ?? $ga->question_id, 'text' => $ga->kr_text_final])->values()
            : [];

        // 26 Nov 2026 -- KR1 (round=1) and KR2 (round=3) GOAL messages were computed and
        // stored but never shown to the member anywhere: the intended channel
        // (goal_assignments.dispatch_channel, default 'whatsapp') was never actually wired
        // up (SendKrTexts.php's own "WhatsApp API dispatch goes here when connected" was
        // never built), and no in-app screen read these two rounds the way BATNA/MAQ's own
        // dedicated pages already do. Surfaced here on the same vote page, same banner
        // pattern as the round=5 Final Proposition above, labeled by stage so a member can
        // tell a KR1 message from a KR2 one. Marked dispatched_at here -- the in-app view is
        // now the real delivery event, since no external channel exists.
        $goalMessages = [];
        if ($member) {
            $goalRows = DB::table('goal_assignments')
                ->where('group_id', $groupId)->where('member_id', $member->id)
                ->whereIn('round', [1, 3])
                ->whereIn('question_id', $questions->pluck('id'))
                ->get();
            // 28 Nov 2026 -- owner's own report: "KR if sent do not show what case KR sent."
            // The full message text always did show, but which GOAL case (A-G) fired was
            // buried in that prose, never a separate labeled field -- fixed to surface
            // goal_code explicitly. question_code was also, separately, a real mislabel
            // (holding the question's UUID, not its real code like "DB1") -- harmless where
            // it was only ever used as a Vue :key, but corrected since it's a real bug.
            $questionsByIdForGoals = $questions->keyBy('id');
            foreach ($goalRows as $ga) {
                $goalMessages[] = [
                    'question_code' => $questionsByIdForGoals[$ga->question_id]['code'] ?? $ga->question_id,
                    'goal_code' => $ga->goal_code,
                    'goal_label' => $ga->goal_label,
                    'stage' => $ga->round === 1 ? 'KR1' : 'KR2',
                    'text' => $ga->kr_text_final,
                ];
            }
            DB::table('goal_assignments')
                ->whereIn('id', $goalRows->pluck('id'))
                ->where('dispatched', false)
                ->update(['dispatched' => true, 'dispatched_at' => now(), 'updated_at' => now()]);
        }

        return Inertia::render('Vote', [
            'groupId'  => $groupId,
            'basket'   => $basket,
            'memberId' => $member->id ?? null,
            'questions' => $questions,
            'finalPropositions' => $finalPropositions,
            'goalMessages' => $goalMessages,
        ]);
    }

    public function store(Request $request, $groupId, $basket = 'DB')
    {
        $basket = strtoupper($basket);
        $user = Auth::user();

        $member = DB::table('group_members')
            ->where('group_id', $groupId)
            ->where('user_id', $user->id)
            ->first();
        if (!$member) abort(403);

        $request->validate([
            'votes'                  => 'required|array',
            'votes.*.question_id'    => 'required|uuid',
            'votes.*.option_id'      => 'required|uuid',
            'votes.*.round'          => 'required|integer',
        ]);

        DB::transaction(function() use ($request, $groupId, $member, $basket) {
            foreach ($request->votes as $vote) {
                // Mark previous votes for this Q as not current
                DB::table('votes')
                    ->where('group_id', $groupId)
                    ->where('member_id', $member->id)
                    ->where('question_id', $vote['question_id'])
                    ->where('round', $vote['round'])
                    ->update(['is_current' => false]);

                // Get option deviance score
                $option = DB::table('options')->where('id', $vote['option_id'])->first();

                // Insert new vote
                DB::table('votes')->insert([
                    'id'               => Str::uuid()->toString(),
                    'group_id'         => $groupId,
                    'member_id'        => $member->id,
                    'question_id'      => $vote['question_id'],
                    'round'            => $vote['round'],
                    'option_id'        => $vote['option_id'],
                    'concern_chip_ids' => json_encode($vote['concern_chip_ids'] ?? []),
                    'concern_text'     => $vote['concern_text'] ?? null,
                    'is_current'       => true,
                    'deviance_score'   => $option?->deviance_score,
                    'created_at'       => now(),
                    'updated_at'       => now(),
                ]);

                // 25 Dec 2026 -- credit the KR message this member received, if they moved.
                \App\Services\KrMoveTracker::record($groupId, $member->id, $vote['question_id'], $vote['option_id']);

                $this->recordVoteHistory(
                    $groupId,
                    $member->id,
                    $this->questionCodeFor($vote['question_id']),
                    $vote['round'],
                    $option?->code,
                    'vote',
                    $option?->code,
                    $option?->deviance_score
                );
            }

            // Found 19 Oct 2026, live testing: this used to unconditionally reset
            // groups.status back to 'voting' on ANY vote submission -- including a
            // late-joining member's catch-up KR1 vote cast long after the group had
            // already moved on to goal_fired/kr2/batna/maq/etc. (a real, supported path --
            // StakeFillController's own design explicitly allows new members to join at
            // any point via the property_interests pipeline). That would have silently
            // rewound the group's real progress and could re-fire the GOAL engine a
            // second time. Only touch status/fire GOAL here when the group is still
            // genuinely in its initial KR1 phase.
            // 24 Nov 2026 -- MH/MI are a parallel governance track and never own
            // groups.status (that column is the DB basket's own stage tracker).
            if ($basket === 'DB') {
                $group = DB::table('groups')->where('id', $groupId)->first();
                if (in_array($group->status, ['active', 'voting'])) {
                    DB::table('groups')->where('id', $groupId)->update([
                        'status'     => 'voting',
                        'updated_at' => now(),
                    ]);
                }
            }

            // Add XP for voting
            DB::table('users')->where('id', auth()->id())->update([
                'consensus_score' => DB::raw('consensus_score + 150'),
                'updated_at'      => now(),
            ]);
        });

        if ($basket !== 'DB') {
            // MH/MI: fire the GOAL engine for this basket the moment every active member
            // has a round-1 vote on every one of this basket's own questions -- independent
            // of groups.status entirely.
            $questionIds = DB::table('db_questions')->where('basket', $basket)->where('is_active', true)
                ->where(function ($q) use ($groupId) { $q->whereNull('group_id')->orWhere('group_id', $groupId); })->pluck('id');
            $totalMembers = DB::table('group_members')->where('group_id', $groupId)->where('status', 'active')->count();
            $allIn = $questionIds->every(fn($qid) => DB::table('votes')->where('group_id', $groupId)->where('question_id', $qid)
                ->where('round', 1)->where('is_current', true)->distinct('member_id')->count('member_id') >= $totalMembers);
            if ($allIn && $totalMembers > 0) {
                \App\Jobs\FireGoalEngine::dispatch($groupId, 1, $basket);
            }
            return redirect()->route('groups.show', $groupId)->with('status', strtoupper($basket).' votes submitted!');
        }

        // Check if all members have voted — fire GOAL engine automatically.
        // Same guard as above: only for a group still in its initial KR1 phase.
        // 24 Nov 2026 -- scoped to DB-basket questions specifically (every one of them, not
        // just "has at least one round-1 vote somewhere") now that MH/MI votes land in the
        // same `votes` table and would otherwise falsely satisfy this check.
        $group = DB::table('groups')->where('id', $groupId)->first();
        if (in_array($group->status, ['active', 'voting'])) {
            $dbQuestionIds = DB::table('db_questions')->where('basket', 'DB')->where('is_active', true)
                ->where(function ($q) use ($groupId) { $q->whereNull('group_id')->orWhere('group_id', $groupId); })->pluck('id');
            $totalMembers = DB::table('group_members')->where('group_id', $groupId)->where('status','active')->count();
            $votedMembers = $dbQuestionIds->isNotEmpty() ? min($dbQuestionIds->map(fn($qid) =>
                DB::table('votes')->where('group_id', $groupId)->where('question_id', $qid)
                    ->where('round', 1)->where('is_current', true)->distinct('member_id')->count('member_id')
            )->all()) : 0;
            if ($votedMembers >= $totalMembers && $totalMembers > 0) {
                // All members voted — trigger Pol.is reveal + GOAL engine
                DB::table('groups')->where('id', $groupId)->update(['status'=>'polis_shown','updated_at'=>now()]);
                \App\Events\AllMembersVoted::dispatch($groupId, 1);
            }
        }

        return redirect()->route('groups.show', $groupId)
            ->with('status', 'KR1 votes submitted successfully!');
    }
}
