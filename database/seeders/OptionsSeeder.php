<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

// 26 Nov 2026 -- retired, same reason as DbQuestionsSeeder.php: seeds the old option sets
// (DB1's 8-option 'a'-'h' scheme, DB2/DB3's old 5-option channel/penalty schemes) against
// question ids this seeder looks up fresh each run -- against the real, restored 5-question
// catalog those ids now belong to DIFFERENT questions with DIFFERENT real option codes, so
// this would attach old-scheme options to the wrong live questions entirely, not just fail
// cleanly. The real options are seeded by migration 2026_11_24_000001 directly.
class OptionsSeeder extends Seeder
{
    public function run(): void
    {
        if ($this->command) $this->command->info('OptionsSeeder retired -- real options are seeded by migration 2026_11_24_000001_restore_original_consensus_engine.php, not this seeder.');
    }

    private function unused_legacyRun(): void
    {
        $questions = DB::table('db_questions')->get()->keyBy('code');

        $options = [];

        // ── DB1 — Ownership Structure ──────────────────────────
        $db1 = $questions['DB1']->id;
        foreach ([
            ['a', 'Direct Co-Ownership', 'Simple tenancy-in-common with agreed share percentages', 2, false, false, 1],
            ['b', 'The LLP Shield', 'Limited liability, tax efficient, designated partner management', 3, false, false, 2],
            ['c', 'The SPV Shield', 'Maximum protection — financial firewall specific to this property', 3, true, false, 3],
            ['d', 'Self Ownership', '100% self or known private group — not for open co-buy', 4, false, false, 4],
            ['e', 'Private Limited Company', 'Double taxation and mandatory annual audit — high compliance cost', -1, false, false, 5],
            ['f', 'Association of Persons', 'Unlimited personal liability and highest flat tax rate 30%', -2, false, false, 6],
            ['g', 'Joint Venture', 'Most complex — requires separate legal entity and inter-party agreement', -3, false, false, 7],
            ['h', 'One Person Company', 'Restricted to one member by law — disqualified for group use', 1, false, false, 8],
        ] as [$code, $name, $desc, $dev, $anchor, $compat, $seq]) {
            $options[] = [
                'id' => Str::uuid()->toString(),
                'question_id' => $db1,
                'code' => $code,
                'display_name' => $name,
                'description' => $desc,
                'deviance_score' => $dev,
                'is_anchor' => $anchor,
                'is_anchor_compatible' => $compat,
                'sequence' => $seq,
                'created_at' => now(),
                'updated_at' => now(),
            ];
        }

        // ── DB2 — Early Exit Mechanism ─────────────────────────
        $db2 = $questions['DB2']->id;
        foreach ([
            ['a', 'ROFR to Group First', 'Group gets first right to buy at pre-agreed rate then platform', 3, false, false, 1],
            ['b', 'Open Market with Defined Valuation', 'Market exposure with pre-agreed valuation mechanism upfront', 2, true, false, 2],
            ['c', 'Open Sale No Penalty', 'Exit allowed but no penalty clause — reduces group protection', -2, false, false, 3],
            ['d', 'Platform and Group No Penalty', 'Platform and group members — no ROFR or penalty provision', 2, false, true, 4],
            ['e', 'Unrestricted Market', 'Full market rate with no group rate or penalty — unknown buyers could enter', -3, false, false, 5],
        ] as [$code, $name, $desc, $dev, $anchor, $compat, $seq]) {
            $options[] = [
                'id' => Str::uuid()->toString(),
                'question_id' => $db2,
                'code' => $code,
                'display_name' => $name,
                'description' => $desc,
                'deviance_score' => $dev,
                'is_anchor' => $anchor,
                'is_anchor_compatible' => $compat,
                'sequence' => $seq,
                'created_at' => now(),
                'updated_at' => now(),
            ];
        }

        // ── DB3 — Distress Exit Mechanism ─────────────────────
        $db3 = $questions['DB3']->id;
        foreach ([
            ['a', 'Group Rate then Platform Market', 'Group members protected at cost price — platform gets market exposure', 3, false, false, 1],
            ['b', 'Group Rate and Platform Rate Both', 'Maximum group protection — slight market upside sacrifice', 2, true, false, 2],
            ['c', 'Ten Percent Penalty to Group', 'Penalises group members more than outside buyers — reverse protection', -3, false, false, 3],
            ['d', 'Five Percent Penalty to Group', 'Still asymmetric — group members pay more than outside buyers', -3, false, false, 4],
            ['e', 'Free Market Rate', 'Removes cost-price protection — unknown buyers could enter co-own structure', -1, false, false, 5],
        ] as [$code, $name, $desc, $dev, $anchor, $compat, $seq]) {
            $options[] = [
                'id' => Str::uuid()->toString(),
                'question_id' => $db3,
                'code' => $code,
                'display_name' => $name,
                'description' => $desc,
                'deviance_score' => $dev,
                'is_anchor' => $anchor,
                'is_anchor_compatible' => $compat,
                'sequence' => $seq,
                'created_at' => now(),
                'updated_at' => now(),
            ];
        }

        // ── VAL — Valuation Formula ────────────────────────────
        $val = $questions['VAL']->id;
        foreach ([
            ['a', 'Last Agreed Market Value', 'Use the last mutually agreed market valuation', 2, false, false, 1],
            ['b', 'Independent Valuer', 'Appointed independent professional valuer — most fair', 3, true, false, 2],
            ['c', 'Average of Three Valuations', 'Average of three independent valuations — balanced approach', 2, false, true, 3],
            ['d', 'Index Linked Formula', 'Tied to official property price index — transparent and automatic', 1, false, false, 4],
            ['e', 'Agreed Annual Increment Percentage', 'Fixed agreed annual percentage increase from purchase price', 2, false, true, 5],
        ] as [$code, $name, $desc, $dev, $anchor, $compat, $seq]) {
            $options[] = [
                'id' => Str::uuid()->toString(),
                'question_id' => $val,
                'code' => $code,
                'display_name' => $name,
                'description' => $desc,
                'deviance_score' => $dev,
                'is_anchor' => $anchor,
                'is_anchor_compatible' => $compat,
                'sequence' => $seq,
                'created_at' => now(),
                'updated_at' => now(),
            ];
        }

        // ── PUR — Purchase Vote ────────────────────────────────
        $pur = $questions['PUR']->id;
        foreach ([
            ['a', 'GO — Proceed to Purchase', 'I vote to proceed with purchasing this property', 3, true, false, 1],
            ['b', 'NO-GO — Do Not Proceed', 'I vote against proceeding at this time', -3, false, false, 2],
        ] as [$code, $name, $desc, $dev, $anchor, $compat, $seq]) {
            $options[] = [
                'id' => Str::uuid()->toString(),
                'question_id' => $pur,
                'code' => $code,
                'display_name' => $name,
                'description' => $desc,
                'deviance_score' => $dev,
                'is_anchor' => $anchor,
                'is_anchor_compatible' => $compat,
                'sequence' => $seq,
                'created_at' => now(),
                'updated_at' => now(),
            ];
        }

        DB::table('options')->insert($options);
        $this->command->info('Options seeded: ' . count($options));
    }
}
