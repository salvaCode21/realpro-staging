<?php

namespace App\Services;

use Illuminate\Support\Facades\DB;

/**
 * Restored 24 Nov 2026 from the owner's original pre-Claude-Code design files
 * (V15 "Cosine working" workbook, CoBuy_ConsensusMatrix_V6, KR2_Results_SystemCorrections_
 * BATNAPrep, BATNA_Complete_Package). Shared math used by FireGoalEngine, RecalculateConsensus,
 * FireBatna and VoterController so every stage agrees on the same numbers.
 *
 * Honest note on cosine_signal: the source workbooks contain only the COMPUTED cosine values
 * as literal numbers (confirmed by inspecting the cells with formulas revealed -- there is no
 * live formula behind them, they were entered as plain text/numbers). The exact original
 * formula does not survive anywhere in the uploaded material. cosineConcentration() below is a
 * principled reconstruction consistent with the files' own stated behaviour ("high cosine =
 * dissenters clustered, send one shared KR; low cosine = dissenters scattered, send individual
 * KRs"; single dissenter = always individual, never a cosine case) -- not a literal recovery of
 * a formula that no longer exists.
 */
class ConsensusEngineService
{
    public const BASKETS = ['DB', 'MH', 'MI'];

    /** Questions in one basket, applicable to this group (global + any group-scoped ones). */
    public function questionsForBasket(string $groupId, string $basket)
    {
        return DB::table('db_questions')
            ->where('basket', $basket)
            ->where('is_active', true)
            ->where(function ($q) use ($groupId) {
                $q->whereNull('group_id')->orWhere('group_id', $groupId);
            })
            ->orderBy('sequence')
            ->get();
    }

    /**
     * MI (lifecycle questions) is deferred behind a precipitation trigger, per the V15
     * workbook's own MI-Deferred sheet: "≥4 of 5 DB cleared AND ≥6 of 8 MH at 70% threshold
     * → activate MI using same 11-section structure as DB/MH blocks."
     */
    public function miIsUnlocked(string $groupId): bool
    {
        $dbResolved = DB::table('group_consensus')
            ->join('db_questions', 'db_questions.id', '=', 'group_consensus.question_id')
            ->where('db_questions.basket', 'DB')->where('group_consensus.group_id', $groupId)
            ->where('group_consensus.status', 'resolved')->count();
        $mhResolved = DB::table('group_consensus')
            ->join('db_questions', 'db_questions.id', '=', 'group_consensus.question_id')
            ->where('db_questions.basket', 'MH')->where('group_consensus.group_id', $groupId)
            ->where('group_consensus.status', 'resolved')->count();

        return $dbResolved >= 4 && $mhResolved >= 6;
    }

    /** Every member's latest current vote on a question, regardless of round. */
    public function latestVotes(string $groupId, string $questionId)
    {
        return DB::table('votes')
            ->where('group_id', $groupId)->where('question_id', $questionId)->where('is_current', true)
            ->orderByDesc('round')->get()->unique('member_id');
    }

