<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

// Rebuilt 26 Nov 2026. The previous version of this seeder was written for the pre-24-Nov-
// restoration 3-question scheme (DB1=Ownership Structure anchor 'c' LLP-SPV, DB2=Early Exit
// Mechanism, DB3=Distress Exit Mechanism) -- confirmed by live testing to be completely
// orphaned against the real, restored 5-question DB basket (DB1-DB5) plus MH (8) and MI (10):
// every stored option_code referenced a letter that doesn't exist on the current questions at
// all, so ConsensusEngineService::selectKrText() correctly found no match for almost every
// real case and sent nothing.
//
// This version generates every row DIRECTLY from database/data/restored_consensus_engine_data.php
// -- the same real question/option/deviance/rationale data FireGoalEngine itself reads -- so the
// two can never drift apart the way the old static seed did. No new facts/citations are
// invented: every message's substantive claim is the SAME real anchor rationale already given
// in that data file (e.g. DB1's "Full funding confirmation... Source: Industry co-buy
// agreements, India 2024-25"), just composed into the persuasive GOAL-code wording the engine
// already expects.
//
// Reachability is computed per question from its own real deviance distribution, not assumed
// uniform -- e.g. GOAL-G (near-anchor) only exists where a non-anchor option actually sits at
// deviance 2 (only DB1's 'iii' and DB2's 'ii' do, confirmed by reading every question's real
// options); GOAL-A only where a non-anchor, non-near-anchor, non-negative option exists (dev
// 0 or 1); GOAL-F (negative movement) only applies to the DB basket's own KR2 pass, never
// MH/MI (which never re-runs the A-G chain after round 1 -- confirmed in RecalculateConsensus,
// MH/MI get the Final Proposition instead). Writing a row for a goal_code a question can never
// actually reach would be wasted, slightly dishonest content -- skipped deliberately.
class KrTextsSeeder extends Seeder
{
    public function run(): void
    {
        $questionDefs = require database_path('data/restored_consensus_engine_data.php');
        $liveQuestions = DB::table('db_questions')->get()->keyBy('code');

        DB::table('kr_texts')->delete();
        $texts = [];

        foreach ($questionDefs as $def) {
            $live = $liveQuestions[$def['code']] ?? null;
            if (!$live) continue; // group-scoped/ad-hoc questions never appear in this global seed

            $texts = array_merge($texts, self::rowsFor($def, $live));
        }

        // GOAL-V (Valuation) -- unrelated to the DB/MH/MI restoration, already correctly
        // generic/content-accurate; kept as-is rather than touched without reason.
        if ($val = $liveQuestions['VAL'] ?? null) {
            $texts[] = self::row('V', $val->id, null, 'GOAL-V -- Valuation Question Guidance',
                "VALUATION QUESTION -- GOAL GUIDANCE\n[VOTER_NAME], the group is deciding how the property will be valued when any member exits or the group sells.\n\n"
                ."Current group VAL consensus: [CONSENSUS_PCT] | Threshold: 80%\n\nGroup votes: [GROUP_VOTES]\n\n"
                ."At your [STAKE_PCT] stake ([STAKE_INR]), the valuation method directly determines how much you receive if you exit.\n\n"
                ."Key consideration: a pre-agreed method avoids disputes at the worst possible time -- when someone needs to exit urgently.");
        }

        DB::table('kr_texts')->insert($texts);
        if ($this->command) $this->command->info('KR Texts seeded: ' . count($texts));
    }

