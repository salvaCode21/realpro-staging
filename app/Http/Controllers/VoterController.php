<?php

namespace App\Http\Controllers;

use App\Traits\RecordsVoteHistory;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Inertia\Inertia;

class VoterController extends Controller
{
    use RecordsVoteHistory;

    // ──────────────────────────────────────────────────────────────────────────
    // Helpers
    // ──────────────────────────────────────────────────────────────────────────

    private function memberOrAbort(string $groupId)
    {
        $user = Auth::user();
        $member = DB::table('group_members')
            ->where('group_id', $groupId)
            ->where('user_id', $user->id)
            ->first();
        if (!$member) abort(403);
        return $member;
    }

    // Found 19 Oct 2026, live production testing: admin is never a group_members row
    // (same as the seller) -- every screen below hard-403'd for the admin account, on
    // every group. Used only by the read-only GET screens (batna/maq/reserveList/
    // valuationQ/purchaseVote/accordCard); every submit/action method keeps using
    // memberOrAbort() above unchanged -- admin has no real member row to cast a vote
    // as, so submitting still correctly 403s for them.
    private function memberOrAdminView(string $groupId)
    {
        $user = Auth::user();
        $member = DB::table('group_members')
            ->where('group_id', $groupId)
            ->where('user_id', $user->id)
            ->first();
        if ($member) return $member;
        if ($user->is_admin) {
            return (object) [
                'id' => null,
                'anonymous_label' => 'Admin',
                'stake_pct' => 0,
                'status' => 'active',
                'waiting_list_questions' => '[]',
                'maq_accepted' => '[]',
            ];
        }
        abort(403);
    }

    private function groupOrAbort(string $groupId)
    {
        $group = DB::table('groups')->where('id', $groupId)->first();
        if (!$group) abort(404);
        return $group;
    }

    private function activeQuestions(string $groupId)
    {
        // Group-scoped (14 Oct 2026) — see VoteController::show() for why.
        return DB::table('db_questions')
            ->where('basket', 'DB')
            ->where(function ($q) use ($groupId) {
                $q->whereNull('group_id')->orWhere('group_id', $groupId);
            })
            ->where('is_active', true)
            ->orderBy('sequence')
            ->get();
    }

    private function optionsFor(string $questionId)
    {
        return DB::table('options')
            ->where('question_id', $questionId)
            ->orderBy('sequence')
            ->get()
            ->map(fn($o) => [
                'id'          => $o->id,
                'code'        => $o->code,
                'display_name'=> $o->display_name,
                'description' => $o->description,
                'deviance_score' => $o->deviance_score,
                'is_anchor'   => (bool)$o->is_anchor,
            ]);
    }

    // ──────────────────────────────────────────────────────────────────────────
    // V10 — BATNA Screen
    // ──────────────────────────────────────────────────────────────────────────

    public function batna(string $groupId)
    {
        $member = $this->memberOrAdminView($groupId);
        $group  = $this->groupOrAbort($groupId);

        $questions = $this->activeQuestions($groupId);

        // For each question, get member's real latest position and BATNA personalised text.
        // 25 Nov 2026 -- was hardcoded to votes.round=2 (the window revision), named $kr2Vote
        // but never actually reading KR2 at all -- a leftover from before KR2 was a genuinely
        // separate round. A member who revised during KR2's own round=3 response window had
        // that revision silently ignored here. Now reads the real latest current vote,
        // whatever round it's actually at (same definition ConsensusEngineService::tally()/
        // latestVotes() use everywhere else).
        $items = [];
        foreach ($questions as $q) {
            $kr2Vote = DB::table('votes')
                ->where('group_id', $groupId)
                ->where('member_id', $member->id)
                ->where('question_id', $q->id)
                ->where('is_current', true)
                ->orderByDesc('round')
                ->first();

            $anchorOption = DB::table('options')
                ->where('question_id', $q->id)
                ->where('is_anchor', true)
                ->first();

            $kr2Option = $kr2Vote
                ? DB::table('options')->where('id', $kr2Vote->option_id)->first()
                : null;

            // Only show BATNA for questions where member is NOT at anchor
            if ($kr2Option && !$kr2Option->is_anchor) {
                // 25 Nov 2026 -- round=2 here, not 3: see FireBatna.php's own 25 Nov 2026
                // comment for why (round=3 collided with KR2's own goal_assignments firing).
                $batnaAssignment = DB::table('goal_assignments')
                    ->where('group_id', $groupId)
                    ->where('member_id', $member->id)
                    ->where('question_id', $q->id)
                    ->where('round', 2)
                    ->first();

                $existingResponse = DB::table('batna_responses')
                    ->where('group_id', $groupId)
                    ->where('member_id', $member->id)
                    ->where('question_id', $q->id)
                    ->first();

                $items[] = [
                    'question_id'   => $q->id,
                    'question_code' => $q->code,
                    'question_label'=> $q->label,
                    'question_text' => $q->question_text,
                    'current_option'=> $kr2Option ? [
                        'id'   => $kr2Option->id,
                        'code' => $kr2Option->code,
                        'name' => $kr2Option->display_name,
                    ] : null,
                    'anchor_option' => $anchorOption ? [
                        'id'   => $anchorOption->id,
                        'code' => $anchorOption->code,
                        'name' => $anchorOption->display_name,
                    ] : null,
                    'batna_text'    => $batnaAssignment?->kr_text_final ?? '',
                    'options'       => $this->optionsFor($q->id),
                    'responded'     => $existingResponse ? $existingResponse->response : null,
                    'chosen_option_id' => $existingResponse?->option_id,
                ];
            }
        }

        $alreadySubmitted = count(array_filter($items, fn($i) => $i['responded'] !== null)) === count($items);

        // 25 Nov 2026 -- during the 3-day wait before BATNA actually triggers, surfaced as a
        // flag rather than a separate screen -- Batna.vue shows a waiting/request-early block
        // instead of (necessarily empty, since nothing's fired yet) items.
        $batnaPending = $group->status === 'batna_pending';
        $batnaWaitDeadline = ($batnaPending && $group->stage_entered_at)
            ? \Carbon\Carbon::parse($group->stage_entered_at)->addDays((int) config('consensus.batna_wait_days', 3))->toIso8601String()
            : null;

        return Inertia::render('Groups/Batna', [
            'groupId'          => $groupId,
            'groupName'        => $group->name,
            'memberId'         => $member->id,
            'anonymousLabel'   => $member->anonymous_label,
            'items'            => $items,
            'alreadySubmitted' => $alreadySubmitted,
            'batnaPending'     => $batnaPending,
            'batnaWaitDeadline'=> $batnaWaitDeadline,
        ]);
    }

