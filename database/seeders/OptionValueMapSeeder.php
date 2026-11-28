<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

// 26 Nov 2026 -- retired, same reason as DbQuestionsSeeder.php/OptionsSeeder.php: maps
// option_values onto the old scheme's option codes (DB1 'a'-'h', DB2/DB3's old 5-option
// sets), looked up against the LIVE db_questions/options tables -- against the real,
// restored catalog those lookups resolve to the wrong questions' options entirely, and the
// $opt() helper's ->first()->id access on a non-match would throw rather than seed anything
// useful. No replacement mapping exists yet for the restored 5-question set -- PolisController
// ::getSharedValues() already degrades safely to an empty list with none present, confirmed
// live this session, so leaving this unseeded is honest, not broken.
class OptionValueMapSeeder extends Seeder
{
    public function run(): void
    {
        if ($this->command) $this->command->info('OptionValueMapSeeder retired -- no option_values mapping exists yet for the restored 5-question DB basket.');
    }

    private function unused_legacyRun(): void
    {
        $questions = DB::table('db_questions')->get()->keyBy('code');
        $options = DB::table('options')->get();

        // Helper to get option id by question code and option code
        $opt = function($qCode, $oCode) use ($questions, $options) {
            $qId = $questions[$qCode]->id;
            return $options->where('question_id', $qId)->where('code', $oCode)->first()->id ?? null;
        };

        // ── VALUES MASTER LIST ─────────────────────────────────
        $values = [
            // DB1 values — priority order
            ['code'=>'V07','name'=>'Independence and Full Control',     'description'=>'Preference for owning and deciding without structural constraints','question_code'=>'DB1','sequence'=>1],
            ['code'=>'V04','name'=>'Tax Efficiency',                    'description'=>'Maximising tax benefits through the chosen structure','question_code'=>'DB1','sequence'=>2],
            ['code'=>'V03','name'=>'Liability Protection',              'description'=>'Protecting personal assets from property-related risks','question_code'=>'DB1','sequence'=>3],
            ['code'=>'V02','name'=>'Low Compliance Cost',               'description'=>'Minimising annual filing and compliance overhead','question_code'=>'DB1','sequence'=>4],
            ['code'=>'V01','name'=>'Simplicity',                        'description'=>'Preference for straightforward, easy-to-understand structure','question_code'=>'DB1','sequence'=>5],
            ['code'=>'V08','name'=>'Growth Mindset',                    'description'=>'Oriented toward capital appreciation over income','question_code'=>'DB1','sequence'=>6],
            ['code'=>'V09','name'=>'Avoid Complexity',                  'description'=>'Strong preference for avoiding legal and structural complexity','question_code'=>'DB1','sequence'=>7],

            // DB2 values — priority order
            ['code'=>'V14','name'=>'No Restrictions on Exit',           'description'=>'Preference for unrestricted freedom to exit at any time','question_code'=>'DB2','sequence'=>1],
            ['code'=>'V16','name'=>'Flexibility',                       'description'=>'Wanting options and flexibility in how and when to exit','question_code'=>'DB2','sequence'=>2],
            ['code'=>'V11','name'=>'Market Freedom',                    'description'=>'Preference for open market pricing without group constraints','question_code'=>'DB2','sequence'=>3],
            ['code'=>'V13','name'=>'Valuation Certainty',               'description'=>'Wanting a pre-agreed formula to prevent valuation disputes','question_code'=>'DB2','sequence'=>4],
            ['code'=>'V15','name'=>'Group Protection',                  'description'=>'Prioritising stability and protection of the group structure','question_code'=>'DB2','sequence'=>5],

            // DB3 values — priority order
            ['code'=>'V17','name'=>'Group Solidarity',                  'description'=>'Commitment to protecting fellow group members in distress situations','question_code'=>'DB3','sequence'=>1],
            ['code'=>'V18','name'=>'Market Upside',                     'description'=>'Wanting to capture full market value even in distress situations','question_code'=>'DB3','sequence'=>2],
            ['code'=>'V19','name'=>'Personal Financial Freedom',        'description'=>'Prioritising personal financial interests over group constraints','question_code'=>'DB3','sequence'=>3],
            ['code'=>'V20','name'=>'Cost Price Protection',             'description'=>'Ensuring group members can buy at cost price — not market rate','question_code'=>'DB3','sequence'=>4],
            ['code'=>'V21','name'=>'Fairness to All Members',           'description'=>'Equal and fair treatment of all members in distress situations','question_code'=>'DB3','sequence'=>5],

            // VAL values — priority order
            ['code'=>'V24','name'=>'Transparency',                      'description'=>'Clear and open valuation process understood by all members','question_code'=>'VAL','sequence'=>1],
            ['code'=>'V23','name'=>'Objectivity',                       'description'=>'Independent and unbiased valuation free from member influence','question_code'=>'VAL','sequence'=>2],
            ['code'=>'V26','name'=>'Market Accuracy',                   'description'=>'Valuation that reflects true current market conditions','question_code'=>'VAL','sequence'=>3],
            ['code'=>'V27','name'=>'Predictability',                    'description'=>'Knowing in advance how the property will be valued','question_code'=>'VAL','sequence'=>4],
            ['code'=>'V25','name'=>'Simplicity of Method',              'description'=>'Preference for a simple straightforward valuation approach','question_code'=>'VAL','sequence'=>5],
        ];

        // Insert values
        $valueRows = [];
        foreach ($values as $v) {
            $valueRows[$v['code']] = [
                'id'            => Str::uuid()->toString(),
                'code'          => $v['code'],
                'name'          => $v['name'],
                'description'   => $v['description'],
                'question_code' => $v['question_code'],
                'sequence'      => $v['sequence'],
                'created_at'    => now(),
                'updated_at'    => now(),
            ];
        }

        DB::table('option_values')->insert(array_values($valueRows));

        // ── OPTION → VALUE MAP ─────────────────────────────────
        // Maps which options carry which values
        $maps = [
            // DB1
            ['DB1','a',['V01','V02','V09']],
            ['DB1','b',['V02','V03','V04']],
            ['DB1','c',['V03','V04']],
            ['DB1','d',['V07','V08']],
            ['DB1','e',['V09']],
            ['DB1','f',['V09']],
            ['DB1','g',['V09']],
            ['DB1','h',['V07']],

            // DB2
            ['DB2','a',['V13','V15']],
            ['DB2','b',['V11','V13','V16']],
            ['DB2','c',['V14','V11']],
            ['DB2','d',['V14','V16']],
            ['DB2','e',['V14','V11']],

            // DB3
            ['DB3','a',['V17','V20','V21']],
            ['DB3','b',['V17','V20','V21']],
            ['DB3','c',['V18','V19']],
            ['DB3','d',['V18','V19']],
            ['DB3','e',['V18','V19']],

            // VAL
            ['VAL','a',['V25']],
            ['VAL','b',['V23','V24','V26']],
            ['VAL','c',['V23','V24','V26']],
            ['VAL','d',['V24','V27']],
            ['VAL','e',['V25','V27']],
        ];

        $mapRows = [];
        foreach ($maps as [$qCode, $oCode, $vCodes]) {
            $optId = $opt($qCode, $oCode);
            if (!$optId) continue;
            foreach ($vCodes as $vCode) {
                if (!isset($valueRows[$vCode])) continue;
                $mapRows[] = [
                    'id'         => Str::uuid()->toString(),
                    'option_id'  => $optId,
                    'value_id'   => $valueRows[$vCode]['id'],
                    'created_at' => now(),
                    'updated_at' => now(),
                ];
            }
        }

        DB::table('option_value_map')->insert($mapRows);

        $this->command->info('Values seeded: ' . count($valueRows));
        $this->command->info('Option-Value maps seeded: ' . count($mapRows));
    }
}
