<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

// 27 Nov 2026 -- owner's direct correction: the restored DB basket has 5 real questions
// (DB1-DB5), not 3, confirmed by reading database/data/restored_consensus_engine_data.php
// directly -- but migrations 2026_11_27_000003 (comparison_points) and _000004
// (is_indeterminate) only ever populated DB1/DB2/DB3, leaving DB4 (Regulatory Compliance)
// and DB5 (Exit Strategy -- Holding Period) on the generic fallback. Same error class as the
// "T3/U3" correction already made on DB2's 'x' option: an indeterminate-style answer was missed
// because only one question was checked. Content below is not invented -- it is drawn directly
// from this session's own restored_consensus_engine_data.php option descriptions (themselves
// sourced from the owner's real uploaded files, specifically the V15 "Cosine working" workbook's
// "DB — Complete Consensus Cycle" sheet, rows 21-30, re-confirmed by re-reading that sheet's
// real cell content this pass), not a separate guess.
return new class extends Migration
{
    public function up(): void
    {
        // ── is_indeterminate: DB4's 'iii' ("Not in my knowledge") is the real second case,
        // alongside DB2's 'x' -- an information gap, not a genuine competing position. Checked
        // every other DB4/DB5 option directly: DB4's 'i'/'iv'/'ii' and every DB5 option are all
        // definite positions (yes/will-abide/no, 2yr/4yr/5yr) -- none are indeterminate.
        $db4Id = DB::table('db_questions')->where('code', 'DB4')->where('is_active', true)->whereNull('group_id')->value('id');
        if ($db4Id) {
            DB::table('options')->where('question_id', $db4Id)->where('code', 'iii')->update(['is_indeterminate' => true]);
        }

        // ── comparison_points. DB4 is structurally a single-dimension compliance-confirmation
        // scale (same shape as DB1's own single-dimension "Fund certainty" treatment) -- the real
        // source text never varies on more than one axis for this question. DB5's real source
        // text (restored_consensus_engine_data.php's own option descriptions, sourced from the
        // V15 sheet) explicitly varies on TWO real dimensions -- tax treatment (STCGT vs LTCGT)
        // and exit liquidity (buyer pool size) -- so it gets the same multi-dimension shape as
        // DB2/DB3, not a single collapsed point.
        $points = [
            'DB4' => [
                'i'   => [['dimension' => 'Regulatory compliance', 'point' => 'Fully compliant with FEMA / IT Act / source-of-funds regulations, confirmed -- no exposure to the group from this buyer.']],
                'iv'  => [['dimension' => 'Regulatory compliance', 'point' => 'Conditional compliance -- intends to abide by FEMA if it is found to apply, but applicability itself is not yet confirmed.']],
                'iii' => [['dimension' => 'Regulatory compliance', 'point' => "Unknown -- this buyer does not know their own compliance position, so the platform cannot evaluate the group's regulatory exposure until this is clarified."]],
                'ii'  => [['dimension' => 'Regulatory compliance', 'point' => 'Non-compliant -- exposes every co-buyer in the group to regulatory scrutiny under FEMA / IT Act / PMLA.']],
            ],
            'DB5' => [
                'iii' => [
                    ['dimension' => 'Tax treatment',  'point' => 'A 4-year hold clears the LTCGT threshold, avoiding the higher short-term capital gains tax rate.'],
                    ['dimension' => 'Exit liquidity',  'point' => 'Aligns with the typical Tier-1 property appreciation cycle, keeping the buyer pool at exit at its widest.'],
                ],
                'iv'  => [
                    ['dimension' => 'Tax treatment',  'point' => 'A 5-year hold also clears LTCGT -- same tax treatment as the anchor.'],
                    ['dimension' => 'Exit liquidity',  'point' => 'One year longer than the anchor narrows the buyer pool at exit as the property/market cycle moves on.'],
                ],
                'i'   => [
                    ['dimension' => 'Tax treatment',  'point' => 'A 2-year hold triggers short-term capital gains tax (STCGT) -- the higher rate applies, unlike the anchor.'],
                    ['dimension' => 'Exit liquidity',  'point' => 'Exits before the typical appreciation cycle completes, capturing less of the property\'s own value growth than the anchor.'],
                ],
            ],
        ];

        foreach ($points as $questionCode => $optionPoints) {
            $qid = DB::table('db_questions')->where('code', $questionCode)->where('is_active', true)->whereNull('group_id')->value('id');
            if (!$qid) continue;
            foreach ($optionPoints as $optCode => $data) {
                DB::table('options')->where('question_id', $qid)->where('code', $optCode)
                    ->update(['comparison_points' => json_encode($data)]);
            }
        }
    }

    public function down(): void
    {
        $db4Id = DB::table('db_questions')->where('code', 'DB4')->where('is_active', true)->whereNull('group_id')->value('id');
        if ($db4Id) {
            DB::table('options')->where('question_id', $db4Id)->where('code', 'iii')->update(['is_indeterminate' => false]);
        }
        foreach (['DB4', 'DB5'] as $code) {
            $qid = DB::table('db_questions')->where('code', $code)->where('is_active', true)->whereNull('group_id')->value('id');
            if ($qid) {
                DB::table('options')->where('question_id', $qid)->update(['comparison_points' => null]);
            }
        }
    }
};