    public function batnaSubmit(Request $request, string $groupId)
    {
        $member = $this->memberOrAbort($groupId);

        $request->validate([
            'responses'              => 'required|array',
            'responses.*.question_id'=> 'required|uuid',
            'responses.*.response'   => 'required|in:yes,no',
            'responses.*.option_id'  => 'nullable|uuid',
        ]);

        DB::transaction(function () use ($request, $groupId, $member) {
            foreach ($request->responses as $r) {
                DB::table('batna_responses')->updateOrInsert(
                    [
                        'group_id'   => $groupId,
                        'member_id'  => $member->id,
                        'question_id'=> $r['question_id'],
                    ],
                    [
                        'id'        => Str::uuid()->toString(),
                        'response'  => $r['response'],
                        'option_id' => $r['option_id'] ?? null,
                        'created_at'=> now(),
                        'updated_at'=> now(),
                    ]
                );

                $this->recordVoteHistory(
                    $groupId,
                    $member->id,
                    $this->questionCodeFor($r['question_id']),
                    null, // batna_responses carries no round column of its own
                    $this->optionCodeFor($r['option_id'] ?? null),
                    'batna',
                    $r['response']
                );

                // If NO — put member on reserve list for this question
                if ($r['response'] === 'no') {
                    $existing = json_decode($member->waiting_list_questions ?? '[]', true);
                    $qId = $r['question_id'];
                    if (!in_array($qId, $existing)) {
                        $existing[] = $qId;
                        DB::table('group_members')
                            ->where('id', $member->id)
                            ->update([
                                'waiting_list_questions' => json_encode($existing),
                                'updated_at' => now(),
                            ]);
                    }
                }
            }
        });

        return redirect()->route('groups.show', $groupId)
            ->with('status', 'BATNA response recorded.');
    }

    // ──────────────────────────────────────────────────────────────────────────
    // V11 — MAQ Screen
    // ──────────────────────────────────────────────────────────────────────────

    // Rebuilt 24 Nov 2026 -- the consent-block display for the retired cumulative-exclusion
    // mechanism is gone; MAQ is now a simple per-individual "accept majority governance or
    // Reserve List" prompt (see evaluateMaq() for the resolution logic).
    public function maq(string $groupId)
    {
        $member = $this->memberOrAdminView($groupId);
        $group  = $this->groupOrAbort($groupId);

        $questions = $this->activeQuestions($groupId);

        $items = [];
        foreach ($questions as $q) {
            // MAQ only fires for members who are NOT at anchor after BATNA
            $assignment = DB::table('goal_assignments')
                ->where('group_id', $groupId)
                ->where('member_id', $member->id)
                ->where('question_id', $q->id)
                ->where('round', 4)
                ->first();

            if (!$assignment) continue;

            // Majority position for this question
            $consensus = DB::table('group_consensus')
                ->where('group_id', $groupId)
                ->where('question_id', $q->id)
                ->first();

            $majorityOption = $consensus?->majority_option_id
                ? DB::table('options')->where('id', $consensus->majority_option_id)->first()
                : null;

            $existing = DB::table('maq_responses')
                ->where('group_id', $groupId)
                ->where('member_id', $member->id)
                ->where('question_id', $q->id)
                ->first();

            $items[] = [
                'question_id'    => $q->id,
                'question_code'  => $q->code,
                'question_label' => $q->label,
                'maq_text'       => $assignment->kr_text_final ?? '',
                'majority_option'=> $majorityOption ? [
                    'id'   => $majorityOption->id,
                    'code' => $majorityOption->code,
                    'name' => $majorityOption->display_name,
                ] : null,
                'majority_pct'   => $consensus?->majority_pct,
                'responded'      => $existing?->response,
                'comment'        => $existing?->comment,
                'has_vote'       => true,
            ];
        }

        return Inertia::render('Groups/Maq', [
            'groupId'        => $groupId,
            'groupName'      => $group->name,
            'memberId'       => $member->id,
            'anonymousLabel' => $member->anonymous_label,
            'items'          => $items,
        ]);
    }

    // Owner's corrected 18 Oct 2026 spec (CLAUDE.md Still Open #23): a remaining (non-sidelined)
    // active member individually agrees or declines to run this question on the diluted 75% bar
    // instead of the 90% they originally signed up for. Never stake-weighted -- "it is not share
    // % basis but every one individually."
    // 25 Nov 2026 -- PARKED. This route (POST /groups/{id}/maq/{questionId}/consent) was still
    // fully live despite the comment on evaluateMaq() above (and on findMaqExclusionCandidate()
    // below) already claiming this whole mechanism was "retired" on 24 Nov 2026 -- the comment
    // said so, the code never actually enforced it. Confirmed orphaned, not guessed: maq()'s
    // own item-building (the GET display, above) stopped populating a `consent` key the same
    // day, so Groups/Maq.vue's "BACK-CONSENT NEEDED" block (`v-if="item.consent"`) has rendered
    // as permanently inert ever since -- but this POST handler, callable directly regardless of
    // what the UI shows, still ran the full legacy exclusion-trial computation and wrote real
    // rows to maq_exclusion_consents that nothing in the current design reads back. Found while
    // confirming the 25 Nov deadline-chain build has no old mechanism still live and
    // uncoordinated with it. Code kept in place below (never deleted, same convention as
    // evaluateMaqLegacyExclusionTrial()), just no longer reachable.
    public function maqConsentSubmit(Request $request, string $groupId, string $questionId)
    {
        return back()->withErrors(['maq' => 'This MAQ exclusion-consent mechanism was retired on 24 Nov 2026. MAQ is now a simple accept/decline majority-governance question -- see Groups/Maq.vue.']);

        $member = $this->memberOrAbort($groupId);

        $request->validate(['agreed' => 'required|boolean']);

        $candidate = $this->findMaqExclusionCandidate($groupId, $questionId);
        if (!$candidate) {
            return back()->withErrors(['maq' => 'There is no pending MAQ exclusion candidate for this question right now.']);
        }
        if (!in_array($member->id, $candidate['remaining_ids'], true)) {
            abort(403, 'Only a member not proposed for exclusion in this candidate can give or decline consent.');
        }

        DB::table('maq_exclusion_consents')->updateOrInsert(
            [
                'question_id'         => $questionId,
                'candidate_signature' => $candidate['signature'],
                'member_id'           => $member->id,
            ],
            [
                'id'           => DB::table('maq_exclusion_consents')
                    ->where('question_id', $questionId)
                    ->where('candidate_signature', $candidate['signature'])
                    ->where('member_id', $member->id)
                    ->value('id') ?? Str::uuid()->toString(),
                'group_id'     => $groupId,
                'agreed'       => $request->boolean('agreed'),
                'responded_at' => now(),
                'updated_at'   => now(),
            ]
        );

        $this->recordVoteHistory(
            $groupId,
            $member->id,
            $this->questionCodeFor($questionId),
            null,
            null,
            'maq_consent', // vote_history.response_type is varchar(20) -- 'maq_exclusion_consent' (21 chars)
            // overflowed it; a real bug caught by live HTTP testing, not static review. Keep this short.
            $request->boolean('agreed') ? 'agreed' : 'declined'
        );

        $this->evaluateMaq($groupId, $questionId);

        return redirect()->route('maq.show', $groupId)
            ->with('status', 'Your response was recorded.');
    }

