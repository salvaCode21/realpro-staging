<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

// 27 Nov 2026 -- owner's direct instruction: DB3 reverts from the 24-Nov-restoration's "Exit
// Mechanism" (plain yes/no) back to its real "Distress Exit Mechanism" definition (5 options,
// penalty structure) -- the one ExitTermsResolver.php was already built against, which never
// had matching live question data until now. Same rename-and-replace pattern the original
// restoration migration used: the current DB3 row is deactivated and renamed (never deleted,
// so any existing votes/goal_assignments/group_consensus tied to it keep resolving under their
// own recorded meaning), and a new, active DB3 row takes its place.
return new class extends Migration
{
    public function up(): void
    {
        // db_questions.code is varchar(10) -- 'DB3_LEGACY' (10 chars) is already taken by the
        // 24 Nov restoration's own renamed pre-restoration DB3 row, so this retirement needs its
        // own, shorter code that still fits: 'DB3_OLD2' (8 chars).
        $old = DB::table('db_questions')->where('code', 'DB3')->whereNull('group_id')->first();
        if ($old) {
            DB::table('db_questions')->where('id', $old->id)->update([
                'code' => 'DB3_OLD2', 'is_active' => false, 'updated_at' => now(),
            ]);
        }

        $qid = Str::uuid()->toString();
        DB::table('db_questions')->insert([
            'id' => $qid, 'code' => 'DB3', 'basket' => 'DB', 'label' => 'Distress Exit Mechanism',
            'question_text' => 'What happens if a member faces financial distress and must exit urgently before the agreed hold period?',
            'anchor_option_code' => 'b', 'consensus_threshold' => 100, 'sequence' => 3,
            'is_active' => true, 'group_id' => null, 'created_at' => now(), 'updated_at' => now(),
        ]);

        foreach ([
            ['code' => 'b', 'name' => 'Purchase rate to group AND platform (both at cost)', 'dev' => 3, 'seq' => 1,
                'desc' => 'Uniform cost-price exit to both the group and the platform — no penalty, maximum group protection against an unknown buyer entering at distress pricing.'],
            ['code' => 'a', 'name' => 'Purchase rate to group; quoted rate on platform', 'dev' => 2, 'seq' => 2,
                'desc' => 'No penalty to the group, but the platform-side rate is separately quoted rather than fixed at cost.'],
            ['code' => 'e', 'name' => 'Distress seller quotes own rate — all channels', 'dev' => -1, 'seq' => 3,
                'desc' => 'Free market — the exiting member sets their own rate with no fixed formula; removes cost-price protection for the group.'],
            ['code' => 'c', 'name' => '10% penalty to group; market rate on platform', 'dev' => -3, 'seq' => 4,
                'desc' => "A 10% penalty deducted from the exiting member's own net proceeds — the buyer still pays the full agreed value in full."],
            ['code' => 'd', 'name' => '5% penalty to group; market rate on platform', 'dev' => -3, 'seq' => 5,
                'desc' => "A 5% penalty deducted from the exiting member's own net proceeds — the buyer still pays the full agreed value in full."],
        ] as $opt) {
            DB::table('options')->insert([
                'id' => Str::uuid()->toString(), 'question_id' => $qid, 'code' => $opt['code'],
                'display_name' => $opt['name'], 'description' => $opt['desc'], 'deviance_score' => $opt['dev'],
                'is_anchor' => $opt['code'] === 'b', 'is_anchor_compatible' => false, 'sequence' => $opt['seq'],
                'created_at' => now(), 'updated_at' => now(),
            ]);
        }
    }

    public function down(): void
    {
        $new = DB::table('db_questions')->where('code', 'DB3')->whereNull('group_id')->first();
        if ($new) {
            DB::table('options')->where('question_id', $new->id)->delete();
            DB::table('db_questions')->where('id', $new->id)->delete();
        }
        DB::table('db_questions')->where('code', 'DB3_OLD2')->whereNull('group_id')
            ->update(['code' => 'DB3', 'is_active' => true, 'updated_at' => now()]);
    }
};
