<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

// 27 Nov 2026 -- owner's direct correction, citing File 1's "3 — Pivot & KR Engine" sheet, row 3
// (DB-1) precisely: Column H ("Consensus Status") there is literally tagged "INDETERMINATE" (not
// "DEAL-BLOCKED"), Column I ("KR Level") is "L1 — Clarification", Column J ("KR Type") is
// "Definitive Position Request" -- a real, named, distinct category, triggered because one
// buyer's answer (e.g. "Cannot say") is itself ambiguous, separate from genuine disagreement.
// This was wrongly audited as "no condition exists anywhere" -- it does, and it is buildable:
// an option can be marked indeterminate, and a question with any current indeterminate vote gets
// its own distinct group-wide broadcast (see ConsensusEngineService::tally()'s new
// has_indeterminate_vote flag and FireGoalEngine.php/ConsensusTimelineService's new broadcast).
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('options', function (Blueprint $table) {
            $table->boolean('is_indeterminate')->default(false)->after('is_anchor_compatible');
        });

        // The one real option in the live catalog that is genuinely indeterminate (not merely
        // non-anchor) -- confirmed by grep across restored_consensus_engine_data.php: DB2's 'x'
        // "Any other", description "Unspecified -- platform requests clarification."
        $db2Id = DB::table('db_questions')->where('code', 'DB2')->where('is_active', true)->whereNull('group_id')->value('id');
        if ($db2Id) {
            DB::table('options')->where('question_id', $db2Id)->where('code', 'x')->update(['is_indeterminate' => true]);
        }
    }

    public function down(): void
    {
        Schema::table('options', function (Blueprint $table) {
            $table->dropColumn('is_indeterminate');
        });
    }
};