    public function maqSubmit(Request $request, string $groupId)
    {
        $member = $this->memberOrAbort($groupId);

        $request->validate([
            'responses'              => 'required|array',
            'responses.*.question_id'=> 'required|uuid',
            'responses.*.response'   => 'required|in:yes,no',
            // 28 Nov 2026 -- owner's own instruction: an optional write-in box per MAQ vote,
            // surfaced on the admin dashboard, never required from the member.
            'responses.*.comment'    => 'nullable|string|max:2000',
        ]);

        foreach ($request->responses as $r) {
            DB::transaction(function () use ($r, $groupId, $member) {
                DB::table('maq_responses')->updateOrInsert(
                    [
                        'group_id'   => $groupId,
                        'member_id'  => $member->id,
                        'question_id'=> $r['question_id'],
                    ],
                    [
                        'id'        => Str::uuid()->toString(),
                        'response'  => $r['response'],
                        'comment'   => $r['comment'] ?? null,
                        'created_at'=> now(),
                        'updated_at'=> now(),
                    ]
                );

                $this->recordVoteHistory(
                    $groupId,
                    $member->id,
                    $this->questionCodeFor($r['question_id']),
                    null,
                    null,
                    'maq',
                    $r['response']
                );

                if ($r['response'] === 'yes') {
                    // Legacy compat JSON -- the real yes/no of record is maq_responses.
                    $accepted = json_decode($member->maq_accepted ?? '[]', true);
                    $accepted[] = $r['question_id'];
                    DB::table('group_members')
                        ->where('id', $member->id)
                        ->update([
                            'maq_accepted'=> json_encode(array_unique($accepted)),
                            'updated_at'  => now(),
                        ]);
                }

                // Rebuilt 14 Oct 2026 -- a single "no" used to flip the
                // member straight to reserve_list. Resolution is now
                // stake-weighted across the whole non-aligned bloc on this
                // question, re-evaluated every time a response comes in
                // (responses arrive "in real time", there is no batch
                // window timer for this).
                $this->evaluateMaq($groupId, $r['question_id']);
            });
        }

        return redirect()->route('groups.show', $groupId)
            ->with('status', 'MAQ response recorded.');
    }

    // Rebuilt 24 Nov 2026 -- restores the ORIGINAL MAQ design from the owner's uploaded
    // pre-Claude-Code files (BATNA_Complete_Package "BATNA Engine — Rules" Rule 3,
    // Consensus_Engine_Closeout_Complete's "MAQ Responses + Closeout" sheet), replacing the
    // 18 Oct cumulative-stake-exclusion-plus-remaining-member-consent mechanism entirely (per
    // the owner's explicit decision this round). MAQ is NOT a stake-exclusion trial. It is a
    // simple, per-individual question: "will you accept being bound by the majority's
    // decision, without changing your own vote?" YES keeps the member fully active, bound by
    // the majority position (their own vote stays on record, unchanged -- see the Closeout
    // file's own worked example: "Shareholder logic: vote against, remain bound"). NO moves
    // them to the Reserve List for that question only. The question resolves the moment the
    // combined (aligned + MAQ-YES) stake clears the group's pinned MAQ threshold; it does not
    // require every single non-aligned member to respond first -- exactly as the original
    // "Phase 1/2" framing intended (fires to the non-aligned bloc, resolves as responses land).
    // findMaqExclusionCandidate()/otherQuestionsDevianceScore() below are retired, left in
    // place as dead code per this project's own standing convention, not deleted.
    private function evaluateMaq(string $groupId, string $questionId): void
    {
        $group = DB::table('groups')->where('id', $groupId)->first();
        $threshold = (float) ($group->pinned_maq_threshold_pct ?? config('consensus.maq_threshold_pct', 75));

        $activeMembers = DB::table('group_members')->where('group_id', $groupId)->where('status', 'active')->get();
        $totalStake = $activeMembers->sum('stake_pct') ?: 1;

        $nonAlignedIds = DB::table('goal_assignments')
            ->where('group_id', $groupId)->where('question_id', $questionId)->where('round', 4)
            ->pluck('member_id');
        if ($nonAlignedIds->isEmpty()) return;

        $nonAligned = $activeMembers->whereIn('id', $nonAlignedIds);
        $aligned = $activeMembers->reject(fn($m) => $nonAlignedIds->contains($m->id));
        $alignedStake = $aligned->sum('stake_pct');

        $responses = DB::table('maq_responses')
            ->where('group_id', $groupId)->where('question_id', $questionId)
            ->whereIn('member_id', $nonAlignedIds)->get()->keyBy('member_id');

        $yesStake = $nonAligned->filter(fn($m) => ($responses[$m->id]->response ?? null) === 'yes')->sum('stake_pct');
        $noIds = $nonAligned->filter(fn($m) => ($responses[$m->id]->response ?? null) === 'no')->pluck('id');

        $achievedPct = (($alignedStake + $yesStake) / $totalStake) * 100;
        $engine = new \App\Services\ConsensusEngineService();
        // 25 Nov 2026 -- min-bloc floor added here too, matching CheckMaqWindow's own
        // deadline-forced closure. Without it, this live path could reserve the explicit-NO
        // bloc with no check at all on how much stake that leaves active -- in practice
        // unreachable under a sane config (achievedPct clearing $threshold already implies
        // remaining stake is at least $threshold%, which should itself sit above the floor),
        // but kept explicit rather than left as an unenforced assumption the deadline path
        // enforces and this one doesn't.
        $noStake = $nonAligned->whereIn('id', $noIds)->sum('stake_pct');
        $remainingPct = round((($totalStake - $noStake) / $totalStake) * 100, 2);
        $minBlocPct = (float) ($group->pinned_min_consensus_bloc_pct ?? config('consensus.min_consensus_bloc_pct', 50));

        if ($achievedPct >= $threshold && $remainingPct >= $minBlocPct) {
            // Majority governance accepted by enough of the non-aligned bloc. Anyone who
            // explicitly said NO goes to Reserve List for this question; everyone who said
            // YES (or hasn't responded yet) stays active, bound by the majority's position.
            // 25 Nov 2026 -- delegates to ConsensusEngineService now (same two methods, moved
            // there so CheckMaqWindow's own deadline-driven forced closure can reuse them).
            $engine->reserveForQuestion($groupId, $questionId, $noIds);
            $engine->resolveConsensusViaMaq($groupId, $questionId, round($achievedPct, 2));
            (new \App\Services\ConsensusTimelineService())->fireConceptTriggers($groupId);
            return;
        }
        // Not enough acceptance yet -- stays open, waiting on more responses. Nobody is moved
        // and nothing is forced; matches the original design's "Reserve List = temporary hold,
        // never a permanent exit" framing. The 25 Nov 2026 deadline chain is what eventually
        // forces a close here (CheckMaqWindow), not this live, per-response path.
        (new \App\Services\ConsensusTimelineService())->fireConceptTriggers($groupId);
    }

