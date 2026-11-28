<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

// 27 Nov 2026 -- owner's direct decision, after a concrete cross-file-consistency finding:
// "Exit Your Investment" (GroupExitController/ExitTermsResolver/Exit.vue, built 26 Oct 2026)
// has always read the group's resolved answer to a channel-governing question it calls "DB2
// (Early Exit Mechanism)" -- ROFR-to-group-first vs open-market vs no-penalty-open-sale. The
// 24 Nov 2026 restoration (migration 2026_11_24_000001) replaced the ENTIRE old DB1-3 set with
// a different, later-authoritative 5-question basket in which DB2 now means "Ownership
// Structure" -- and never carried a channel-governing question forward under ANY code. Checked
// the full MH basket too (MH1-8, same restoration): none of them is a channel/ROFR question
// either (MH6 "Price Discovery at Exit" is the VALUATION METHOD, a different axis). So since
// 24 Nov, Exit Your Investment's own ExitTermsResolver::resolve($db2Code, ...) has been reading
// group_consensus for a question code ('DB2') whose real live meaning has nothing to do with
// exit channels at all -- a silent, serious correctness bug in a feature that computes real
// money figures (buyer_pays_inr/seller_net_inr/penalty splits).
//
// Owner's decision, given 2 options (drop the channel axis entirely and drive Exit solely off
// DB3, vs restore the channel question as a genuine 6th real DB-basket item): RESTORE IT.
//
// Content is not invented -- it is the same real option set ExitTermsResolver has used,
// correctly extracted, since 26 Oct 2026, confirmed this pass by directly re-reading
// Consensus_Engine_v2_SingleAnchor.xlsx's own "Vote Matrix + Dev Scores" sheet, rows 18-25
// ("DB-2 | EXIT MECHANISM (EARLY) | Anchor = (b)"): option text and deviance scores (a=+2,
// b=+3 anchor, c=-2, d=+2, e=-3) match exactly. Only the CODE changes -- DB2 (now taken by
// Ownership Structure) becomes DB6, the next free slot after the restored DB1-5. Threshold set
// to 100 to match the live DB-basket convention (the source file's own "90%" predates the
// unanimous-threshold convention this basket now uses uniformly).
return new class extends Migration
{
    public function up(): void
    {
        $qid = Str::uuid()->toString();
        DB::table('db_questions')->insert([
            'id' => $qid,
            'code' => 'DB6',
            'basket' => 'DB',
            'label' => 'Early Exit Mechanism',
            'question_text' => 'If a member wishes to voluntarily exit their stake before the agreed hold period ends — not due to financial distress — how should the sale be channeled?',
            'anchor_option_code' => 'b',
            'consensus_threshold' => 100,
            'sequence' => 6,
            'is_active' => true,
            'group_id' => null,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $options = [
            ['code' => 'a', 'name' => 'ROFR to group members first, then Platform (rate per Consensus Agreement)', 'dev' => 2,
                'desc' => "Existing group members get a right-of-first-refusal window at the group's own agreed rate before the stake goes to the Platform-wide listing."],
            ['code' => 'b', 'name' => 'Open market + Platform + all platforms (pre-agreed valuation mechanism)', 'dev' => 3,
                'desc' => "ANCHOR. No ROFR sequencing — the stake lists on the open market, the Platform, and all other platforms simultaneously, at a valuation mechanism the group agreed upfront."],
            ['code' => 'c', 'name' => 'Open for sale — no penalty/reduction mechanism', 'dev' => -2,
                'desc' => "Open listing with no penalty or rate reduction for exiting early — DB3 (Distress Exit Mechanism)'s own penalty rules never apply under this channel."],
            ['code' => 'd', 'name' => 'Platform + group members simultaneously — no penalty provision', 'dev' => 2,
                'desc' => "Group members and the Platform listing see the stake at the same time, with no ROFR priority for either — again, no penalty provision applies."],
            ['code' => 'e', 'name' => 'Unrestricted market — no group rate or penalty at all', 'dev' => -3,
                'desc' => "Fully open market — no group-specific rate and no penalty of any kind."],
        ];

        foreach ($options as $i => $opt) {
            DB::table('options')->insert([
                'id' => Str::uuid()->toString(),
                'question_id' => $qid,
                'code' => $opt['code'],
                'display_name' => $opt['name'],
                'description' => $opt['desc'],
                'deviance_score' => $opt['dev'],
                'is_anchor' => $opt['code'] === 'b',
                'is_anchor_compatible' => $opt['code'] === 'b',
                'sequence' => $i + 1,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }
    }

    public function down(): void
    {
        DB::table('db_questions')->where('code', 'DB6')->whereNull('group_id')->delete();
    }
};
