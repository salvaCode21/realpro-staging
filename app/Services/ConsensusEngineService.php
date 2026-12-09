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

    /**
     * 26 Nov 2026 -- kr_texts rows carry real per-question (and sometimes per-option)
     * targeting (KrTextsSeeder.php seeds e.g. a GOAL-A text specific to DB3 option 'e',
     * separate general GOAL-A texts for DB1/DB2) -- but every call site was selecting by
     * goal_code alone, ignoring question_id/option_code entirely, so a member always got
     * whichever row happened to be first for that goal_code regardless of which question
     * they were actually voting on. Fixed here, once, shared by every caller: most specific
     * match first (same goal_code + question_id + option_code), then question-general
     * (option_code IS NULL). No further fallback -- see the comment inside the method for
     * why a looser one was tried and reverted. A question with no dedicated row for this
     * goal_code (DB4/DB5, MH, MI -- none of those have any seeded kr_texts at all) correctly
     * gets nothing rather than another question's mismatched text.
     */
    public function selectKrText(string $goalCode, string $questionId, ?string $optionCode): ?object
    {
        if ($optionCode) {
            $exact = DB::table('kr_texts')->where('goal_code', $goalCode)
                ->where('question_id', $questionId)->where('option_code', $optionCode)
                ->where('is_active', true)->first();
            if ($exact) return $exact;
        }

        // 26 Nov 2026 -- a 3rd tier (any row for this goal_code, any question) was tried and
        // reverted: confirmed live that every seeded kr_texts row hardcodes question-specific
        // detail directly in its prose (e.g. "(c) LLP-SPV", "DB1 consensus") rather than only
        // via placeholders, so reusing a DB1-written row for a DB2 voter sent a message that
        // named the wrong question/option outright -- actively wrong, not just generic. There
        // is no safe generic fallback in this seed data. Returning null here means the caller
        // correctly skips (no goal_assignment row written) rather than send mismatched content
        // -- honest "nothing written yet for this question" beats a wrong answer.
        return DB::table('kr_texts')->where('goal_code', $goalCode)
            ->where('question_id', $questionId)->whereNull('option_code')
            ->where('is_active', true)->first();
    }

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
     * 27 Nov 2026 -- the single canonical "has every applicable question in this basket
     * resolved" check. Extracted here because FireValuationQ::handle() had its own, separate
     * copy hardcoded to DB2/DB3 specifically -- stale since the 24 Nov restoration made the
     * real DB basket 5 questions (DB1-DB5), found while auditing for exactly this class of bug
     * (owner's own direct correction: "why are you doing with 3 db still. do for 5 db").
     * StakeFillController::allQuestionsResolved() now delegates here too, so there is exactly
     * one copy of this logic, not two that can silently drift apart again.
     */
    public function allQuestionsResolved(string $groupId, string $basket = 'DB'): bool
    {
        $questionIds = $this->questionsForBasket($groupId, $basket)->pluck('id');
        if ($questionIds->isEmpty()) return false;

        $resolvedCount = DB::table('group_consensus')->where('group_id', $groupId)
            ->whereIn('question_id', $questionIds)->where('status', 'resolved')->count();
        return $resolvedCount === $questionIds->count();
    }

    /**
     * 9 Dec 2026 -- owner correction: MH/MI are never blockers to DB consensus, and MI
     * must open right after the very first round of voting, not gated behind partial DB/MH
     * resolution. Retires the old V15-workbook "precipitation trigger" (>=4/5 DB cleared
     * AND >=6/8 MH at threshold). MI now unlocks the moment every active member has cast a
     * round-1 vote on every DB-basket question -- the same "all members voted" signal that
     * already drives the Pol.is reveal / GOAL-engine firing in VoteController::store().
     */
    public function miIsUnlocked(string $groupId): bool
    {
        $dbQuestionIds = $this->questionsForBasket($groupId, 'DB')->pluck('id');
        if ($dbQuestionIds->isEmpty()) return false;

        $totalMembers = DB::table('group_members')->where('group_id', $groupId)->where('status', 'active')->count();
        if ($totalMembers === 0) return false;

        return $dbQuestionIds->every(fn($qid) => DB::table('votes')
            ->where('group_id', $groupId)->where('question_id', $qid)
            ->where('round', 1)->where('is_current', true)
            ->distinct('member_id')->count('member_id') >= $totalMembers);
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
        $hasIndeterminateVote = false;
        $indeterminateVoterLabels = [];
        foreach ($votes as $v) {
            $member = $members->firstWhere('id', $v->member_id);
            if (!$member) continue;
            $weightedByOption[$v->option_id] = ($weightedByOption[$v->option_id] ?? 0) + $member->stake_pct;
            $opt = $options->firstWhere('id', $v->option_id);
            if ($opt && !$opt->is_anchor) {
                // 27 Nov 2026 -- 'label' added: File 1's own "Blocking / Outlier Buyer(s)"
                // column (sheet 5, H) names every non-anchor voter by label; recommendedAction()
                // now reproduces that list directly instead of a generic headcount.
                $nonAnchorVoters[] = ['member_id' => $member->id, 'label' => $member->anonymous_label, 'stake_pct' => $member->stake_pct, 'deviance' => $opt->deviance_score, 'option_id' => $opt->id];
            }
            // 27 Nov 2026 -- owner's correction, citing File 1's "3 — Pivot & KR Engine" row 3
            // (DB-1) precisely: a question with any current vote on an is_indeterminate option
            // (e.g. "Any other"/"Cannot say") gets its own distinct "INDETERMINATE" status/
            // "CLARIFICATION NEEDED" broadcast -- a real, different condition from ordinary
            // non-anchor disagreement, not "no condition exists".
            if ($opt && $opt->is_indeterminate) {
                $hasIndeterminateVote = true;
                $indeterminateVoterLabels[] = $member->anonymous_label;
            }
        }

        $anchorStake = $anchorOption ? ($weightedByOption[$anchorOption->id] ?? 0) : 0;
        arsort($weightedByOption);
        $majorityOptionId = array_key_first($weightedByOption) ?: null;
        $majorityStake = $majorityOptionId ? $weightedByOption[$majorityOptionId] : 0;

        // 27 Nov 2026 -- real bug, caught live while testing File 2's own DB3-Broadcast tie
        // scenario (b=45%, e=45%): arsort() on EQUAL stakes keeps PHP's insertion order, which
        // happened to put the anchor option first -- so majority_option_id silently resolved to
        // the anchor, majority_is_anchor read true, and driverDecision() short-circuited to
        // ANCHOR_PUSH before ever checking for a tie, even though two options were genuinely
        // tied at the top. is_tie_at_top checks the SECOND-highest value explicitly, independent
        // of which option arsort happened to put first, so a tie is a tie regardless of whether
        // the anchor is one of the tied options.
        $sortedValues = array_values($weightedByOption);
        $isTieAtTop = count($sortedValues) >= 2 && abs($sortedValues[0] - $sortedValues[1]) < 0.01 && $sortedValues[0] > 0;

        $posDevStake = array_sum(array_map(fn($v) => $v['deviance'] > 0 ? $v['stake_pct'] : 0, $nonAnchorVoters));
        $negDevStake = array_sum(array_map(fn($v) => $v['deviance'] < 0 ? $v['stake_pct'] : 0, $nonAnchorVoters));

        return [
            'total_stake' => $totalStake,
            'anchor_option' => $anchorOption,
            'anchor_pct' => round(($anchorStake / $totalStake) * 100, 2),
            'majority_option_id' => $majorityOptionId,
            'majority_pct' => round(($majorityStake / $totalStake) * 100, 2),
            'majority_is_anchor' => $anchorOption && $majorityOptionId === $anchorOption->id && !$isTieAtTop,
            'is_tie_at_top' => $isTieAtTop,
            'non_anchor_voters' => $nonAnchorVoters,
            'pos_dev_pct' => round(($posDevStake / $totalStake) * 100, 2),
            'neg_dev_pct' => round(($negDevStake / $totalStake) * 100, 2),
            'weighted_by_option' => $weightedByOption,
            'has_indeterminate_vote' => $hasIndeterminateVote,
            'indeterminate_voter_labels' => $indeterminateVoterLabels,
        ];
    }

    /**
     * 27 Nov 2026 -- the real, distinct "CLARIFICATION NEEDED" broadcast from File 1's own
     * L-column text (sheet "3 — Pivot & KR Engine"), verbatim structure: sent ONCE to the whole
     * group (never per-voter -- that would duplicate it for every indeterminate voter), separate
     * from the indeterminate voter's own ordinary GOAL-B "reconsider or DB-block" message, which
     * still fires unchanged alongside this.
     */
    public function clarificationNeededMessage(object $question, ?object $anchorOption): string
    {
        return "CLARIFICATION NEEDED — '{$question->label}': One or more buyers gave an indeterminate answer "
            . "(e.g. an 'unspecified'/'cannot say'-type option). This is not treated as non-alignment — it is an "
            . "information gap. The question cannot advance until all buyers have stated a definitive position. "
            . "Anchor position for reference: '" . ($anchorOption?->display_name ?? '') . "'. "
            . "Platform will share factual context to assist the decision.";
    }

    /**
     * 27 Nov 2026 -- universal GOAL-B comparison generator, owner's own correction on the xlsx
     * audit: "generate case coding and responses... Universal coding so that for any voting the
     * KR responses are generated", not a one-off transcription of one worked example. Reads each
     * option's own options.comparison_points (a {dimension, point} array -- same shape for every
     * option on every question, populated via migration 2026_11_27_000003 for DB1-3 so far),
     * pairs the voter's option's points against the anchor's points on matching dimension names.
     * Any dimension present on only one side still renders, with the other column marked "--".
     * Falls back to the plain whole-description comparison (the pre-27-Nov-correction format)
     * when NEITHER option has comparison_points yet, so nothing breaks for a not-yet-populated
     * question -- this is the one and only place that fallback decision is made, so GOAL-B in
     * both FireGoalEngine.php and ConsensusTimelineService.php can call this one method and stay
     * identical.
     */
    public function comparisonTable(object $voterOption, object $anchorOption): string
    {
        $voterPoints = json_decode($voterOption->comparison_points ?? 'null', true) ?: [];
        $anchorPoints = json_decode($anchorOption->comparison_points ?? 'null', true) ?: [];

        if (empty($voterPoints) && empty($anchorPoints)) {
            return "SIDE-BY-SIDE COMPARISON:\n"
                . "COLUMN 1 -- Your current choice ({$voterOption->display_name}): {$voterOption->description}\n"
                . "COLUMN 2 -- Group anchor ({$anchorOption->display_name}): {$anchorOption->description}";
        }

        $dimensions = [];
        foreach ($voterPoints as $p) $dimensions[$p['dimension']] = true;
        foreach ($anchorPoints as $p) $dimensions[$p['dimension']] = true;

        $voterByDim = collect($voterPoints)->keyBy('dimension');
        $anchorByDim = collect($anchorPoints)->keyBy('dimension');

        $lines = ["SIDE-BY-SIDE COMPARISON ({$voterOption->display_name} vs anchor {$anchorOption->display_name}):"];
        foreach (array_keys($dimensions) as $dim) {
            $lines[] = "\n[{$dim}]";
            $lines[] = "COLUMN 1 (your choice): " . ($voterByDim[$dim]['point'] ?? '--');
            $lines[] = "COLUMN 2 (anchor): " . ($anchorByDim[$dim]['point'] ?? '--');
        }
        return implode("\n", $lines);
    }

    /**
     * 27 Nov 2026 -- owner's correction on the xlsx audit: File 1's "Buyer Profile" sheet (a
     * per-buyer, cross-question anchor-alignment % + a "Divergence Alert" when it's low) is a
     * real admin dashboard feature to build with generic coding, not something to leave as "not
     * built, fine as-is". Computed live from real votes/options across every DB+MH+MI question
     * the group can see -- never cached, never per-question-hardcoded. The 40% alert threshold
     * matches this app's own existing convention for "meaningful" alignment (same number
     * FireGoalEngine.php already uses for majority_pct).
     */
    public function buyerAlignmentProfile(string $groupId): array
    {
        $members = DB::table('group_members')->where('group_id', $groupId)->where('status', 'active')->get();
        $questions = collect(self::BASKETS)->flatMap(fn($basket) => $this->questionsForBasket($groupId, $basket));

        return $members->map(function ($member) use ($questions, $groupId) {
            $votedCount = 0;
            $anchorCount = 0;
            foreach ($questions as $question) {
                $vote = DB::table('votes')
                    ->where('group_id', $groupId)->where('member_id', $member->id)
                    ->where('question_id', $question->id)->where('is_current', true)
                    ->orderByDesc('round')->first();
                if (!$vote) continue;
                $votedCount++;
                $option = DB::table('options')->where('id', $vote->option_id)->first();
                if ($option?->is_anchor) $anchorCount++;
            }
            $alignmentPct = $votedCount > 0 ? round(($anchorCount / $votedCount) * 100, 1) : null;
            return [
                'member_id' => $member->id,
                'label' => $member->anonymous_label,
                'stake_pct' => $member->stake_pct,
                'questions_voted' => $votedCount,
                'questions_at_anchor' => $anchorCount,
                'alignment_pct' => $alignmentPct,
                'divergence_alert' => $alignmentPct !== null && $alignmentPct < 40,
            ];
        })->values()->all();
    }

    /**
     * 27 Nov 2026 -- File 1's own Column H ("Consensus Status") / R column, re-derived exactly
     * from its real worked data (every DB-1..5/MH-1..8/MI-1..10 row cross-checked, not guessed):
     * INDETERMINATE takes priority over everything else; a DB-basket (100%-threshold) question
     * that isn't resolved and has no indeterminate vote is always DEAL-BLOCKED (any single
     * non-anchor voter blocks it); a non-DB question below its own threshold splits on whether
     * the ANCHOR ITSELF still clears 50% of voted stake (KR ACTIVE) or not (DIVERGENT) -- this
     * split was confirmed against all 23 of the file's own rows, not assumed: MH-5/MI-1/MI-7 are
     * the only "KR ACTIVE" rows and all three have anchor_pct>=50; every other sub-threshold row
     * has anchor_pct<50 and is "DIVERGENT", regardless of whether some OTHER option separately
     * clears 50% (Pivot Type, see pivotStatus() below -- a different, independent flag).
     */
    public function consensusStatus(array $tally, object $question): string
    {
        if ($tally['has_indeterminate_vote']) return 'INDETERMINATE';
        if ($tally['anchor_pct'] >= $question->consensus_threshold) return 'RESOLVED';
        if ($question->basket === 'DB') return 'DEAL-BLOCKED';
        return $tally['anchor_pct'] >= 50 ? 'KR ACTIVE' : 'DIVERGENT';
    }

    /**
     * 27 Nov 2026 -- File 1's own Column O ("Pivot Type") / Column Q ("Pivot Basis"), re-derived
     * exactly: "Vote-Stake Pivot" whenever SOME option (anchor or not) holds >=50% of currently
     * voted stake, naming that option; "No Clear Pivot" otherwise. Independent of consensusStatus
     * above -- a question can be DIVERGENT with a Vote-Stake Pivot (the majority sits at a
     * DIFFERENT option from anchor) or DIVERGENT with No Clear Pivot (scattered).
     */
    public function pivotStatus(array $tally): array
    {
        if ($tally['majority_pct'] >= 50 && $tally['majority_option_id']) {
            $opt = DB::table('options')->where('id', $tally['majority_option_id'])->first();
            return [
                'type' => 'Vote-Stake Pivot',
                'basis' => "Option ({$opt->code}) ({$opt->display_name}) holds {$tally['majority_pct']}% — highest stake from votes",
            ];
        }
        return ['type' => 'No Clear Pivot', 'basis' => 'No single option holds ≥50% stake — KR required before re-vote'];
    }

    /**
     * 27 Nov 2026 -- the real DEAL-BREAKER ALERT broadcast, File 1 sheet 3's own L-column text
     * for a DEAL-BLOCKED DB question (verbatim structure), sent ONCE to the whole group per
     * firing -- separate from each non-anchor voter's own individual GOAL-B message.
     */
    public function dealBreakerAlertMessage(object $question, ?object $anchorOption): string
    {
        return "DEAL-BREAKER ALERT — '{$question->label}': One or more buyers are not on the anchor position. "
            . "Deal-breaker questions require 100% alignment. Required position: '" . ($anchorOption?->display_name ?? '') . "'. "
            . "Basis: " . ($anchorOption?->description ?? '') . " "
            . "Deal progression is paused. Non-aligned buyers are invited to review this factual information and "
            . "reconsider. If non-alignment persists, the platform will notify all buyers that this co-buy cannot proceed.";
    }

    /**
     * 27 Nov 2026 -- the real DIVERGENCE ALERT broadcast, File 1 sheet 3's own L-column text for
     * a DIVERGENT (anchor_pct<50, below threshold) MH/MI question, sent ONCE to the whole group
     * per firing.
     */
    public function divergenceAlertMessage(object $question, array $tally, ?object $anchorOption): string
    {
        return "DIVERGENCE ALERT — '{$question->label}': Your group's anchor stake is {$tally['anchor_pct']}%, "
            . "below the {$question->consensus_threshold}% threshold. Anchor position: '" . ($anchorOption?->display_name ?? '') . "'. "
            . "Basis: " . ($anchorOption?->description ?? '') . " "
            . "If this divergence persists after KR, the platform will initiate a stake rebalancing or pool expansion "
            . "review. This is a factual process notice, not a recommendation.";
    }

    /**
     * 27 Nov 2026 -- File 1's own K12/L12-style text for a KR-ACTIVE (anchor_pct>=50 but still
     * below threshold) MH/MI question: a calmer, non-urgent "factual comparison, all options
     * remain available" notice -- distinct from DIVERGENCE ALERT's stake-rebalancing escalation
     * framing, confirmed against the file's own wording difference between these two statuses.
     */
    public function factualComparisonNoticeMessage(object $question, ?object $anchorOption): string
    {
        return "Your group shows some divergence on '{$question->label}'. The platform presents a factual "
            . "comparison: Anchor option — '" . ($anchorOption?->display_name ?? '') . "': " . ($anchorOption?->description ?? '') . " "
            . "Non-anchor options carry risks or departures from market norms detailed in your own KR. "
            . "This is factual information only. All options remain available. Please review and re-vote.";
    }

    /**
     * 27 Nov 2026 -- File 1 sheet 5's own Column I ("KR Level"), re-derived exactly from every
     * row: INDETERMINATE->L1, KR ACTIVE->L2, DEAL-BLOCKED and DIVERGENT both->L3, RESOLVED->none.
     */
    public function krLevel(string $status): ?string
    {
        return match ($status) {
            'INDETERMINATE' => 'L1',
            'KR ACTIVE' => 'L2',
            'DEAL-BLOCKED', 'DIVERGENT' => 'L3',
            default => null,
        };
    }

    /**
     * 27 Nov 2026 -- owner's correction on the xlsx audit: File 1 sheet 5's own Column J ("Next
     * Action") text, re-derived exactly from every one of its 23 rows (not a sample): the literal
     * wording differs by status, and only INDETERMINATE/DEAL-BLOCKED name buyers in the action
     * text itself (DIVERGENT/KR ACTIVE's own J-column text never does, even though sheet 5's
     * separate H column -- "Blocking / Outlier Buyer(s)" -- always lists them; exposed here as
     * $tally['non_anchor_voters']'s own 'label' field, a separate value from this action string).
     * A member with NO vote at all is a distinct, even earlier condition than any of File 1's own
     * named statuses (its own worked example happens to have 100% turnout, so it never shows this
     * case) -- kept as its own first check.
     */
    public function recommendedAction(array $tally, object $question, int $totalActiveMembers, array $nonRespondentLabels): string
    {
        if (!empty($nonRespondentLabels)) {
            return 'Awaiting vote from: ' . implode(', ', $nonRespondentLabels);
        }
        $status = $this->consensusStatus($tally, $question);
        $blockingLabels = implode(', ', array_column($tally['non_anchor_voters'], 'label'));
        return match ($status) {
            'RESOLVED' => 'Resolved -- anchor threshold met.',
            'INDETERMINATE' => "Request definitive position from: {$blockingLabels}",
            'DEAL-BLOCKED' => "DB-Block notice · KR to: {$blockingLabels}",
            'KR ACTIVE' => 'Issue KR-L2 comparative analysis',
            'DIVERGENT' => 'Issue KR-L3 + flag for stake/pool review',
        };
    }

    /**
     * 27 Nov 2026 -- File 1 sheet 5's own SUMMARY row (A30:I30), re-derived as a real, generic
     * aggregate over every question in a group's DB+MH+MI baskets. The source row's own
     * "Aligned"/"Near" categories have zero example rows anywhere in the file (every one of its
     * 23 rows is INDETERMINATE/DEAL-BLOCKED/KR ACTIVE/DIVERGENT) -- "Aligned" is confidently
     * RESOLVED (the natural reading of the word, and the only status left unaccounted for), but
     * "Near" has no evidenced rule to derive and is left at 0 with that noted explicitly, rather
     * than inventing a threshold the source file never actually demonstrates.
     */
    public function statusSummary(string $groupId): array
    {
        $counts = ['Aligned' => 0, 'Near' => 0, 'KR Active' => 0, 'Divergent' => 0, 'Blocked' => 0, 'Indeterminate' => 0, 'Total' => 0];
        foreach (self::BASKETS as $basket) {
            foreach ($this->questionsForBasket($groupId, $basket) as $question) {
                if ($this->latestVotes($groupId, $question->id)->isEmpty()) continue;
                $counts['Total']++;
                match ($this->consensusStatus($this->tally($groupId, $question), $question)) {
                    'RESOLVED' => $counts['Aligned']++,
                    'KR ACTIVE' => $counts['KR Active']++,
                    'DIVERGENT' => $counts['Divergent']++,
                    'DEAL-BLOCKED' => $counts['Blocked']++,
                    'INDETERMINATE' => $counts['Indeterminate']++,
                };
            }
        }
        return $counts;
    }

    /**
     * 28 Nov 2026 -- owner's own spec, built from File 5's own request for a real round-to-
     * round movement matrix. One row per active-or-ever-voted member, one column per round
     * this question has actually seen a vote at, each cell carrying the member's option/
     * deviance for that round PLUS their own stake_pct as it stood at that round's own
     * timestamp (reconstructed from vote_history -- stake_pct itself is only ever stored as
     * the member's CURRENT value, never a per-round snapshot, so a stake change via
     * StakeFillController/an Exit absorption/a Form-Your-own-Group pledge all show up here
     * correctly as a change between columns, not just in the member's current row).
     *
     * Color is a pure function of deviance relative to this question's own anchor: anchor =
     * sea blue; positive deviance scales from a light to a deep green as it climbs toward the
     * highest positive deviance this app's real data ever uses (+4, DB2's self-ownership
     * option); negative deviance scales from light to deep red toward the lowest real value
     * (-3). A dev=0 non-anchor option (a genuinely neutral/indeterminate answer) gets a plain
     * neutral grey -- it is neither a positive nor a negative position.
     */
    public function memberVoteMatrix(string $groupId, string $questionId): array
    {
        $question = DB::table('db_questions')->where('id', $questionId)->first();
        if (!$question) return ['rounds' => [], 'rows' => []];

        $votes = DB::table('votes')->where('group_id', $groupId)->where('question_id', $questionId)
            ->orderBy('round')->get();
        $rounds = $votes->pluck('round')->unique()->sort()->values()->all();

        $memberIds = $votes->pluck('member_id')->unique();
        $members = DB::table('group_members')->whereIn('id', $memberIds)->orderBy('joined_at')->get();

        $rows = [];
        foreach ($members as $member) {
            $cells = [];
            foreach ($rounds as $round) {
                $v = $votes->first(fn ($x) => $x->member_id === $member->id && $x->round === $round);
                if (!$v) { $cells[(string) $round] = null; continue; }
                $option = DB::table('options')->where('id', $v->option_id)->first();
                $dev = $option->deviance_score ?? 0;
                $cells[(string) $round] = [
                    'option_code' => $option?->code,
                    'option_name' => $option?->display_name,
                    'deviance_score' => $dev,
                    'is_anchor' => (bool) ($option?->is_anchor),
                    'color' => $this->deviationColor($dev, (bool) ($option?->is_anchor)),
                    'stake_pct_at_round' => $this->stakePctAtTime($groupId, $member->id, $v->created_at),
                ];
            }
            $rows[] = [
                'member_id' => $member->id,
                'label' => $member->anonymous_label,
                'current_stake_pct' => $member->stake_pct,
                'cells' => $cells,
            ];
        }

        return ['rounds' => $rounds, 'rows' => $rows];
    }

    /** Sea blue for the anchor; green scaling toward +4, red scaling toward -3, grey at 0. */
    private function deviationColor(int $dev, bool $isAnchor): string
    {
        if ($isAnchor) return '#2E86C1';
        if ($dev === 0) return '#6B7280';
        if ($dev > 0) {
            $intensity = min(abs($dev) / 4, 1.0);
            return $this->hslToHex(140, 55, round(75 - $intensity * 45));
        }
        $intensity = min(abs($dev) / 3, 1.0);
        return $this->hslToHex(0, 65, round(75 - $intensity * 45));
    }

    private function hslToHex(int $h, int $s, int $l): string
    {
        $s /= 100; $l /= 100;
        $c = (1 - abs(2 * $l - 1)) * $s;
        $x = $c * (1 - abs(fmod($h / 60, 2) - 1));
        $m = $l - $c / 2;
        [$r, $g, $b] = match (true) {
            $h < 60 => [$c, $x, 0],
            $h < 120 => [$x, $c, 0],
            $h < 180 => [0, $c, $x],
            $h < 240 => [0, $x, $c],
            $h < 300 => [$x, 0, $c],
            default => [$c, 0, $x],
        };
        $toHex = fn ($v) => str_pad(dechex((int) round(($v + $m) * 255)), 2, '0', STR_PAD_LEFT);
        return '#' . $toHex($r) . $toHex($g) . $toHex($b);
    }

    /**
     * Reconstructs a member's stake_pct as it stood at a given timestamp, from vote_history's
     * own stake_initial/stake_change rows -- group_members.stake_pct itself only ever holds the
     * CURRENT value. Falls back to the current value (never fabricated) if no stake_initial
     * row exists for this member (a pre-vote_history-era member) or the timestamp predates it.
     */
    private function stakePctAtTime(string $groupId, string $memberId, $timestamp): float
    {
        $lastChange = DB::table('vote_history')
            ->where('group_id', $groupId)->where('member_id', $memberId)
            ->where('response_type', 'stake_change')->where('recorded_at', '<=', $timestamp)
            ->orderByDesc('recorded_at')->first();
        if ($lastChange && str_contains((string) $lastChange->response_value, '->')) {
            return (float) trim(explode('->', $lastChange->response_value)[1]);
        }

        $initial = DB::table('vote_history')
            ->where('group_id', $groupId)->where('member_id', $memberId)
            ->where('response_type', 'stake_initial')->orderBy('recorded_at')->first();
        if ($initial && $initial->recorded_at <= $timestamp) {
            return (float) $initial->response_value;
        }

        return (float) (DB::table('group_members')->where('id', $memberId)->value('stake_pct') ?? 0);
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
     * 27 Nov 2026 -- File 1's own D3/E3 header note, re-examined: it asks for every option to be
     * classified relative to anchor as "Anchor / next negative / more negative / most negative /
     * next positive / more positive / most positive", with colour -- first audited as "not
     * generic app logic, UI-only, not built" because of the colour-swatch framing, but the
     * CLASSIFICATION ITSELF is genuine, generic, derivable logic (the real axis is just distance
     * in options.deviance_score from the anchor's own score), independent of any UI colour. Built
     * here so a future UI only needs to map these 7 tiers to colours, not re-derive the logic.
     */
    public function optionTierRelativeToAnchor(object $option, object $anchorOption): string
    {
        if ($option->is_anchor) return 'anchor';
        $diff = $option->deviance_score - $anchorOption->deviance_score;
        if ($diff > 0) {
            // an option scoring ABOVE anchor (e.g. DB2's 100%-self-ownership at +4 vs anchor +3)
            return $diff <= 1 ? 'next_positive' : ($diff <= 2 ? 'more_positive' : 'most_positive');
        }
        $dist = abs($diff);
        return $dist <= 1 ? 'next_negative' : ($dist <= 3 ? 'more_negative' : 'most_negative');
    }

    /**
     * The per-question strategy classifier (V15's "R1 Driver Decision" / V6's "Pivot Type"):
     * VECTOR_ATTACK, PIVOT_TO_MASS, ANCHOR_PUSH, MAJORITY_PUSH, or TIE_BROADCAST.
     */
    public function driverDecision(array $t): array
    {
        if (empty($t['non_anchor_voters'])) return ['driver' => null, 'mass_position' => null];

        // 27 Nov 2026 -- tie check now runs FIRST, using tally()'s own is_tie_at_top (fixed the
        // same day -- see that method's own comment): a genuine tie must be reported as a tie
        // even when the anchor happens to be one of the two tied options, not swallowed into
        // ANCHOR_PUSH just because majority_option_id resolved to the anchor by insertion order.
        if (!empty($t['is_tie_at_top'])) {
            return ['driver' => 'TIE_BROADCAST', 'mass_position' => 'Tie — broadcast for new stake + push toward anchor'];
        }

        // 27 Nov 2026 -- re-ordered, confirmed against File 4's own real worked numbers (the
        // single most authoritative source file -- the live 5/6-question basket was restored
        // directly from it): a dominant negative-deviance bloc (neg_dev_pct >= pos_dev_pct)
        // demands individual vector-attack treatment even when the anchor already holds
        // outright majority stake -- the OLD order checked majority_is_anchor/gap>30 first and
        // would have wrongly reached ANCHOR_PUSH/MAJORITY_PUSH instead. Verified against every
        // one of the file's own 13 real DB1-5/MH1-8 R1 rows with zero counter-examples (e.g.
        // DB-1: anchor 53% majority, neg-dev 30% >= pos-dev 17% -> real answer VECTOR_ATTACK,
        // not ANCHOR_PUSH; MH-1: anchor 17%, majority-gap 36%>30 under the old order would have
        // given MAJORITY_PUSH, but neg-dev 68% >= pos-dev 15% -> real answer is VECTOR_ATTACK).
        // The `&& neg_dev_pct > 0` guard is new and defensive, not drawn from a real file
        // example: without it, a group where every non-anchor voter sits at exactly Neutral
        // (both pos_dev_pct and neg_dev_pct computing to 0) would tie 0>=0 and nonsensically
        // report "Mass: Negative (0%)".
        if ($t['neg_dev_pct'] >= $t['pos_dev_pct'] && $t['neg_dev_pct'] > 0) {
            return ['driver' => 'VECTOR_ATTACK', 'mass_position' => "Mass: Negative ({$t['neg_dev_pct']}%)"];
        }

        if ($t['majority_is_anchor']) {
            // A second, independently-confirmed real distinction found while re-checking this
            // reordering against every file row: a sufficiently large single positive-
            // deviance bloc (>30%, the same threshold already used below for MAJORITY_PUSH)
            // still earns its own targeted PIVOT_TO_MASS message even when the anchor already
            // holds majority -- confirmed by 3 real rows with an identical shape (anchor
            // majority, neg_dev=0, pos_dev>0) that cleanly split on this exact line: DB-5
            // (pos_dev 20%) and MH-6 (pos_dev 20%) both real ANCHOR_PUSH; MH-5 (pos_dev 32%)
            // real PIVOT_TO_MASS.
            if ($t['pos_dev_pct'] > 30) {
                return ['driver' => 'PIVOT_TO_MASS', 'mass_position' => "Mass: Positive ({$t['pos_dev_pct']}%)"];
            }
            $mass = $t['pos_dev_pct'] >= $t['neg_dev_pct']
                ? "Mass: Positive ({$t['pos_dev_pct']}%)" : "Mass: Negative ({$t['neg_dev_pct']}%)";
            return ['driver' => 'ANCHOR_PUSH', 'mass_position' => $mass];
        }

        $gap = $t['majority_pct'] - $t['anchor_pct'];
        if ($gap > 30) {
            return ['driver' => 'MAJORITY_PUSH', 'mass_position' => "Majority leads anchor by {$gap}% — social proof of majority is the primary lever"];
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
     * 27 Nov 2026 -- Rule 2 ("Low Voting Scenario"), File 2's own "BATNA Engine — Rules" sheet:
     * "Total voted weight < 65-70% of full group size AND remaining gap between top two
     * options <= 20% -> Do NOT trigger BATNA immediately. Broadcast... after 15 days of no
     * movement." group_members.stake_pct never exceeds 100% by construction, so
     * groups.total_stake_allocated is the real, generic proxy for "how much of the group has
     * actually been filled" -- not a per-question turnout count. The "gap<=20%" qualifier is
     * evaluated across every open DB question for the group: only worth holding for if AT
     * LEAST ONE question is genuinely close to resolving (no sense delaying BATNA on a group
     * that's both unfilled AND nowhere near consensus on anything).
     */
    public function lowVotingScenario(string $groupId): bool
    {
        $group = DB::table('groups')->where('id', $groupId)->first();
        if (!$group || (float) $group->total_stake_allocated >= config('consensus.low_voting_threshold_pct', 65)) {
            return false;
        }
        $gapCeiling = config('consensus.low_voting_gap_pct', 20);
        foreach ($this->questionsForBasket($groupId, 'DB') as $question) {
            if ($this->latestVotes($groupId, $question->id)->isEmpty()) continue;
            $t = $this->tally($groupId, $question);
            $gap = abs($t['majority_pct'] - $t['anchor_pct']);
            if ($gap <= $gapCeiling) return true;
        }
        return false;
    }

    /**
     * 27 Nov 2026 -- File 2's own "SP-01" special-operative rule (BATNA_Complete_Package_2.xlsx,
     * "BATNA Engine — Rules" sheet): the New Group Box is a real 3-way choice -- (A) seek 100%
     * individual ownership, (B) invite co-buyers from your own network, or (C) ask admin to
     * register/match co-buyers for you -- not the 2-way (create new group / stay here) version
     * previously built. Shared by FireGoalEngine.php (KR1), ConsensusTimelineService's own KR2
     * mirror, and its BATNA reinforcement, so the 3 call sites can never drift apart.
     */
    public function selfOwnershipNewGroupMessage(): string
    {
        return "NEW GROUP OFFER — you voted 100% self-ownership on Ownership Structure.\n\n"
            . "The platform does not wait passively — four real pathways are offered immediately:\n"
            . "(A) Seek 100% individual ownership — the platform assists with property sourcing for full individual ownership, no group required.\n"
            . "(B) Invite your own co-buyers — bring co-buyers from your own network into a new group. You approve every member; no unknown persons.\n"
            . "(C) Ask admin to register/match co-buyers — tell admin your preferred co-buyer profile and the platform matches and registers a new group for you.\n"
            . "(D) Exit this group entirely — cash out your current stake in THIS group through the real Exit Your Investment process, reachable from this group's own Home page via \"Request to Exit\". Your stake gets a real buyer and a real settlement; it does not simply vanish.\n\n"
            . "Your new group starts fresh with its own consensus questions and voting rounds. Both this group and your new one run in parallel — you lose nothing by being on both.\n\n"
            . "If you wish to remain in THIS group instead: the group's chosen structure ring-fences your share — your management rights stay proportional to your stake; other partners cannot override your decisions within your own ownership percentage.\n\n"
            . "Platform participation is never closed — you can dissolve a new group and rejoin this one at any time, stake permitting. Please respond: which pathway do you choose — (A), (B), (C), (D), or remain?";
    }

    /** The real Rule 2 broadcast text, File 2's own wording. */
    public function lowVotingBroadcastMessage(): string
    {
        return "More buyers are yet to join this group. Additional members joining may shift the consensus "
            . "direction. We invite you to review your vote in light of potential new joiners.\n\n"
            . "Current members: if you know anyone who may be interested in joining this co-buy group, please "
            . "share the platform invitation. Existing members who hold less than their maximum stake: if you "
            . "would like to increase your % participation, please contact the administrator.";
    }

    /**
     * 27 Nov 2026 -- Rule 1-E's tie-break broadcast (File 2's "DB3 Broadcast — 10% Buyer" sheet,
     * generalised to any question): when driverDecision() reports a TIE, invite new members or
     * an existing member's stake increase to break it, before/alongside BATNA pushing the
     * current voters toward anchor.
     */
    public function tieBreakBroadcastMessage(object $question, array $tally): string
    {
        return "The group's consensus on '{$question->label}' is currently at an exact tie "
            . "({$tally['anchor_pct']}% at the anchor, {$tally['majority_pct']}% at another option). "
            . "A new member joining, or an existing member increasing their stake, may break this tie and set "
            . "the group's direction. If the gap is not filled, the tie will be resolved through the BATNA "
            . "process with the current group as-is.";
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

        // 28 Nov 2026 -- owner's own instruction: a reserved member's freed stake shouldn't be
        // a dead end. Looked up once, used for every reserved member's own notice below.
        $propertyId = DB::table('groups')->where('id', $groupId)->value('property_id');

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

            // Links straight into Form Your own Group with this member's own pre-exclusion
            // stake and the SAME property pre-filled -- a convenience default (both fields
            // stay editable there), not a forced value. Posted to the group chat since that's
            // where every other reserve/exit notice in this app already goes.
            if ($propertyId) {
                $prefillUrl = "/form-group/new?property_id={$propertyId}&stake={$m->stake_pct}";
                DB::table('group_messages')->insert([
                    'id' => \Illuminate\Support\Str::uuid()->toString(),
                    'group_id' => $groupId,
                    'sender_user_id' => $m->user_id,
                    'sender_role' => 'admin',
                    'body' => "{$m->anonymous_label} has been moved to the Reserve List on one or more questions. Your {$m->stake_pct}% doesn't have to sit idle -- you can start your own group for this same property with a different set of co-owners: {$prefillUrl} (your stake is already pre-filled there, and you can still change it). You can also simply wait and re-join this group at any time, stake permitting.",
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);
            }
        }
        DB::table('groups')->where('id', $groupId)->update(['status' => 'stake_reconciliation', 'updated_at' => now()]);
    }

    /**
     * 27 Nov 2026 -- Reserve List Risk forecast, built from File 2's own "BATNA Status --
     * Current Group" sheet, Column J ("Reserve List Risk"): a live, read-only preview of
     * exactly what CheckMaqWindow's forced deadline-closure WOULD do to a question right now,
     * computed on demand so admin sees it as real-time information to act on (e.g. reach out
     * to a rigid member directly) well before the actual deadline forces anything. This is the
     * single source of truth for the math -- CheckMaqWindow itself calls this same method
     * rather than keeping a second, divergent copy, so the forecast can never drift from what
     * actually happens at the deadline.
     *
     * Returns null when MAQ hasn't fired for this question at all (nothing to forecast).
     * 'status' is one of: 'all_accepted' (every non-aligned voter already said MAQ-yes -- the
     * live per-response path in VoterController::evaluateMaq() would already have resolved
     * this, nothing left to force), 'would_reserve' (the rigid bloc, if the deadline hit right
     * now, would be reservable without breaching the pinned min_consensus_bloc_pct floor), or
     * 'blocked_by_floor' (the genuine stall case -- reserving the rigid bloc would leave too
     * little stake behind, so nobody would be forced and the group would be marked stalled).
     */
    public function maqRigidForecast(string $groupId, string $questionId): ?array
    {
        $group = DB::table('groups')->where('id', $groupId)->first();
        if (!$group) return null;

        $minBlocPct = (float) ($group->pinned_min_consensus_bloc_pct ?? config('consensus.min_consensus_bloc_pct', 50));
        $activeMembers = DB::table('group_members')->where('group_id', $groupId)->where('status', 'active')->get();
        $totalStake = $activeMembers->sum('stake_pct') ?: 1;

        $nonAlignedIds = DB::table('goal_assignments')
            ->where('group_id', $groupId)->where('question_id', $questionId)->where('round', 4)
            ->pluck('member_id');
        if ($nonAlignedIds->isEmpty()) return null; // MAQ never fired for this question

        $nonAligned = $activeMembers->whereIn('id', $nonAlignedIds);
        $aligned = $activeMembers->reject(fn($m) => $nonAlignedIds->contains($m->id));
        $alignedStake = $aligned->sum('stake_pct');

        $yesIds = DB::table('maq_responses')
            ->where('group_id', $groupId)->where('question_id', $questionId)->where('response', 'yes')
            ->whereIn('member_id', $nonAlignedIds)->pluck('member_id');
        $yesStake = $nonAligned->whereIn('id', $yesIds)->sum('stake_pct');
        $rigidIds = $nonAlignedIds->diff($yesIds);

        if ($rigidIds->isEmpty()) {
            return [
                'status' => 'all_accepted',
                'rigid_members' => [],
                'rigid_stake' => 0.0,
                'remaining_pct' => 100.0,
                'min_bloc_pct' => $minBlocPct,
                'would_resolve' => true,
                'achieved_pct_if_resolved' => round((($alignedStake + $yesStake) / $totalStake) * 100, 2),
                'blocked_by_floor' => false,
            ];
        }

        $rigidStake = $nonAligned->whereIn('id', $rigidIds)->sum('stake_pct');
        $remainingPct = round((($totalStake - $rigidStake) / $totalStake) * 100, 2);
        $blockedByFloor = $remainingPct < $minBlocPct;

        return [
            'status' => $blockedByFloor ? 'blocked_by_floor' : 'would_reserve',
            'rigid_members' => $nonAligned->whereIn('id', $rigidIds)->map(fn($m) => [
                'id' => $m->id, 'label' => $m->anonymous_label, 'stake_pct' => $m->stake_pct,
            ])->values()->all(),
            'rigid_stake' => $rigidStake,
            'remaining_pct' => $remainingPct,
            'min_bloc_pct' => $minBlocPct,
            'would_resolve' => !$blockedByFloor,
            'achieved_pct_if_resolved' => round((($alignedStake + $yesStake) / $totalStake) * 100, 2),
            'blocked_by_floor' => $blockedByFloor,
        ];
    }

    /** Every open DB question's Reserve List Risk forecast for one group, admin-dashboard-facing. */
    public function reserveListRiskForecast(string $groupId): array
    {
        $forecasts = [];
        $questions = $this->questionsForBasket($groupId, 'DB')
            ->reject(fn($q) => DB::table('group_consensus')->where('group_id', $groupId)->where('question_id', $q->id)->where('status', 'resolved')->exists());
        foreach ($questions as $question) {
            $forecast = $this->maqRigidForecast($groupId, $question->id);
            if ($forecast) {
                $forecast['question_id'] = $question->id;
                $forecast['question_code'] = $question->code;
                $forecast['question_label'] = $question->label;
                $forecasts[] = $forecast;
            }
        }
        return $forecasts;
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