    /** @deprecated 24 Nov 2026 -- retired MAQ mechanism, kept for reference only. */
    private function evaluateMaqLegacyExclusionTrial(string $groupId, string $questionId): void
    {
        $group = DB::table('groups')->where('id', $groupId)->first();
        $threshold = (float) ($group->pinned_maq_threshold_pct ?? config('consensus.maq_threshold_pct', 75));

        $activeMembers = DB::table('group_members')->where('group_id', $groupId)->where('status', 'active')->get();
        $totalStake = $activeMembers->sum('stake_pct') ?: 1;

        $nonAlignedIds = DB::table('goal_assignments')
            ->where('group_id', $groupId)->where('question_id', $questionId)->where('round', 4)
            ->pluck('member_id');

        if ($nonAlignedIds->isEmpty()) return; // MAQ was never fired for this question

        $nonAligned = $activeMembers->whereIn('id', $nonAlignedIds);
        $aligned    = $activeMembers->reject(fn($m) => $nonAlignedIds->contains($m->id));
        $alignedStake = $aligned->sum('stake_pct');

        $responses = DB::table('maq_responses')
            ->where('group_id', $groupId)->where('question_id', $questionId)
            ->whereIn('member_id', $nonAlignedIds)->get()->keyBy('member_id');

        $pending = $nonAligned->filter(fn($m) => !isset($responses[$m->id]));
        if ($pending->isNotEmpty()) return; // still waiting on someone — nothing to resolve yet

        $yesStake = $nonAligned->filter(fn($m) => $responses[$m->id]->response === 'yes')->sum('stake_pct');
        $alignedPlusYes = $alignedStake + $yesStake;
        $fullPoolPct = ($alignedPlusYes / $totalStake) * 100;

        if ($fullPoolPct >= $threshold) {
            // Majority reached without the holdouts, on the group's own original (undiluted)
            // bar — their "no" is moot now, and no consent step applies since nobody's stake is
            // actually being excluded from the math here.
            $noMembers = $nonAligned->filter(fn($m) => $responses[$m->id]->response === 'no');
            $this->reserveForQuestion($groupId, $questionId, $noMembers->pluck('id'));
            $this->resolveConsensusViaMaq($groupId, $questionId, $fullPoolPct);
            return;
        }

        $candidate = $this->findMaqExclusionCandidate($groupId, $questionId);
        if (!$candidate) return; // no viable sidelining exists right now — not yet ripe for MAQ

        $consents = DB::table('maq_exclusion_consents')
            ->where('question_id', $questionId)
            ->where('candidate_signature', $candidate['signature'])
            ->whereIn('member_id', $candidate['remaining_ids'])
            ->get()
            ->keyBy('member_id');

        foreach ($candidate['remaining_ids'] as $remainingId) {
            $c = $consents[$remainingId] ?? null;
            if (!$c) return; // still waiting on this remaining member's consent
            if (!$c->agreed) return; // declined — this exact candidate stays unresolved (never forced)
        }

        // Every remaining active member individually agreed to run this question on the
        // diluted bar — only now does the trial's sidelining actually happen.
        $this->reserveForQuestion($groupId, $questionId, collect($candidate['sidelined_ids']));
        $this->resolveConsensusViaMaq($groupId, $questionId, $candidate['trial_pct']);
    }

    // Builds the hypothetical exclusion trial, cumulative and minimal: adds dissenters
    // (non-aligned members who answered MAQ "no") to the sidelined set one at a time, in
    // priority order, stopping the moment the diluted threshold is reached. Never grows the
    // set past the point where remaining active stake would drop below the group's pinned
    // floor — if the floor is hit before the threshold is, there is no viable candidate at all.
    // Priority order (owner's spec): lowest stake first; ties broken by worst consensus on the
    // group's OTHER applicable questions (reuses the existing votes.deviance_score, higher =
    // worse); still tied — most-recently-joined member tried first. Pure computation, no writes
    // — safe to call repeatedly from evaluateMaq(), the maq() display, and the consent endpoint.
    private function findMaqExclusionCandidate(string $groupId, string $questionId): ?array
    {
        $group = DB::table('groups')->where('id', $groupId)->first();
        $threshold = (float) ($group->pinned_maq_threshold_pct ?? config('consensus.maq_threshold_pct', 75));
        $minBloc   = (float) ($group->pinned_min_consensus_bloc_pct ?? config('consensus.min_consensus_bloc_pct', 50));

        $activeMembers = DB::table('group_members')->where('group_id', $groupId)->where('status', 'active')->get();
        $totalStake = $activeMembers->sum('stake_pct') ?: 1;

        $nonAlignedIds = DB::table('goal_assignments')
            ->where('group_id', $groupId)->where('question_id', $questionId)->where('round', 4)
            ->pluck('member_id');
        if ($nonAlignedIds->isEmpty()) return null;

        $nonAligned = $activeMembers->whereIn('id', $nonAlignedIds);
        $aligned    = $activeMembers->reject(fn($m) => $nonAlignedIds->contains($m->id));
        $alignedStake = $aligned->sum('stake_pct');

        $responses = DB::table('maq_responses')
            ->where('group_id', $groupId)->where('question_id', $questionId)
            ->whereIn('member_id', $nonAlignedIds)->get()->keyBy('member_id');
        if ($nonAligned->contains(fn($m) => !isset($responses[$m->id]))) return null; // still waiting on a MAQ response

        $yesStake  = $nonAligned->filter(fn($m) => $responses[$m->id]->response === 'yes')->sum('stake_pct');
        $noMembers = $nonAligned->filter(fn($m) => $responses[$m->id]->response === 'no');
        if ($noMembers->isEmpty()) return null; // nobody left who could be sidelined

        $alignedPlusYes = $alignedStake + $yesStake;

        $ordered = $noMembers->sort(function ($a, $b) use ($groupId, $questionId) {
            if ($a->stake_pct !== $b->stake_pct) return $a->stake_pct <=> $b->stake_pct;
            $devA = $this->otherQuestionsDevianceScore($groupId, $a->id, $questionId);
            $devB = $this->otherQuestionsDevianceScore($groupId, $b->id, $questionId);
            if ($devA !== $devB) return $devB <=> $devA; // worst (highest) deviance first
            return strcmp($b->joined_at, $a->joined_at); // most-recently-joined first
        })->values();

        $sidelined = collect();
        $remainingShare = $totalStake;
        $trialPct = 0.0;

        foreach ($ordered as $dissenter) {
            $candidateRemaining = $remainingShare - $dissenter->stake_pct;
            if (($candidateRemaining / $totalStake) * 100 < $minBloc) break; // would breach the floor — stop growing

            $sidelined->push($dissenter);
            $remainingShare = $candidateRemaining;
            $trialPct = $remainingShare > 0 ? ($alignedPlusYes / $remainingShare) * 100 : 0;

            if ($trialPct >= $threshold) break; // minimal successful set found — stop here, don't sideline more than needed
        }

        if ($sidelined->isEmpty() || $trialPct < $threshold) return null; // no candidate set reaches the bar within the floor

        $sidelinedIds = $sidelined->pluck('id')->values();
        $remainingIds = $activeMembers->pluck('id')->reject(fn($id) => $sidelinedIds->contains($id))->values();

        return [
            'sidelined_ids' => $sidelinedIds->all(),
            'remaining_ids' => $remainingIds->all(),
            'trial_pct'     => $trialPct,
            'signature'     => $sidelinedIds->sort()->implode(','),
        ];
    }