    /**
     * Stake-weighted tally for one question: per-option stake, anchor %, majority %,
     * split of non-anchor stake into positive- vs negative-deviance blocs.
     */
    public function tally(string $groupId, object $question)
    {
        $members = DB::table('group_members')->where('group_id', $groupId)->where('status', 'active')->get();
        $totalStake = $members->sum('stake_pct') ?: 1;
        $options = DB::table('options')->where('question_id', $question->id)->get();
        $anchorOption = $options->firstWhere('is_anchor', true);
        $votes = $this->latestVotes($groupId, $question->id);

        $weightedByOption = [];
        $nonAnchorVoters = [];
        foreach ($votes as $v) {
            $member = $members->firstWhere('id', $v->member_id);
            if (!$member) continue;
            $weightedByOption[$v->option_id] = ($weightedByOption[$v->option_id] ?? 0) + $member->stake_pct;
            $opt = $options->firstWhere('id', $v->option_id);
            if ($opt && !$opt->is_anchor) {
                $nonAnchorVoters[] = ['member_id' => $member->id, 'stake_pct' => $member->stake_pct, 'deviance' => $opt->deviance_score, 'option_id' => $opt->id];
            }
        }

        $anchorStake = $anchorOption ? ($weightedByOption[$anchorOption->id] ?? 0) : 0;
        arsort($weightedByOption);
        $majorityOptionId = array_key_first($weightedByOption) ?: null;
        $majorityStake = $majorityOptionId ? $weightedByOption[$majorityOptionId] : 0;

        $posDevStake = array_sum(array_map(fn($v) => $v['deviance'] > 0 ? $v['stake_pct'] : 0, $nonAnchorVoters));
        $negDevStake = array_sum(array_map(fn($v) => $v['deviance'] < 0 ? $v['stake_pct'] : 0, $nonAnchorVoters));

        return [
            'total_stake' => $totalStake,
            'anchor_option' => $anchorOption,
            'anchor_pct' => round(($anchorStake / $totalStake) * 100, 2),
            'majority_option_id' => $majorityOptionId,
            'majority_pct' => round(($majorityStake / $totalStake) * 100, 2),
            'majority_is_anchor' => $anchorOption && $majorityOptionId === $anchorOption->id,
            'non_anchor_voters' => $nonAnchorVoters,
            'pos_dev_pct' => round(($posDevStake / $totalStake) * 100, 2),
            'neg_dev_pct' => round(($negDevStake / $totalStake) * 100, 2),
            'weighted_by_option' => $weightedByOption,
        ];
    }

    /**
     * Concentration of the non-anchor voters' deviance positions, as a stand-in for the
     * original workbooks' "cosine" score. 1.0 = every dissenting stake point sits in a single
     * deviance bucket (send one shared KR); lower = spread across buckets (send individual
     * KRs). A single dissenter is always "individual" -- matches the source files exactly
     * ("Single buyer — individual KR"), no cosine computed.
     */
    public function cosineConcentration(array $nonAnchorVoters): array
    {
        if (count($nonAnchorVoters) === 0) return ['score' => null, 'label' => null];
        if (count($nonAnchorVoters) === 1) return ['score' => null, 'label' => 'Single buyer — individual KR.'];

        $buckets = [];
        $total = 0.0;
        foreach ($nonAnchorVoters as $v) {
            $buckets[$v['deviance']] = ($buckets[$v['deviance']] ?? 0) + $v['stake_pct'];
            $total += $v['stake_pct'];
        }
        if ($total <= 0) return ['score' => null, 'label' => null];

        $score = round(max($buckets) / $total, 4);
        if ($score >= 0.65) $label = 'HIGH → Shared KR on root concept';
        elseif ($score >= 0.35) $label = 'MOD → Shared + individual follow-up';
        else $label = 'LOW → Individual vector attack per buyer';

        return ['score' => $score, 'label' => "Cos {$score} — {$label}"];
    }

    /**
     * The per-question strategy classifier (V15's "R1 Driver Decision" / V6's "Pivot Type"):
     * VECTOR_ATTACK, PIVOT_TO_MASS, ANCHOR_PUSH, MAJORITY_PUSH, or TIE_BROADCAST.
     */
    public function driverDecision(array $t): array
    {
        if (empty($t['non_anchor_voters'])) return ['driver' => null, 'mass_position' => null];

        if ($t['majority_is_anchor']) {
            $mass = $t['pos_dev_pct'] >= $t['neg_dev_pct']
                ? "Mass: Positive ({$t['pos_dev_pct']}%)" : "Mass: Negative ({$t['neg_dev_pct']}%)";
            return ['driver' => 'ANCHOR_PUSH', 'mass_position' => $mass];
        }

        $gap = $t['majority_pct'] - $t['anchor_pct'];
        if (abs($gap) < 0.01 && $t['majority_pct'] > 0) {
            return ['driver' => 'TIE_BROADCAST', 'mass_position' => 'Tie — broadcast for new stake + push toward anchor'];
        }
        if ($gap > 30) {
            return ['driver' => 'MAJORITY_PUSH', 'mass_position' => "Majority leads anchor by {$gap}% — social proof of majority is the primary lever"];
        }
        if ($t['neg_dev_pct'] >= $t['pos_dev_pct']) {
            return ['driver' => 'VECTOR_ATTACK', 'mass_position' => "Mass: Negative ({$t['neg_dev_pct']}%)"];
        }
        return ['driver' => 'PIVOT_TO_MASS', 'mass_position' => "Mass: Positive ({$t['pos_dev_pct']}%)"];
    }

