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

    private function groupOrAbort(string $groupId)
    {
        $group = DB::table('groups')->where('id', $groupId)->first();
        if (!$group) abort(404);
        return $group;
    }

    private function activeQuestions()
    {
        return DB::table('db_questions')
            ->whereIn('code', ['DB1', 'DB2', 'DB3'])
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
        $member = $this->memberOrAbort($groupId);
        $group  = $this->groupOrAbort($groupId);

        $questions = $this->activeQuestions();

        // For each question, get member's KR2 position and BATNA personalised text
        $items = [];
        foreach ($questions as $q) {
            $kr2Vote = DB::table('votes')
                ->where('group_id', $groupId)
                ->where('member_id', $member->id)
                ->where('question_id', $q->id)
                ->where('round', 2)
                ->where('is_current', true)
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
                $batnaAssignment = DB::table('goal_assignments')
                    ->where('group_id', $groupId)
                    ->where('member_id', $member->id)
                    ->where('question_id', $q->id)
                    ->where('round', 3)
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
                    'batna_text'    => $batnaAssignment?->personalised_text ?? '',
                    'options'       => $this->optionsFor($q->id),
                    'responded'     => $existingResponse ? $existingResponse->response : null,
                    'chosen_option_id' => $existingResponse?->option_id,
                ];
            }
        }

        $alreadySubmitted = count(array_filter($items, fn($i) => $i['responded'] !== null)) === count($items);

        return Inertia::render('Groups/Batna', [
            'groupId'          => $groupId,
            'groupName'        => $group->name,
            'memberId'         => $member->id,
            'anonymousLabel'   => $member->anonymous_label,
            'items'            => $items,
            'alreadySubmitted' => $alreadySubmitted,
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

    public function maq(string $groupId)
    {
        $member = $this->memberOrAbort($groupId);
        $group  = $this->groupOrAbort($groupId);

        $questions = $this->activeQuestions();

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

            $existing = DB::table('maq_responses')
                ->where('group_id', $groupId)
                ->where('member_id', $member->id)
                ->where('question_id', $q->id)
                ->first();

            // Majority position for this question
            $consensus = DB::table('group_consensus')
                ->where('group_id', $groupId)
                ->where('question_id', $q->id)
                ->first();

            $majorityOption = $consensus?->majority_option_id
                ? DB::table('options')->where('id', $consensus->majority_option_id)->first()
                : null;

            $items[] = [
                'question_id'    => $q->id,
                'question_code'  => $q->code,
                'question_label' => $q->label,
                'maq_text'       => $assignment->personalised_text,
                'majority_option'=> $majorityOption ? [
                    'id'   => $majorityOption->id,
                    'code' => $majorityOption->code,
                    'name' => $majorityOption->display_name,
                ] : null,
                'majority_pct'   => $consensus?->majority_pct,
                'responded'      => $existing?->response,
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

    public function maqSubmit(Request $request, string $groupId)
    {
        $member = $this->memberOrAbort($groupId);

        $request->validate([
            'responses'              => 'required|array',
            'responses.*.question_id'=> 'required|uuid',
            'responses.*.response'   => 'required|in:yes,no',
        ]);

        DB::transaction(function () use ($request, $groupId, $member) {
            foreach ($request->responses as $r) {
                DB::table('maq_responses')->updateOrInsert(
                    [
                        'group_id'   => $groupId,
                        'member_id'  => $member->id,
                        'question_id'=> $r['question_id'],
                    ],
                    [
                        'id'        => Str::uuid()->toString(),
                        'response'  => $r['response'],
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

                // If NO — move to reserve_list status for that question
                if ($r['response'] === 'no') {
                    $wlq = json_decode($member->waiting_list_questions ?? '[]', true);
                    if (!in_array($r['question_id'], $wlq)) {
                        $wlq[] = $r['question_id'];
                        DB::table('group_members')
                            ->where('id', $member->id)
                            ->update([
                                'status'                 => 'reserve_list',
                                'waiting_list_questions' => json_encode($wlq),
                                'updated_at'             => now(),
                            ]);
                    }
                } else {
                    // YES — record in maq_accepted JSON too (legacy compat)
                    $accepted = json_decode($member->maq_accepted ?? '[]', true);
                    $accepted[] = $r['question_id'];
                    DB::table('group_members')
                        ->where('id', $member->id)
                        ->update([
                            'maq_accepted'=> json_encode(array_unique($accepted)),
                            'updated_at'  => now(),
                        ]);
                }
            }
        });

        return redirect()->route('groups.show', $groupId)
            ->with('status', 'MAQ response recorded.');
    }

    // ──────────────────────────────────────────────────────────────────────────
    // V12 — Reserve List Screen
    // ──────────────────────────────────────────────────────────────────────────

    public function reserveList(string $groupId)
    {
        $member = $this->memberOrAbort($groupId);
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
    // ──────────────────────────────────────────────────────────────────────────

    public function valuationQ(string $groupId)
    {
        $member = $this->memberOrAbort($groupId);
        $group  = $this->groupOrAbort($groupId);

        // Valuation options (from db_questions with a special Valuation question)
        // The GOAL-V / valuation question lives as a separate question or option set
        // We fetch all options that map to valuation scenarios
        $valuationOptions = DB::table('options')
            ->join('db_questions', 'options.question_id', '=', 'db_questions.id')
            ->where('db_questions.code', 'VAL')
            ->orderBy('options.sequence')
            ->select('options.*')
            ->get()
            ->map(fn($o) => [
                'id'          => $o->id,
                'code'        => $o->code,
                'display_name'=> $o->display_name,
                'description' => $o->description,
                'is_anchor'   => (bool)$o->is_anchor,
            ]);

        // Fallback: if no VAL question yet, show fixed options
        if ($valuationOptions->isEmpty()) {
            $valuationOptions = collect([
                ['id' => 'val-a', 'code' => 'A', 'display_name' => 'Stamp Duty Circle Rate (SDCR)', 'description' => 'Use the official government circle rate as the property valuation basis.', 'is_anchor' => true],
                ['id' => 'val-b', 'code' => 'B', 'display_name' => 'Market Comparable (CMA)', 'description' => 'Value based on recent comparable sales in the locality.', 'is_anchor' => false],
                ['id' => 'val-c', 'code' => 'C', 'display_name' => 'Professional Valuation Report', 'description' => 'Certified valuation from an empanelled valuer.', 'is_anchor' => false],
                ['id' => 'val-d', 'code' => 'D', 'display_name' => 'Agreed Increment Formula', 'description' => 'Agreed cost + annual appreciation percentage voted by group.', 'is_anchor' => false],
            ]);
        }

        $existingVote = DB::table('valuation_votes')
            ->where('group_id', $groupId)
            ->where('member_id', $member->id)
            ->where('is_current', true)
            ->first();

        // Current tally
        $tally = DB::table('valuation_votes')
            ->where('group_id', $groupId)
            ->where('is_current', true)
            ->select('option_id', DB::raw('SUM(stake_weight) as total_weight'), DB::raw('COUNT(*) as votes'))
            ->groupBy('option_id')
            ->get();

        $totalWeight = $tally->sum('total_weight');

        return Inertia::render('Groups/ValuationQ', [
            'groupId'         => $groupId,
            'groupName'       => $group->name,
            'memberId'        => $member->id,
            'anonymousLabel'  => $member->anonymous_label,
            'stakeWeight'     => $member->stake_pct,
            'propertyCost'    => $group->property_cost,
            'options'         => $valuationOptions,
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

    public function valuationQSubmit(Request $request, string $groupId)
    {
        $member = $this->memberOrAbort($groupId);

        $request->validate([
            'option_id'     => 'required',
            'increment_pct' => 'nullable|numeric|min:0|max:50',
        ]);

        DB::transaction(function () use ($request, $groupId, $member) {
            // Mark previous vote not current
            DB::table('valuation_votes')
                ->where('group_id', $groupId)
                ->where('member_id', $member->id)
                ->update(['is_current' => false, 'updated_at' => now()]);

            // Insert new vote
            DB::table('valuation_votes')->insert([
                'id'           => Str::uuid()->toString(),
                'group_id'     => $groupId,
                'member_id'    => $member->id,
                'option_id'    => $request->option_id,
                'increment_pct'=> $request->increment_pct,
                'stake_weight' => $member->stake_pct,
                'is_current'   => true,
                'created_at'   => now(),
                'updated_at'   => now(),
            ]);

            $this->recordVoteHistory(
                $groupId,
                $member->id,
                'VAL',
                null,
                $this->optionCodeFor($request->option_id),
                'valuation',
                $this->optionCodeFor($request->option_id) ?? (string) $request->option_id
            );

            // Check if 80% threshold reached — auto-resolve
            $tally = DB::table('valuation_votes')
                ->where('group_id', $groupId)
                ->where('is_current', true)
                ->select('option_id', DB::raw('SUM(stake_weight) as total_weight'))
                ->groupBy('option_id')
                ->orderByDesc('total_weight')
                ->first();

            $totalWeight = DB::table('valuation_votes')
                ->where('group_id', $groupId)
                ->where('is_current', true)
                ->sum('stake_weight');

            if ($tally && $totalWeight > 0) {
                $pct = ($tally->total_weight / $totalWeight) * 100;
                if ($pct >= 80) {
                    // Record in accord_records
                    $winOption = DB::table('options')->where('id', $tally->option_id)->first();
                    DB::table('accord_records')->updateOrInsert(
                        ['group_id' => $groupId],
                        [
                            'id'                    => Str::uuid()->toString(),
                            'valuation_option_id'   => $tally->option_id,
                            'valuation_increment_pct'=> $request->increment_pct,
                            'updated_at'            => now(),
                            'created_at'            => now(),
                        ]
                    );
                }
            }
        });

        return redirect()->route('groups.show', $groupId)
            ->with('status', 'Valuation vote recorded.');
    }

    // ──────────────────────────────────────────────────────────────────────────
    // V14 — Purchase Vote Screen
    // ──────────────────────────────────────────────────────────────────────────

    public function purchaseVote(string $groupId)
    {
        $member = $this->memberOrAbort($groupId);
        $group  = $this->groupOrAbort($groupId);

        $existingVote = DB::table('purchase_votes')
            ->where('group_id', $groupId)
            ->where('member_id', $member->id)
            ->first();

        // Current tally
        $goCount = DB::table('purchase_votes')
            ->where('group_id', $groupId)
            ->where('vote', 'go')
            ->count();

        $totalActive = DB::table('group_members')
            ->where('group_id', $groupId)
            ->where('status', 'active')
            ->count();

        $noPct = $totalActive > 0
            ? round((DB::table('purchase_votes')->where('group_id', $groupId)->where('vote', 'no')->count() / $totalActive) * 100, 1)
            : 0;
        $goPct = $totalActive > 0
            ? round(($goCount / $totalActive) * 100, 1)
            : 0;

        // Summary of agreed terms from accord_records
        $accord = DB::table('accord_records')->where('group_id', $groupId)->first();
        $agreedTerms = [];
        foreach (['db1_option_id', 'db2_option_id', 'db3_option_id'] as $col) {
            if ($accord?->$col) {
                $opt = DB::table('options')->where('id', $accord->$col)->first();
                $q   = DB::table('db_questions')->whereIn('code', ['DB1','DB2','DB3'])->get()
                    ->firstWhere('id', DB::table('options')->where('id', $accord->$col)->value('question_id'));
                if ($opt && $q) {
                    $agreedTerms[] = ['label' => $q->label, 'value' => $opt->display_name];
                }
            }
        }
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
            'goCount'        => $goCount,
            'totalActive'    => $totalActive,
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

            // Check 75% GO threshold -- stake-weighted, matching DB1/DB2/DB3's votes/
            // group_consensus and valuationQSubmit()'s own 80% check. Previously a flat
            // headcount ratio (COUNT of GO votes / COUNT of active members) -- the one
            // inconsistent spot in an otherwise uniformly stake-weighted consensus engine,
            // confirmed against the project owner's own UI demo file, which depicts this
            // exact screen as a true stake-weighted sum. Active-only population scope is
            // unchanged -- whether reserve-listed members' stake should count is a separate,
            // still-open question, not decided here.
            $totalActiveStake = DB::table('group_members')
                ->where('group_id', $groupId)
                ->where('status', 'active')
                ->sum('stake_pct');

            $goStake = DB::table('purchase_votes')
                ->join('group_members', 'group_members.id', '=', 'purchase_votes.member_id')
                ->where('purchase_votes.group_id', $groupId)
                ->where('purchase_votes.vote', 'go')
                ->where('group_members.status', 'active')
                ->sum('group_members.stake_pct');

            if ($totalActiveStake > 0 && ($goStake / $totalActiveStake) >= 0.75) {
                $goPct = round(($goStake / $totalActiveStake) * 100, 2);

                DB::table('accord_records')->updateOrInsert(
                    ['group_id' => $groupId],
                    [
                        'id'                => Str::uuid()->toString(),
                        'purchase_vote_pct' => $goPct,
                        'accord_reached_at' => now(),
                        'updated_at'        => now(),
                        'created_at'        => now(),
                    ]
                );

                DB::table('groups')->where('id', $groupId)->update([
                    'status'     => 'agreement',
                    'updated_at' => now(),
                ]);

                // Fire accord card generation
                \App\Jobs\GenerateAccordCard::dispatch($groupId);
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
        $member = $this->memberOrAbort($groupId);
        $group  = $this->groupOrAbort($groupId);

        $accord = DB::table('accord_records')
            ->where('group_id', $groupId)
            ->first();

        // Build agreed terms
        $terms = [];
        $qMap = ['db1_option_id' => 'DB1', 'db2_option_id' => 'DB2', 'db3_option_id' => 'DB3'];
        foreach ($qMap as $col => $code) {
            if ($accord?->$col) {
                $opt = DB::table('options')->where('id', $accord->$col)->first();
                $q   = DB::table('db_questions')->where('code', $code)->first();
                if ($opt && $q) {
                    $terms[] = [
                        'label'  => $q->label,
                        'value'  => $opt->display_name,
                        'code'   => $code,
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

        return Inertia::render('Groups/AccordCard', [
            'groupId'           => $groupId,
            'groupName'         => $group->name,
            'memberId'          => $member->id,
            'anonymousLabel'    => $member->anonymous_label,
            'propertyCost'      => $group->property_cost,
            'propertyCostFmt'   => $group->property_cost ? '₹' . number_format($group->property_cost) : null,
            'propertyCityType'  => trim(($group->property_city ?? '') . ' ' . ($group->property_type ?? '')),
            'accordReachedAt'   => $accord?->accord_reached_at,
            'purchaseVotePct'   => $accord?->purchase_vote_pct,
            'accordCardUrl'     => $accord?->accord_card_url,
            'blockchainHash'    => $accord?->blockchain_hash,
            'blockchainBlock'   => $accord?->blockchain_block,
            'blockchainStampedAt' => $accord?->blockchain_stamped_at,
            'charterPdfUrl'     => $accord?->charter_pdf_url,
            'terms'             => $terms,
            'members'           => $members,
            'myMemberId'        => $member->id,
        ]);
    }

    public function accordSign(Request $request, string $groupId)
    {
        $member = $this->memberOrAbort($groupId);

        // Record digital signature intent
        DB::table('group_members')->where('id', $member->id)->update([
            'updated_at' => now(),
        ]);

        return redirect()->route('accord.card', $groupId)
            ->with('status', 'Signature recorded on Accord.');
    }
}
