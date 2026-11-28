<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

// 27 Nov 2026 -- DB6 (Early Exit Mechanism, migration 2026_11_27_000006) is a real DB-basket
// question like any other -- KR1/BATNA will fire comparisonTable() against it exactly like
// DB1-5, same generic mechanism. Without this, DB6 would silently fall back to the plain
// description-vs-description comparison (not wrong, just less rich than DB1-5 now get) --
// closing that gap for consistency, same "do it for every real question, not a sample" standard
// applied to DB4/DB5 in migration 2026_11_27_000005. Content is the real channel-mechanics
// distinction between options, not invented: ROFR priority (does the group get first refusal
// before the open market) and penalty applicability (does DB3's distress-penalty rule even
// apply under this channel, or is it moot) -- both drawn directly from ExitTermsResolver's own
// already-real $priceGoverned logic and option descriptions.
return new class extends Migration
{
    public function up(): void
    {
        $qid = DB::table('db_questions')->where('code', 'DB6')->where('is_active', true)->whereNull('group_id')->value('id');
        if (!$qid) return;

        $points = [
            'a' => [
                ['dimension' => 'ROFR priority', 'point' => 'Existing group members get first right to buy, at an agreed rate, before the stake reaches the Platform-wide listing.'],
                ['dimension' => 'Penalty applicability', 'point' => "DB3's own distress-penalty rule still governs the price -- this channel does not override it."],
            ],
            'b' => [
                ['dimension' => 'ROFR priority', 'point' => 'No priority sequencing -- the stake lists on the open market, the Platform, and every other platform at the same moment.'],
                ['dimension' => 'Penalty applicability', 'point' => "DB3's own distress-penalty rule still governs the price even without ROFR sequencing."],
            ],
            'c' => [
                ['dimension' => 'ROFR priority', 'point' => 'No priority sequencing -- open listing from day one.'],
                ['dimension' => 'Penalty applicability', 'point' => "DB3's penalty rule is moot under this channel -- you net the full agreed value regardless of DB3's resolved answer."],
            ],
            'd' => [
                ['dimension' => 'ROFR priority', 'point' => 'No priority sequencing -- the Platform and group members see the listing simultaneously.'],
                ['dimension' => 'Penalty applicability', 'point' => "DB3's penalty rule is moot under this channel -- you net the full agreed value regardless of DB3's resolved answer."],
            ],
            'e' => [
                ['dimension' => 'ROFR priority', 'point' => 'No priority sequencing, no group-specific rate at all -- fully open market from day one.'],
                ['dimension' => 'Penalty applicability', 'point' => "DB3's penalty rule is moot under this channel -- you net the full agreed value regardless of DB3's resolved answer."],
            ],
        ];

        foreach ($points as $code => $data) {
            DB::table('options')->where('question_id', $qid)->where('code', $code)
                ->update(['comparison_points' => json_encode($data)]);
        }
    }

    public function down(): void
    {
        $qid = DB::table('db_questions')->where('code', 'DB6')->where('is_active', true)->whereNull('group_id')->value('id');
        if ($qid) {
            DB::table('options')->where('question_id', $qid)->update(['comparison_points' => null]);
        }
    }
};