    // "Worst consensus on the group's OTHER questions" tie-break, owner's spec. Reuses the
    // existing votes.deviance_score (already captured per-vote for exactly this purpose) rather
    // than inventing a new scoring mechanism — sums the member's current votes' deviance across
    // every OTHER applicable DB question in the group; higher = further from the group's anchor.
    private function otherQuestionsDevianceScore(string $groupId, string $memberId, string $excludeQuestionId): float
    {
        return (float) DB::table('votes')
            ->where('group_id', $groupId)
            ->where('member_id', $memberId)
            ->where('is_current', true)
            ->where('question_id', '!=', $excludeQuestionId)
            ->sum('deviance_score');
    }

    // Found and fixed 18 Oct 2026 during a full live run of the consensus pipeline, starting
    // from the new Property Detail page's "Want to Invest" button (the first time this chain
    // had ever been exercised end-to-end from that entry point). Confirmed live, not just by
    // reading: evaluateMaq()'s two success branches above correctly moved the objector(s) to
    // reserve_list and advanced the group to stake_reconciliation, but never wrote anything to
    // group_consensus -- so the question stayed status='voting' forever, which meant
    // admitSeller()'s and StakeFillController::allQuestionsResolved()'s "every applicable DB
    // question resolved" check could never pass for ANY group that needed BATNA/MAQ to get a
    // question across the line -- only a question that resolved purely from the original
    // 90%-anchor vote (RecalculateConsensus) ever got group_consensus.status='resolved' at all.
    // Since MAQ exists specifically for groups that don't clear the straight 90% bar, this
    // silently blocked the entire downstream pipeline (stake reconciliation -> seller
    // discussion -> Accord Card) for what is likely the common case, not an edge case. Fixed by
    // writing the same group_consensus row RecalculateConsensus would have written, with the
    // question's anchor option as the resolved position (MAQ resolution is, by definition, the
    // aligned-plus-yes bloc agreeing to proceed on the anchor) and the achieved stake-weighted
    // percentage actually used to clear the group's pinned MAQ threshold.
    private function resolveConsensusViaMaq(string $groupId, string $questionId, float $achievedPct): void
    {
        $anchorOptionId = DB::table('options')->where('question_id', $questionId)->where('is_anchor', true)->value('id');

        DB::table('group_consensus')->updateOrInsert(
            ['group_id' => $groupId, 'question_id' => $questionId],
            [
                'id' => DB::table('group_consensus')->where('group_id', $groupId)->where('question_id', $questionId)->value('id') ?? Str::uuid()->toString(),
                'anchor_pct' => round($achievedPct, 2),
                'majority_option_id' => $anchorOptionId,
                'majority_pct' => round($achievedPct, 2),
                'status' => 'resolved',
                'resolved_at' => now(),
                'updated_at' => now(),
            ]
        );
    }

    private function reserveForQuestion(string $groupId, string $questionId, $memberIds): void
    {
        if ($memberIds->isEmpty()) return;
        foreach ($memberIds as $memberId) {
            $m = DB::table('group_members')->where('id', $memberId)->first();
            $wlq = json_decode($m->waiting_list_questions ?? '[]', true);
            if (!in_array($questionId, $wlq)) $wlq[] = $questionId;
            DB::table('group_members')->where('id', $memberId)->update([
                'status'                 => 'reserve_list',
                'waiting_list_questions' => json_encode($wlq),
                'updated_at'             => now(),
            ]);
        }
        // Reserving a member drops the group below 100% active stake —
        // stake_reconciliation is where StakeFillController's gap-fill applies.
        DB::table('groups')->where('id', $groupId)->update(['status' => 'stake_reconciliation', 'updated_at' => now()]);
    }

    // ──────────────────────────────────────────────────────────────────────────
    // V12 — Reserve List Screen
    // ──────────────────────────────────────────────────────────────────────────

    public function reserveList(string $groupId)
    {
        $member = $this->memberOrAdminView($groupId);
        $group  = $this->groupOrAbort($groupId);

        // Questions member is on reserve list for
        $wlQuestionIds = json_decode($member->waiting_list_questions ?? '[]', true);

        $reserveItems = [];
        foreach ($wlQuestionIds as $qId) {
            $q = DB::table('db_questions')->where('id', $qId)->first();
            if (!$q) continue;

            $consensus = DB::table('group_consensus')
                ->where('group_id', $groupId)
                ->where('question_id', $qId)
                ->first();

            $currentConsensusOption = $consensus?->majority_option_id
                ? DB::table('options')->where('id', $consensus->majority_option_id)->first()
                : null;

            $anchorOption = DB::table('options')
                ->where('question_id', $qId)
                ->where('is_anchor', true)
                ->first();

            $reserveItems[] = [
                'question_id'    => $q->id,
                'question_code'  => $q->code,
                'question_label' => $q->label,
                'current_consensus' => $currentConsensusOption ? [
                    'id'   => $currentConsensusOption->id,
                    'code' => $currentConsensusOption->code,
                    'name' => $currentConsensusOption->display_name,
                ] : null,
                'anchor_option'  => $anchorOption ? [
                    'id'   => $anchorOption->id,
                    'code' => $anchorOption->code,
                    'name' => $anchorOption->display_name,
                ] : null,
                'consensus_pct'  => $consensus?->anchor_pct,
            ];
        }

        // All active members for social proof
        $activeCount = DB::table('group_members')
            ->where('group_id', $groupId)
            ->where('status', 'active')
            ->count();

        return Inertia::render('Groups/ReserveList', [
            'groupId'        => $groupId,
            'groupName'      => $group->name,
            'memberId'       => $member->id,
            'anonymousLabel' => $member->anonymous_label,
            'memberStatus'   => $member->status,
            'reserveItems'   => $reserveItems,
            'activeCount'    => $activeCount,
        ]);
    }

