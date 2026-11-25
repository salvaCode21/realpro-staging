<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

// 24 Nov 2026 -- VoterController::valuationQ() has only ever had a hardcoded 4-option Vue
// fallback (no real db_questions 'VAL' row was ever seeded by any import path). Restoring the
// real runoff mechanism from Consensus_Engine_Closeout_Complete's "Valuation Q — Round +
// Result" sheet needs a real question to run the runoff against. basket='VAL' (not DB/MH/MI)
// since it is a distinct, one-time post-DB-resolution governance step, not one of the three
// lifecycle baskets.
return new class extends Migration
{
    public function up(): void
    {
        $qid = Str::uuid()->toString();
        DB::table('db_questions')->insert([
            'id' => $qid, 'code' => 'VAL', 'basket' => 'VAL', 'label' => 'Valuation Methodology',
            'question_text' => 'How should the exit price for all future stake transfers be determined?',
            'anchor_option_code' => 'a', 'consensus_threshold' => 80.00, 'sequence' => 1,
            'is_active' => true, 'group_id' => null, 'created_at' => now(), 'updated_at' => now(),
        ]);
        foreach ([
            ['a', 'Stamp Duty Circle Rate (SDCR) + agreed annual increment %', 'Government-published rate. Fully objective. No dispute. Pre-agreed increment. May slightly understate market in fast-rising micro-markets.', true],
            ['c', 'Average of SDCR + registered sale comparables (last 6 months, same micro-market)', 'Blends certainty (SDCR) with market reality (comparables). Requires a comparable-data search at exit time.', false],
            ['b', 'Market Comparable Analysis (CMA)', 'Value based on recent comparable sales in the locality.', false],
            ['d', 'Professional Valuation Report', 'Certified valuation from an empanelled valuer, each exit.', false],
        ] as $i => [$code, $name, $desc, $isAnchor]) {
            DB::table('options')->insert([
                'id' => Str::uuid()->toString(), 'question_id' => $qid, 'code' => $code,
                'display_name' => $name, 'description' => $desc, 'deviance_score' => $isAnchor ? 3 : 0,
                'is_anchor' => $isAnchor, 'is_anchor_compatible' => $isAnchor, 'sequence' => $i + 1,
                'created_at' => now(), 'updated_at' => now(),
            ]);
        }
    }

    public function down(): void
    {
        $qid = DB::table('db_questions')->where('code', 'VAL')->where('basket', 'VAL')->value('id');
        if ($qid) {
            DB::table('options')->where('question_id', $qid)->delete();
            DB::table('db_questions')->where('id', $qid)->delete();
        }
    }
};
