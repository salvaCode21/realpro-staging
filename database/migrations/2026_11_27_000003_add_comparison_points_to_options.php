<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

// 27 Nov 2026 -- owner's direct correction on the xlsx audit: the "not generic app logic"
// framing on File 1's Pivot & KR Engine sheet was wrong. The real ask is universal CODE that
// generates a real, itemised, condition-tied comparison for ANY question/option pair, not a
// one-off transcription of this sheet's own demo numbers. This column is the structured data
// half of that: each option may carry a small array of {dimension, point} entries -- the SAME
// shape for every option on every question, so one generic renderer (see
// ConsensusEngineService::comparisonTable()) can pair a non-anchor voter's own points against
// the anchor's points on matching dimensions, for any question that has this data populated.
// Nullable/empty by default: a question with nothing populated here falls back to the existing
// plain description-vs-description comparison, unchanged.
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('options', function (Blueprint $table) {
            $table->json('comparison_points')->nullable()->after('description');
        });

        // Real content, derived from the owner's own uploaded source material this session
        // (Files 4/6/7/8 -- the LLP-SPV cost/compliance figures, DB3's real penalty structure),
        // re-pointed to match the LIVE anchor assignment (DB2's real anchor is 'i' LLP, per
        // File 4/V15 -- the later, authoritative source that superseded the older SingleAnchor
        // files' LLP-SPV-anchor framing). Populated here for DB1/DB2/DB3 only -- DB4/DB5 were
        // missed in this first pass and are extended separately in migration
        // 2026_11_27_000005, per the owner's own direct correction ("why are you doing with 3 db
        // still. do for 5 db"). MH/MI are left null -- same generic fallback applies to them
        // automatically whenever real comparison content is written for them.
        $points = [
            'DB1' => [
                'i'   => [['dimension' => 'Fund certainty', 'point' => 'Funds already fully secured -- no contingency step remains before the deal can proceed.']],
                'iii' => [['dimension' => 'Fund certainty', 'point' => 'Funds intended but not yet confirmed as fully secured -- one definitive confirmation away from the anchor position.']],
                'ii'  => [['dimension' => 'Fund certainty', 'point' => "Funds contingent on finance approval -- this single buyer's position blocks the whole group's deal progression until resolved."]],
            ],
            'DB2' => [
                'i'   => [
                    ['dimension' => 'Setup cost',    'point' => 'No additional SPV registration cost -- the lower-cost path to full liability protection and pass-through taxation.'],
                    ['dimension' => 'Compliance',    'point' => 'One annual LLP return (Form 11) + accounts (Form 8) -- the simplest ongoing filing burden available.'],
                    ['dimension' => 'Exit/succession','point' => 'Exit or a partner change is a straightforward LLP partner amendment -- no property deed re-registration.'],
                ],
                'ii'  => [
                    ['dimension' => 'Setup cost',    'point' => 'Approx Rs5,000-8,000 more than plain LLP for SPV registration (roughly Rs200-320/year/member over a 5-year hold) -- for a firewall against a PARTNER\'s own unrelated personal liabilities, not a necessity for this property\'s own ownership.'],
                    ['dimension' => 'Compliance',    'point' => 'Identical annual filing to plain LLP (Form 11 + Form 8) -- the SPV layer adds no further ongoing compliance burden, only the one-time setup cost above.'],
                    ['dimension' => 'Exit/succession','point' => 'Same partner-amendment exit mechanics as plain LLP -- no practical difference here.'],
                ],
                'x'   => [['dimension' => 'Legal structure', 'point' => 'Unspecified structure -- the platform cannot evaluate protections or tax treatment until this is clarified.']],
                'ix'  => [['dimension' => 'Exit/succession', 'point' => 'Individual title via parallel deeds -- exit or succession requires a fresh deed per change, more complex than an LLP partner amendment.']],
                'vii' => [['dimension' => 'Legal structure', 'point' => 'Co-ownership is a description of shared holding, not a registered legal entity -- no corporate pass-through taxation and no limited-liability shield.']],
            ],
            'DB3' => [
                'b' => [
                    ['dimension' => 'Net proceeds',        'point' => 'You net 100% of the agreed value -- no penalty at all.'],
                    ['dimension' => 'Channel symmetry',    'point' => 'Cost price applies to BOTH the group and the platform listing -- no channel sits at a different price.'],
                    ['dimension' => 'Governance protection','point' => "15-day ROFR window lets existing members buy at the agreed cost price first, keeping the stake inside the group's own governance circle before it opens to anyone else."],
                ],
                'a' => [
                    ['dimension' => 'Net proceeds',        'point' => 'You net 100% of the agreed value -- no penalty.'],
                    ['dimension' => 'Channel symmetry',    'point' => 'Cost price to the group only; the platform listing is at your own quoted rate -- the two channels are not priced the same way.'],
                ],
                'e' => [
                    ['dimension' => 'Net proceeds',         'point' => 'You net whatever rate you quote -- no fixed formula, so no penalty either, but also no documented floor.'],
                    ['dimension' => 'Governance protection', 'point' => 'No ROFR to the group at all -- any buyer, including one with no relationship to the group agreement, can acquire the stake at your quoted rate.'],
                    ['dimension' => 'Valuation',             'point' => 'Your own quoted rate is open to dispute from other members on whether it reflects fair value.'],
                ],
                'c' => [['dimension' => 'Net proceeds', 'point' => 'You net 90% of the agreed value -- a 10% penalty is deducted from your own proceeds; the buyer still pays the full agreed value in full.']],
                'd' => [['dimension' => 'Net proceeds', 'point' => 'You net 95% of the agreed value -- a 5% penalty is deducted from your own proceeds; the buyer still pays the full agreed value in full.']],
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
        Schema::table('options', function (Blueprint $table) {
            $table->dropColumn('comparison_points');
        });
    }
};