    public function joinReserveList(Request $request, string $groupId)
    {
        $member = $this->memberOrAbort($groupId);

        // Member accepting reserve list — they can re-join by accepting consensus
        $request->validate(['question_id' => 'required|uuid']);

        $wlq = json_decode($member->waiting_list_questions ?? '[]', true);
        if (!in_array($request->question_id, $wlq)) {
            $wlq[] = $request->question_id;
        }

        DB::table('group_members')->where('id', $member->id)->update([
            'status'                 => 'reserve_list',
            'waiting_list_questions' => json_encode($wlq),
            'updated_at'             => now(),
        ]);

        return redirect()->route('groups.show', $groupId)
            ->with('status', 'You have been moved to the Reserve List. You may re-join at any time by accepting the group consensus.');
    }

    // ──────────────────────────────────────────────────────────────────────────
    // V13 — Valuation Q Screen
    // Rebuilt 24 Nov 2026 -- restores the real runoff mechanism from the owner's uploaded
    // Consensus_Engine_Closeout_Complete file ("Valuation Q — Round + Result"): round 1
    // across every real VAL option; if no option clears 80% once everyone active has voted,
    // a runoff opens between just the top two options; if the runoff itself ties/fails to
    // clear 80%, the more objective option (the anchor, by this platform's own convention —
    // SDCR is deliberately seeded as the anchor for exactly this reason) is adopted per the
    // source file's own tie-break rule ("the more objective/less subjective option is
    // adopted as the platform standard").
    // ──────────────────────────────────────────────────────────────────────────

    private function valuationQuestion()
    {
        return DB::table('db_questions')->where('code', 'VAL')->where('basket', 'VAL')->first();
    }

    public function valuationQ(string $groupId)
    {
        $member = $this->memberOrAdminView($groupId);
        $group  = $this->groupOrAbort($groupId);
        $question = $this->valuationQuestion();

        $round = $this->valuationCurrentRound($groupId);
        $allOptions = $question ? $this->optionsFor($question->id) : collect();
        $visibleOptions = $round === 2
            ? $allOptions->filter(fn($o) => in_array($o['id'], $this->valuationRunoffPair($groupId)))->values()
            : $allOptions;

        $existingVote = DB::table('valuation_votes')
            ->where('group_id', $groupId)->where('member_id', $member->id)->where('round', $round)->where('is_current', true)->first();

        $tally = DB::table('valuation_votes')
            ->where('group_id', $groupId)->where('round', $round)->where('is_current', true)
            ->select('option_id', DB::raw('SUM(stake_weight) as total_weight'), DB::raw('COUNT(*) as votes'))
            ->groupBy('option_id')->get();
        $totalWeight = $tally->sum('total_weight');

        return Inertia::render('Groups/ValuationQ', [
            'groupId'         => $groupId,
            'groupName'       => $group->name,
            'memberId'        => $member->id,
            'anonymousLabel'  => $member->anonymous_label,
            'stakeWeight'     => $member->stake_pct,
            'propertyCost'    => $group->property_cost,
            'round'           => $round,
            'isRunoff'        => $round === 2,
            'options'         => $visibleOptions->values(),
            'existingVote'    => $existingVote ? [
                'option_id'     => $existingVote->option_id,
                'increment_pct' => $existingVote->increment_pct,
            ] : null,
            'tally'           => $tally->map(fn($t) => [
                'option_id'  => $t->option_id,
                'pct'        => $totalWeight > 0 ? round(($t->total_weight / $totalWeight) * 100, 1) : 0,
                'votes'      => $t->votes,
            ]),
        ]);
    }

    // Round 2 (the runoff) opens automatically once round 1 has every active member's vote
    // in and no option cleared 80% -- no separate "open the runoff" action needed.
    private function valuationCurrentRound(string $groupId): int
    {
        $totalActive = DB::table('group_members')->where('group_id', $groupId)->where('status', 'active')->count();
        $round1Votes = DB::table('valuation_votes')->where('group_id', $groupId)->where('round', 1)->where('is_current', true)->count();
        if ($round1Votes < $totalActive || $totalActive === 0) return 1;

        $tally = DB::table('valuation_votes')
            ->where('group_id', $groupId)->where('round', 1)->where('is_current', true)
            ->select('option_id', DB::raw('SUM(stake_weight) as w'))->groupBy('option_id')->orderByDesc('w')->first();
        $total = DB::table('valuation_votes')->where('group_id', $groupId)->where('round', 1)->where('is_current', true)->sum('stake_weight');
        $topPct = ($tally && $total > 0) ? ($tally->w / $total) * 100 : 0;
        return $topPct >= 80 ? 1 : 2;
    }