    /**
     * 28 Nov 2026 -- extracted so a migration that needs to seed ONE question's worth of
     * kr_texts (e.g. restoring DB6 directly in a migrate-only production deploy, where
     * db:seed is never run) uses the exact same generation logic as a full reseed, rather than
     * a hand-written, driftable copy. Pure function: takes one question definition + its live
     * db_questions row, returns the row-data array (no DB write).
     */
    public static function rowsFor(array $def, object $live): array
    {
        $texts = [];

        $anchor = collect($def['options'])->firstWhere('code', $def['anchor_code']);
        if (!$anchor) return [];

        $nonAnchor = collect($def['options'])->reject(fn($o) => $o['code'] === $def['anchor_code']);

            // GOAL-D's own candidate: a non-anchor option at deviance -3 whose name reads as a
            // genuine "go it alone" self-ownership choice (confirmed real only on DB2's 'd') --
            // FireGoalEngine/ConsensusTimelineService already hardcode their own full D message
            // directly (not from kr_texts) and gate strictly on label==='Ownership Structure', so
            // nothing needs writing here for D at all; excluded from the A-G reachability below
            // the same way the live code excludes it (a `continue` before the chain runs).
            $isOwnershipStructure = $def['label'] === 'Ownership Structure';
            $selfOwnershipCode = $isOwnershipStructure
                ? (collect($def['options'])->firstWhere('name', '100% self-ownership')['code'] ?? null)
                : null;
            $chainOptions = $nonAnchor->reject(fn($o) => $selfOwnershipCode && $o['code'] === $selfOwnershipCode);

            $hasNearAnchor = $chainOptions->contains(fn($o) => $o['dev'] === 2);
            $hasMidPositive = $chainOptions->contains(fn($o) => in_array($o['dev'], [0, 1], true));
            $hasNegative = $chainOptions->contains(fn($o) => $o['dev'] < 0);

            $label = $def['label'];
            $threshold = $def['threshold'];

            // GOAL-E: reachable for every question (the voter is always either on or off anchor).
            $texts[] = self::row('E', $live->id, null, "GOAL-E -- Reinforce At Anchor -- {$def['code']}",
                "REINFORCE -- {$label}\n[VOTER_NAME], your position on {$label} is at the group anchor: {$anchor['name']}.\n\n"
                ."{$anchor['desc']}\n\nAt your [STAKE_PCT] stake ([STAKE_INR]), this remains the strongest basis for group consensus.\n\n"
                ."Current group {$label} consensus: [CONSENSUS_PCT] | Gap to {$threshold}%: [GAP_PCT]\n\nNo change required on {$label}.");

            if ($hasNearAnchor) {
                $texts[] = self::row('G', $live->id, null, "GOAL-G -- Near-Anchor Invitation -- {$def['code']}",
                    "NEAR-ANCHOR -- ONE STEP INVITATION -- {$label}\n[VOTER_NAME], your current choice ([VOTER_OPTION]) is one step from the group anchor on {$label}: {$anchor['name']}.\n\n"
                    ."{$anchor['desc']}\n\nAt your [STAKE_PCT] stake ([STAKE_INR]), moving to {$anchor['name']} closes the {$label} gap significantly.\n\n"
                    ."Current group {$label} consensus: [CONSENSUS_PCT] | Gap: [GAP_PCT]\n\nINVITE: {$anchor['name']} is one step away.");
            }

            if ($hasMidPositive) {
                $texts[] = self::row('A', $live->id, null, "GOAL-A -- Move to Anchor -- {$def['code']}",
                    "MOVE TO ANCHOR -- {$label}\n[VOTER_NAME], the group anchor for {$label} is {$anchor['name']}.\n\n"
                    ."{$anchor['desc']}\n\nCurrent group position: [GROUP_VOTES]\nWeighted consensus: [CONSENSUS_PCT] | Gap to {$threshold}%: [GAP_PCT]\n\n"
                    ."At your [STAKE_PCT] stake ([STAKE_INR]), moving to the anchor closes this gap.\n\nINVITE: Review {$anchor['name']} as your next position on {$label}.");
            }

            if ($hasNegative) {
                $texts[] = self::row('B', $live->id, null, "GOAL-B -- Advise Inefficiency -- {$def['code']}",
                    "ADVISE INEFFICIENCY -- {$label}\n[VOTER_NAME], your current choice ([VOTER_OPTION]) on {$label} is the group's furthest position from the anchor.\n\n"
                    ."The group anchor, {$anchor['name']}, is the designated reference because: {$anchor['desc']}\n\n"
                    ."At your [STAKE_PCT] stake ([STAKE_INR]), staying on this position widens the gap the whole group must close.\n\n"
                    ."INVITE: Reconsider {$anchor['name']} on {$label}.");
            }

            // GOAL-C is a group-level (scattered-votes) condition, reachable regardless of which
            // specific non-anchor option the voter holds -- written once, general, per question.
            $texts[] = self::row('C', $live->id, null, "GOAL-C -- Convergence Needed -- {$def['code']}",
                "CONVERGENCE NEEDED -- {$label}\n[VOTER_NAME], the group's votes on {$label} are currently scattered:\n[GROUP_VOTES]\n\n"
                ."Weighted consensus: [CONSENSUS_PCT] | Gap to {$threshold}%: [GAP_PCT]\n\nWith no clear majority yet, the group anchor remains {$anchor['name']}:\n\n"
                ."{$anchor['desc']}\n\nAt your [STAKE_PCT] stake ([STAKE_INR]), review {$anchor['name']} as your next position on {$label}.");

            // GOAL-F only ever fires from the DB basket's own KR2 pass (round>=2 check) --
            // confirmed dead for MH/MI, which never re-run the A-G chain after round 1.
            if ($def['basket'] === 'DB') {
                $texts[] = self::row('F', $live->id, null, "GOAL-F -- Negative Movement -- {$def['code']}",
                    "NEGATIVE MOVEMENT ALERT -- {$label}\n[VOTER_NAME], your latest vote on {$label} has moved AWAY from the group anchor compared to your earlier position.\n\n"
                    ."This widens the gap to consensus. Current group {$label} consensus: [CONSENSUS_PCT]\n\n"
                    ."The anchor remains {$anchor['name']}: {$anchor['desc']}");
            }

        return $texts;
    }

    public static function row(string $goalCode, string $questionId, ?string $optionCode, string $title, string $text): array
    {
        return [
            'id' => Str::uuid()->toString(),
            'goal_code' => $goalCode,
            'question_id' => $questionId,
            'option_code' => $optionCode,
            'title' => $title,
            'template_text' => $text,
            'version' => 1,
            'is_active' => true,
            'send_count' => 0,
            'move_count' => 0,
            'admin_notes' => 'Generated 26 Nov 2026 from restored_consensus_engine_data.php -- real question/option content, no invented facts.',
            'created_at' => now(),
            'updated_at' => now(),
        ];
    }
}
