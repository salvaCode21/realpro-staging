<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

// 24 Nov 2026 -- restores the original pre-Claude-Code design the owner's uploaded design
// files (V15 cosine workbook, CoBuy_ConsensusMatrix_V6, BATNA_Complete_Package, Consensus_
// Engine_Closeout_Complete, and others) described, in place of the simplified "v2
// SingleAnchor" build this app had followed instead. Owner's explicit decisions this round:
// replace db_questions' DB1-3 set entirely with the original 5-question DB basket at 100%
// threshold; add the MH (70%) and MI (70%, precipitation-gated) baskets; replace the
// cumulative-exclusion MAQ mechanism with the original "accept majority governance or
// Reserve List" design; restore Purchase Vote as a real GO/NO-GO gate.
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('db_questions', function (Blueprint $table) {
            // DB (100% threshold, deal-breaker) / MH (Must-Have, 70%) / MI (lifecycle,
            // deferred until the precipitation trigger -- see ConsensusEngineService).
            $table->string('basket', 10)->default('DB')->after('code');
        });

        Schema::table('options', function (Blueprint $table) {
            // Several real anchor rationales from the source files run well past the
            // original 200-char cap -- widened rather than truncating real content.
            $table->text('description')->nullable(false)->change();
        });

        Schema::table('group_consensus', function (Blueprint $table) {
            // The cosine-similarity-driven KR strategy selector the original design used
            // and this build never carried over. cosine_signal: how clustered the
            // non-anchor voters' positions are (high = shared KR, low = individual KRs).
            // driver_decision: VECTOR_ATTACK / PIVOT_TO_MASS / ANCHOR_PUSH / MAJORITY_PUSH.
            // mass_position: which non-anchor tier currently holds the largest stake.
            $table->decimal('cosine_signal', 5, 4)->nullable()->after('deviance_score');
            $table->string('driver_decision', 30)->nullable()->after('cosine_signal');
            $table->string('mass_position', 60)->nullable()->after('driver_decision');
        });

        Schema::table('goal_assignments', function (Blueprint $table) {
            // BATNA's real target is adaptive (push toward the fixed anchor, or toward
            // whatever the majority actually is, depending on the anchor-majority gap) --
            // record which one this assignment actually targeted, for the UI and for audit.
            $table->string('batna_target', 10)->nullable()->after('goal_code');
            $table->uuid('batna_target_option_id')->nullable()->after('batna_target');
        });

        Schema::table('valuation_votes', function (Blueprint $table) {
            // Round 1, or the runoff between the top two options if round 1 ties/fails
            // to clear 80%. Restores the real runoff mechanism from the original design.
            $table->unsignedTinyInteger('round')->default(1)->after('member_id');
        });
        // The original (group_id, member_id) unique constraint can't survive a 2nd round
        // of voting for the same member -- widen it to include round.
        Schema::table('valuation_votes', function (Blueprint $table) {
            $table->dropUnique(['group_id', 'member_id']);
            $table->unique(['group_id', 'member_id', 'round']);
        });

        Schema::table('accord_records', function (Blueprint $table) {
            // The original "Final Consensus Charter" -- one entry per resolved term, each
            // with its own rationale, vote-basis breakdown (who reached anchor
            // independently vs via MAQ), and operating conditions. Replaces the current
            // Accord Card's bare option-id-only record.
            $table->json('charter_terms')->nullable()->after('all_resolved_terms');
        });

        // ── Deactivate the old 3-question DB set rather than delete it -- existing
        // groups' votes/goal_assignments/group_consensus rows still reference these ids
        // and must keep resolving correctly under their original meaning. Renaming the
        // code frees "DB1"/"DB2"/"DB3" for the real, restored 5-question set below.
        $old = DB::table('db_questions')->whereIn('code', ['DB1', 'DB2', 'DB3'])->whereNull('group_id')->get();
        foreach ($old as $q) {
            DB::table('db_questions')->where('id', $q->id)->update([
                'code' => $q->code . '_LEGACY',
                'is_active' => false,
                'updated_at' => now(),
            ]);
        }

        $questions = require __DIR__ . '/../data/restored_consensus_engine_data.php';
        foreach ($questions as $q) {
            // 28 Nov 2026 -- DB6 (Early Exit Mechanism) was added to this same data file so
            // KrTextsSeeder::rowsFor() can generate its kr_texts generically (see that file's
            // own doc-comment). It must NOT be created here too: DB6 already has its own
            // dedicated db_questions/options creation migration
            // (2026_11_27_000006_restore_early_exit_mechanism_as_db6.php), which runs later and
            // would otherwise collide with this unconditional insert on the unique `code`
            // constraint -- confirmed live (a fresh install duplicate-key-violated here the
            // moment DB6 was added to the array, before this guard was added).
            if ($q['code'] === 'DB6') continue;
            $qid = Str::uuid()->toString();
            DB::table('db_questions')->insert([
                'id' => $qid,
                'code' => $q['code'],
                'basket' => $q['basket'],
                'label' => $q['label'],
                'question_text' => $q['question_text'],
                'anchor_option_code' => $q['anchor_code'],
                'consensus_threshold' => $q['threshold'],
                'sequence' => (int) preg_replace('/\D/', '', $q['code']),
                'is_active' => true,
                'group_id' => null,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
            foreach ($q['options'] as $i => $opt) {
                DB::table('options')->insert([
                    'id' => Str::uuid()->toString(),
                    'question_id' => $qid,
                    'code' => $opt['code'],
                    'display_name' => $opt['name'],
                    'description' => $opt['desc'],
                    'deviance_score' => $opt['dev'],
                    'is_anchor' => $opt['code'] === $q['anchor_code'],
                    'is_anchor_compatible' => $opt['code'] === $q['anchor_code'],
                    'sequence' => $i + 1,
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);
            }
        }
    }

    public function down(): void
    {
        $newCodes = [];
        foreach (require __DIR__ . '/../data/restored_consensus_engine_data.php' as $q) {
            $newCodes[] = $q['code'];
        }
        DB::table('db_questions')->whereIn('code', $newCodes)->delete();
        DB::table('db_questions')->where('code', 'like', '%_LEGACY')->update([
            'code' => DB::raw("replace(code, '_LEGACY', '')"),
            'is_active' => true,
        ]);

        Schema::table('accord_records', function (Blueprint $table) { $table->dropColumn('charter_terms'); });
        Schema::table('valuation_votes', function (Blueprint $table) {
            $table->dropUnique(['group_id', 'member_id', 'round']);
            $table->unique(['group_id', 'member_id']);
            $table->dropColumn('round');
        });
        Schema::table('goal_assignments', function (Blueprint $table) { $table->dropColumn(['batna_target', 'batna_target_option_id']); });
        Schema::table('group_consensus', function (Blueprint $table) { $table->dropColumn(['cosine_signal', 'driver_decision', 'mass_position']); });
        Schema::table('db_questions', function (Blueprint $table) { $table->dropColumn('basket'); });
    }
};