    public function valuationQSubmit(Request $request, string $groupId)
    {
        $member = $this->memberOrAbort($groupId);

        $request->validate([
            'option_id'     => 'required',
            'increment_pct' => 'nullable|numeric|min:0|max:50',
        ]);

        $round = $this->valuationCurrentRound($groupId);

        DB::transaction(function () use ($request, $groupId, $member, $round) {
            DB::table('valuation_votes')
                ->where('group_id', $groupId)->where('member_id', $member->id)->where('round', $round)
                ->update(['is_current' => false, 'updated_at' => now()]);

            DB::table('valuation_votes')->insert([
                'id'           => Str::uuid()->toString(),
                'group_id'     => $groupId,
                'member_id'    => $member->id,
                'round'        => $round,
                'option_id'    => $request->option_id,
                'increment_pct'=> $request->increment_pct,
                'stake_weight' => $member->stake_pct,
                'is_current'   => true,
                'created_at'   => now(),
                'updated_at'   => now(),
            ]);

            $this->recordVoteHistory(
                $groupId, $member->id, 'VAL', $round,
                $this->optionCodeFor($request->option_id), 'valuation',
                $this->optionCodeFor($request->option_id) ?? (string) $request->option_id
            );

            $allActiveVoted = DB::table('valuation_votes')
                ->where('group_id', $groupId)->where('round', $round)->where('is_current', true)
                ->count() >= DB::table('group_members')->where('group_id', $groupId)->where('status', 'active')->count();
            if (!$allActiveVoted) return;

            $tally = DB::table('valuation_votes')
                ->where('group_id', $groupId)->where('round', $round)->where('is_current', true)
                ->select('option_id', DB::raw('SUM(stake_weight) as total_weight'))
                ->groupBy('option_id')->orderByDesc('total_weight')->get();
            $totalWeight = $tally->sum('total_weight');
            if ($totalWeight <= 0) return;

            $top = $tally->first();
            $topPct = ($top->total_weight / $totalWeight) * 100;

            if ($topPct >= 80) {
                $this->adoptValuationOption($groupId, $top->option_id, $request->increment_pct);
                return;
            }

            if ($round === 1) {
                // Restored runoff (Closeout file's "Valuation Q — Round + Result"): round 1
                // failed to clear 80% with everyone voted -- open a 2nd round between just the
                // top two options.
                DB::table('groups')->where('id', $groupId)->update(['updated_at' => now()]);
                return; // valuationCurrentRound() naturally advances to 2 once a round-2 vote lands
            }

            // Round 2 (runoff) also failed to clear 80% -- tie-break rule from the source
            // file: adopt the more objective/less subjective option, which this platform
            // seeds as the anchor option specifically so this tie-break is well-defined.
            $anchorId = DB::table('options')->where('question_id', DB::table('db_questions')->where('code', 'VAL')->value('id'))->where('is_anchor', true)->value('id');
            $winnerId = $tally->firstWhere('option_id', $anchorId)?->option_id ?? $top->option_id;
            $this->adoptValuationOption($groupId, $winnerId, $request->increment_pct);
        });

        return redirect()->route('groups.show', $groupId)
            ->with('status', 'Valuation vote recorded.');
    }

    private function valuationRunoffPair(string $groupId): array
    {
        return DB::table('valuation_votes')
            ->where('group_id', $groupId)->where('round', 1)->where('is_current', true)
            ->select('option_id', DB::raw('SUM(stake_weight) as w'))->groupBy('option_id')
            ->orderByDesc('w')->limit(2)->pluck('option_id')->all();
    }

    private function adoptValuationOption(string $groupId, string $optionId, ?float $incrementPct): void
    {
        DB::table('accord_records')->updateOrInsert(
            ['group_id' => $groupId],
            ['id' => DB::table('accord_records')->where('group_id', $groupId)->value('id') ?? Str::uuid()->toString(),
                'valuation_option_id' => $optionId, 'valuation_increment_pct' => $incrementPct,
                'updated_at' => now(), 'created_at' => now()]
        );
        // Adopted -- open Purchase Vote (restored per owner's 24 Nov decision reversing the
        // 14 Oct retirement). stake_reconciliation -> valuation -> purchase_vote.
        DB::table('groups')->where('id', $groupId)->update(['status' => 'purchase_vote', 'updated_at' => now()]);
    }

    // ──────────────────────────────────────────────────────────────────────────
    // V14 — Purchase Vote Screen
    // Rebuilt 24 Nov 2026 -- restored per the owner's explicit decision this round,
    // reversing the 14 Oct retirement. Two real bugs fixed in the same pass (both already
    // flagged, never fixed, in CLAUDE.md Still Open #3): (1) the tally was a flat headcount
    // ratio (COUNT of GO votes / COUNT of active members), never weighted by stake at all --
    // every other threshold in this engine is stake-weighted, this was the one inconsistent
    // spot. (2) agreedTerms read 3 hardcoded db1/db2/db3_option_id columns -- the restored
    // DB basket has 5 questions, not 3, so this now reads the generic charter_terms JSON
    // GenerateAccordCard writes for every resolved DB question.
    // ──────────────────────────────────────────────────────────────────────────

    public function purchaseVote(string $groupId)
    {
        $member = $this->memberOrAdminView($groupId);
        $group  = $this->groupOrAbort($groupId);

        $existingVote = DB::table('purchase_votes')
            ->where('group_id', $groupId)
            ->where('member_id', $member->id)
            ->first();

        $activeMembers = DB::table('group_members')->where('group_id', $groupId)->where('status', 'active')->get();
        $totalStake = $activeMembers->sum('stake_pct') ?: 1;
        $votes = DB::table('purchase_votes')->where('group_id', $groupId)->get()->keyBy('member_id');

        $goStake = $activeMembers->filter(fn($m) => ($votes[$m->id]->vote ?? null) === 'go')->sum('stake_pct');
        $noStake = $activeMembers->filter(fn($m) => ($votes[$m->id]->vote ?? null) === 'no')->sum('stake_pct');
        $goPct = round(($goStake / $totalStake) * 100, 1);
        $noPct = round(($noStake / $totalStake) * 100, 1);

        $accord = DB::table('accord_records')->where('group_id', $groupId)->first();
        $agreedTerms = collect(json_decode($accord?->charter_terms ?? '[]', true))
            ->map(fn($t) => ['label' => $t['label'], 'value' => $t['option_name']])->values()->all();
        if ($accord?->valuation_option_id) {
            $vo = DB::table('options')->where('id', $accord->valuation_option_id)->first();
            if ($vo) $agreedTerms[] = ['label' => 'Valuation Method', 'value' => $vo->display_name];
        }

        return Inertia::render('Groups/PurchaseVote', [
            'groupId'        => $groupId,
            'groupName'      => $group->name,
            'memberId'       => $member->id,
            'anonymousLabel' => $member->anonymous_label,
            'stakeLabel'     => $member->stake_pct . '% stake',
            'propertyCost'   => $group->property_cost,
            'propertyCostFmt'=> $group->property_cost ? '₹' . number_format($group->property_cost) : null,
            'agreedTerms'    => $agreedTerms,
            'existingVote'   => $existingVote ? $existingVote->vote : null,
            'goPct'          => $goPct,
            'noPct'          => $noPct,
            'threshold'      => 75,
        ]);
    }