    /**
     * BATNA's real target rule (BATNA_Complete_Package "BATNA Engine — Rules", R1-A..E):
     * push toward the fixed anchor when it's close enough to viable, push toward the
     * MAJORITY instead once the gap is too large for the anchor argument to work alone.
     */
    public function batnaTarget(array $t): string
    {
        if ($t['majority_is_anchor']) return 'anchor';
        $gap = abs($t['majority_pct'] - $t['anchor_pct']);
        return $gap > 30 ? 'majority' : 'anchor';
    }

    /**
     * 25 Nov 2026 -- moved here from VoterController (which still delegates to these two,
     * unchanged in behaviour) so CheckMaqWindow's own forced deadline-closure can reserve
     * members and resolve a question exactly the same way the live per-response evaluateMaq()
     * path already does, without a second, divergent copy of this logic.
     */
    public function reserveForQuestion(string $groupId, string $questionId, $memberIds): void
    {
        $memberIds = collect($memberIds);
        if ($memberIds->isEmpty()) return;
        foreach ($memberIds as $memberId) {
            $m = DB::table('group_members')->where('id', $memberId)->first();
            if (!$m) continue;
            $wlq = json_decode($m->waiting_list_questions ?? '[]', true);
            if (!in_array($questionId, $wlq)) $wlq[] = $questionId;
            DB::table('group_members')->where('id', $memberId)->update([
                'status' => 'reserve_list',
                'waiting_list_questions' => json_encode($wlq),
                'updated_at' => now(),
            ]);
        }
        DB::table('groups')->where('id', $groupId)->update(['status' => 'stake_reconciliation', 'updated_at' => now()]);
    }

    public function resolveConsensusViaMaq(string $groupId, string $questionId, float $achievedPct): void
    {
        $anchorOptionId = DB::table('options')->where('question_id', $questionId)->where('is_anchor', true)->value('id');

        DB::table('group_consensus')->updateOrInsert(
            ['group_id' => $groupId, 'question_id' => $questionId],
            [
                'id' => DB::table('group_consensus')->where('group_id', $groupId)->where('question_id', $questionId)->value('id') ?? \Illuminate\Support\Str::uuid()->toString(),
                'anchor_pct' => round($achievedPct, 2),
                'majority_option_id' => $anchorOptionId,
                'majority_pct' => round($achievedPct, 2),
                'status' => 'resolved',
                'resolved_at' => now(),
                'updated_at' => now(),
            ]
        );
    }

    /**
     * 25 Nov 2026 -- Concept (i)/(ii), the proactive sub-coalition self-fund invitation
     * discussed and agreed this session. Checked by every recompute, but only once this much
     * of the property's total stake has actually been tendered by active members -- below
     * that floor a "60% aligned" reading is noise on too little committed stake to be worth
     * telling anyone about.
     */
    public function totalTenderedStakePct(string $groupId): float
    {
        return (float) DB::table('group_members')->where('group_id', $groupId)->where('status', 'active')->sum('stake_pct');
    }

