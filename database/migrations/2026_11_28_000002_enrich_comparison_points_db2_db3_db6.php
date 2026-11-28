<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

// 28 Nov 2026 -- owner's own instruction: "type into comparison. We will better it gradually."
// Real content pulled directly from the source files, not invented, closing 2 of the content
// gaps File 7/File 8's own audits flagged:
//
// (1) File 7's real "ANCHOR ADVANTAGES — WHY (c) IS THE EFFICIENT CHOICE" bullet list (its own
//     old anchor, LLP-SPV) names 3 real tax/liability points that are actually inherent to the
//     LLP structure itself, not SPV-specific: Section 32 depreciation, designated-partner
//     salary deduction, and the liability firewall. These belong on the LIVE anchor (DB2 'i'
//     plain LLP), which never had them -- DB2 'ii' LLP-SPV already correctly covers the SPV-
//     specific incremental cost/compliance/exit comparison and is untouched here.
// (2) File 8's "V2 DB3 — BATNA Script" (B20) and "V3 DB3 — Bridge Message" (B12): DB3 option
//     'b'/'a' use the PURCHASE RATE (what each member actually paid), not current market
//     valuation -- no new valuation needed at exit, unlike option 'e' which uses the seller's
//     own quoted rate and is open to dispute. New "Valuation certainty" dimension on 'b'/'a'/'e'.
// (3) File 8's "DB2 — V3 + V4 Actions" (B9/B20), real content for what has since been restored
//     as DB6: option 'b's pre-agreed valuation FORMULA itself (purchase price x (1+appreciation
//     rate)^years held, benchmarked against public stamp-duty-circle-rate data) is real,
//     specific content that was missing a "Valuation method" dimension on DB6's own anchor.
return new class extends Migration
{
    public function up(): void
    {
        $db2Id = DB::table('db_questions')->where('code', 'DB2')->where('is_active', true)->whereNull('group_id')->value('id');
        $db3Id = DB::table('db_questions')->where('code', 'DB3')->where('is_active', true)->whereNull('group_id')->value('id');
        $db6Id = DB::table('db_questions')->where('code', 'DB6')->where('is_active', true)->whereNull('group_id')->value('id');

        $this->appendPoints($db2Id, 'i', [
            ['dimension' => 'Tax efficiency', 'point' => "Depreciation (Section 32) reduces taxable rental income at the partner level, and a designated partner's own salary is deductible against LLP profit -- both reduce the real tax bite, not just a compliance simplification."],
            ['dimension' => 'Liability protection', 'point' => "This property's own liabilities cannot touch partners' personal assets or their other, unrelated investments -- a real financial firewall, not just a paper distinction from Co-ownership."],
        ]);

        $this->appendPoints($db3Id, 'b', [
            ['dimension' => 'Valuation certainty', 'point' => 'Uses the purchase rate -- what each member actually paid per unit, already documented and agreed -- as the exit price. No new valuation is needed, and nothing subjective to dispute.'],
        ]);
        $this->appendPoints($db3Id, 'a', [
            ['dimension' => 'Valuation certainty', 'point' => 'Same purchase-rate certainty as the anchor for the group channel -- no new valuation needed there either; only the separately-quoted platform-side rate is not fixed this way.'],
        ]);
        $this->appendPoints($db3Id, 'e', [
            ['dimension' => 'Valuation certainty', 'point' => "You set your own rate at the time of exit -- open to dispute from other members on whether it reflects fair value, since there is no pre-agreed purchase-rate floor to point to."],
        ]);

        $this->appendPoints($db6Id, 'b', [
            ['dimension' => 'Valuation method', 'point' => 'A pre-agreed formula sets the exit price upfront -- original purchase price x (1 + agreed annual appreciation rate) ^ years held, with the appreciation rate itself benchmarked against public stamp-duty-circle-rate data, not a private negotiation. Protects a seller against a later lowball offer and removes the need for ad-hoc valuation at exit.'],
        ]);
        $this->appendPoints($db6Id, 'd', [
            ['dimension' => 'Valuation method', 'point' => 'No pre-agreed valuation mechanism at all -- otherwise identical to the anchor (open listing, no penalty, no ROFR). Without the formula, a seller has no documented price floor to point to against a lowball offer.'],
        ]);
    }

    private function appendPoints(?string $questionId, string $optionCode, array $newPoints): void
    {
        if (!$questionId) return;
        $option = DB::table('options')->where('question_id', $questionId)->where('code', $optionCode)->first();
        if (!$option) return;
        $existing = $option->comparison_points ? json_decode($option->comparison_points, true) : [];
        DB::table('options')->where('id', $option->id)
            ->update(['comparison_points' => json_encode(array_merge($existing, $newPoints))]);
    }

    public function down(): void
    {
        // Additive content only -- no safe automated rollback of a merge; re-running the
        // comparison_points-seeding migrations after a rollback of this one would leave
        // harmless duplicate dimension entries at worst, not incorrect ones.
    }
};