    public function purchaseVoteSubmit(Request $request, string $groupId)
    {
        $member = $this->memberOrAbort($groupId);

        $request->validate([
            'vote'   => 'required|in:go,no',
            'reason' => 'nullable|string|max:500',
        ]);

        DB::transaction(function () use ($request, $groupId, $member) {
            DB::table('purchase_votes')->updateOrInsert(
                ['group_id' => $groupId, 'member_id' => $member->id],
                [
                    'id'        => Str::uuid()->toString(),
                    'vote'      => $request->vote,
                    'reason'    => $request->reason,
                    'created_at'=> now(),
                    'updated_at'=> now(),
                ]
            );

            $this->recordVoteHistory(
                $groupId,
                $member->id,
                'PUR',
                null,
                null,
                'purchase',
                $request->vote
            );

            // 24 Nov 2026 -- fixed, stake-weighted (CLAUDE.md Still Open #3's long-flagged
            // bug: this was a flat headcount ratio, the one spot in the whole engine not
            // weighted by stake).
            $activeMembers = DB::table('group_members')->where('group_id', $groupId)->where('status', 'active')->get();
            $totalStake = $activeMembers->sum('stake_pct') ?: 1;
            $votes = DB::table('purchase_votes')->where('group_id', $groupId)->get()->keyBy('member_id');
            $goStake = $activeMembers->filter(fn($m) => ($votes[$m->id]->vote ?? null) === 'go')->sum('stake_pct');
            $goPct = round(($goStake / $totalStake) * 100, 2);

            if ($goPct >= 75) {
                DB::table('accord_records')->updateOrInsert(
                    ['group_id' => $groupId],
                    [
                        'id'                => DB::table('accord_records')->where('group_id', $groupId)->value('id') ?? Str::uuid()->toString(),
                        'purchase_vote_pct' => $goPct,
                        'accord_reached_at' => now(),
                        'updated_at'        => now(),
                        'created_at'        => now(),
                    ]
                );

                // seller_discussion, not 'agreement' -- matches the Stage Flow table's own
                // convention (agreement is a later stage, once the seller has actually been
                // onboarded and terms negotiated in chat).
                DB::table('groups')->where('id', $groupId)->update([
                    'status'     => 'seller_discussion',
                    'updated_at' => now(),
                ]);

                if (!DB::table('accord_records')->where('group_id', $groupId)->whereNotNull('pdf_generated_at')->exists()) {
                    \App\Jobs\GenerateAccordCard::dispatch($groupId);
                }
            }
        });

        return redirect()->route('groups.show', $groupId)
            ->with('status', $request->vote === 'go'
                ? '✓ GO vote recorded. The group moves forward!'
                : 'Your NO vote has been recorded.');
    }

    // ──────────────────────────────────────────────────────────────────────────
    // V15 — Accord Card Screen
    // ──────────────────────────────────────────────────────────────────────────

    public function accordCard(string $groupId)
    {
        $member = $this->memberOrAdminView($groupId);
        $group  = $this->groupOrAbort($groupId);

        $accord = DB::table('accord_records')
            ->where('group_id', $groupId)
            ->first();

        // Build agreed terms. 24 Nov 2026 -- the restored 5-question DB basket's own terms
        // are written to accord_records.charter_terms (richer: rationale + vote-basis), not
        // the legacy db1/db2/db3_option_id columns, which only ever get written for groups
        // still running the old 3-question set. Read both so neither kind of group shows an
        // empty Accord Card.
        $terms = collect(json_decode($accord?->charter_terms ?? '[]', true))
            ->map(fn($t) => ['label' => $t['label'], 'value' => $t['option_name'], 'code' => $t['question_code'], 'rationale' => $t['rationale'] ?? null, 'vote_basis' => $t['vote_basis'] ?? null])
            ->values()->all();

        $qMap = ['db1_option_id' => 'DB1_LEGACY', 'db2_option_id' => 'DB2_LEGACY', 'db3_option_id' => 'DB3_LEGACY'];
        foreach ($qMap as $col => $code) {
            if ($accord?->$col) {
                $opt = DB::table('options')->where('id', $accord->$col)->first();
                $q   = DB::table('db_questions')->where('code', $code)->first();
                if ($opt && $q) {
                    $terms[] = [
                        'label'  => $q->label,
                        'value'  => $opt->display_name,
                        'code'   => $col,
                    ];
                }
            }
        }
        if ($accord?->valuation_option_id) {
            $vo = DB::table('options')->where('id', $accord->valuation_option_id)->first();
            if ($vo) $terms[] = [
                'label' => 'Valuation Method',
                'value' => $vo->display_name,
                'code'  => 'VAL',
            ];
        }

        // Members who went GO
        $members = DB::table('group_members')
            ->where('group_id', $groupId)
            ->where('status', 'active')
            ->get()
            ->map(function ($m) use ($groupId) {
                $vote = DB::table('purchase_votes')
                    ->where('group_id', $groupId)
                    ->where('member_id', $m->id)
                    ->first();
                return [
                    'label'      => $m->anonymous_label,
                    'stake_pct'  => $m->stake_pct,
                    'vote'       => $vote?->vote,
                    'is_me'      => false, // will be resolved in frontend
                ];
            });

        // Non-DB (group-added ad-hoc) resolved questions -- built 18 Oct 2026 as part of the
        // 3-stage legal document system; these have no dedicated accord_records column, so
        // GenerateAccordCard snapshots them into all_resolved_terms as JSON instead.
        $allResolvedTerms = $accord?->all_resolved_terms ? json_decode($accord->all_resolved_terms, true) : [];

        $signatures = DB::table('group_document_signatures')
            ->where('group_id', $groupId)->where('document_type', 'consensus_record')->get();
        $mySignature = $signatures->firstWhere('member_id', $member->id);

        $property = $group->property_id ? DB::table('properties')->where('id', $group->property_id)->first() : null;
        $dealExists = DB::table('group_deal_records')->where('group_id', $groupId)->exists();

        return Inertia::render('Groups/AccordCard', [
            'groupId'           => $groupId,
            'groupName'         => $group->name,
            'memberId'          => $member->id,
            'anonymousLabel'    => $member->anonymous_label,
            'propertyCost'      => $group->property_cost,
            'propertyCostFmt'   => $group->property_cost ? '₹' . number_format($group->property_cost) : null,
            'propertyCityType'  => trim(($group->property_city ?? '') . ' ' . ($group->property_type ?? '')),
            'referenceCode'     => $property?->reference_code,
            'accordReachedAt'   => $accord?->accord_reached_at,
            'purchaseVotePct'   => $accord?->purchase_vote_pct,
            'accordCardUrl'     => $accord?->accord_card_url,
            'blockchainHash'    => $accord?->blockchain_hash,
            'blockchainBlock'   => $accord?->blockchain_block,
            'blockchainStampedAt' => $accord?->blockchain_stamped_at,
            'charterPdfUrl'     => $accord?->charter_pdf_url,
            'pdfGeneratedAt'    => $accord?->pdf_generated_at,
            'adminComment'      => $accord?->admin_comment,
            'terms'             => $terms,
            'allResolvedTerms'  => $allResolvedTerms ?: [],
            'members'           => $members,
            'myMemberId'        => $member->id,
            'signatures'        => $signatures,
            'mySigned'          => (bool) $mySignature,
            'dealRecordExists'  => $dealExists,
        ]);
    }
}