    /**
     * Returns every qualifying candidate: Concept (i) is the full, unmodified DB question/
     * member set; Concept (ii) repeats the same aligned-bloc search after hypothetically
     * dropping exactly one unresolved DB question, one active member, or both together --
     * never a wider combinatorial search than that (not what was asked for). Each candidate
     * carries the exact member_ids of the aligned bloc this invitation is addressed to.
     */
    public function conceptTriggerCandidates(string $groupId): array
    {
        $minTendered = (float) config('consensus.concept_min_tendered_pct', 40);
        if ($this->totalTenderedStakePct($groupId) < $minTendered) return [];

        $unresolvedQuestionIds = $this->questionsForBasket($groupId, 'DB')
            ->pluck('id')
            ->reject(fn($qid) => DB::table('group_consensus')->where('group_id', $groupId)->where('question_id', $qid)->where('status', 'resolved')->exists())
            ->values();
        if ($unresolvedQuestionIds->isEmpty()) return [];

        $members = DB::table('group_members')->where('group_id', $groupId)->where('status', 'active')->get();
        if ($members->count() < 2) return [];

        $candidates = [];

        $base = $this->alignedSubgroup($groupId, $unresolvedQuestionIds->all(), $members);
        if ($base) $candidates[] = $base + ['concept' => 'i', 'excluded_question_id' => null, 'excluded_member_id' => null];

        foreach ($unresolvedQuestionIds as $qid) {
            $remainingQs = $unresolvedQuestionIds->reject(fn($x) => $x === $qid)->values()->all();
            if (empty($remainingQs)) continue;
            $c = $this->alignedSubgroup($groupId, $remainingQs, $members);
            if ($c) $candidates[] = $c + ['concept' => 'ii', 'excluded_question_id' => $qid, 'excluded_member_id' => null];
        }

        foreach ($members as $dropMember) {
            $remainingMembers = $members->reject(fn($m) => $m->id === $dropMember->id);
            if ($remainingMembers->isEmpty()) continue;
            $c = $this->alignedSubgroup($groupId, $unresolvedQuestionIds->all(), $remainingMembers);
            if ($c) $candidates[] = $c + ['concept' => 'ii', 'excluded_question_id' => null, 'excluded_member_id' => $dropMember->id];
        }

        // Drop-one-question-AND-one-member together, per the owner's own "yes to 1 question
        // and 1 member combination also" -- every question paired with every member, not a
        // further wider search.
        foreach ($unresolvedQuestionIds as $qid) {
            $remainingQs = $unresolvedQuestionIds->reject(fn($x) => $x === $qid)->values()->all();
            if (empty($remainingQs)) continue;
            foreach ($members as $dropMember) {
                $remainingMembers = $members->reject(fn($m) => $m->id === $dropMember->id);
                if ($remainingMembers->isEmpty()) continue;
                $c = $this->alignedSubgroup($groupId, $remainingQs, $remainingMembers);
                if ($c) $candidates[] = $c + ['concept' => 'ii', 'excluded_question_id' => $qid, 'excluded_member_id' => $dropMember->id];
            }
        }

        return $candidates;
    }

    /**
     * Within $members, the largest bloc that casts the SAME option on EVERY one of
     * $questionIds (their latest current vote) -- i.e. mutually aligned across the whole
     * considered set, not just one question. Null unless that bloc's combined stake (as a
     * % of the group's real, full active total -- never the reduced one) clears the aligned
     * floor and is under 100% (a fully-aligned bloc has nothing left to invite).
     */
    private function alignedSubgroup(string $groupId, array $questionIds, $members): ?array
    {
        $alignedFloor = (float) config('consensus.concept_aligned_pct', 60);

        $positions = [];
        foreach ($questionIds as $qid) {
            foreach ($this->latestVotes($groupId, $qid) as $v) {
                $positions[$v->member_id][$qid] = $v->option_id;
            }
        }

        $fullyVoted = $members->filter(fn($m) => isset($positions[$m->id]) && count($positions[$m->id]) === count($questionIds));
        if ($fullyVoted->isEmpty()) return null;

        $buckets = [];
        foreach ($fullyVoted as $m) {
            $key = implode('|', array_map(fn($qid) => $positions[$m->id][$qid], $questionIds));
            $buckets[$key][] = $m;
        }

        $groupTotal = DB::table('group_members')->where('group_id', $groupId)->where('status', 'active')->sum('stake_pct') ?: 1;

        $best = null;
        foreach ($buckets as $bucketMembers) {
            $stake = array_sum(array_map(fn($m) => $m->stake_pct, $bucketMembers));
            $pct = round(($stake / $groupTotal) * 100, 2);
            if ($pct >= $alignedFloor && $pct < 100 && (!$best || $pct > $best['combined_stake_pct'])) {
                $best = ['member_ids' => array_map(fn($m) => $m->id, $bucketMembers), 'combined_stake_pct' => $pct];
            }
        }
        return $best;
    }
}
