<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

// 27 Nov 2026 -- the 24 Nov 2026 restoration migration already inserted DB2's option 'd'
// (100% self-ownership) with deviance_score=-3 into any database it ran against, including
// production. Editing database/data/restored_consensus_engine_data.php alone only affects a
// FUTURE fresh migrate/seed -- it does not retroactively fix a row that migration already
// wrote. Corrected here to +4, per the owner's real source file (Consensus_Engine_v2_
// SingleAnchor.xlsx's own "Vote Matrix + Dev Scores" sheet), where self-ownership scores
// ABOVE the anchor's own +3, not negative -- a decisive, not-negotiating position, not
// ordinary dissent.
return new class extends Migration
{
    public function up(): void
    {
        DB::table('options')
            ->whereIn('question_id', function ($q) {
                $q->select('id')->from('db_questions')->where('label', 'Ownership Structure');
            })
            ->where('code', 'd')
            ->update(['deviance_score' => 4, 'updated_at' => now()]);
    }

    public function down(): void
    {
        DB::table('options')
            ->whereIn('question_id', function ($q) {
                $q->select('id')->from('db_questions')->where('label', 'Ownership Structure');
            })
            ->where('code', 'd')
            ->update(['deviance_score' => -3, 'updated_at' => now()]);
    }
};
