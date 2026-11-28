<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

// 27 Nov 2026 -- File 4's own audit (the authoritative V15 source), confirmed by re-reading the
// real cell directly: DB2's '(ix) Individual' option (deviance 0, "Neutral") is treated inline
// by the source file itself as warranting the same clarification/indeterminate handling DB2's
// 'x' ("Any other") and DB4's 'iii' ("Not in my knowledge") already correctly get -- the file's
// own real text: "IF vote = Neutral THEN clarification request... IF B2 vote = Neutral/
// Indeterminate THEN request definitive answer." A vote for "Individual" title here is an
// ambiguous, unspecified answer (parallel deeds, no real structure named), not a genuine
// competing position -- same class of miss as the earlier DB2 'x'/DB4 'iii' fixes, just missed
// a third time because this exact option wasn't checked.
return new class extends Migration
{
    public function up(): void
    {
        $db2Id = DB::table('db_questions')->where('code', 'DB2')->where('is_active', true)->whereNull('group_id')->value('id');
        if ($db2Id) {
            DB::table('options')->where('question_id', $db2Id)->where('code', 'ix')->update(['is_indeterminate' => true]);
        }
    }

    public function down(): void
    {
        $db2Id = DB::table('db_questions')->where('code', 'DB2')->where('is_active', true)->whereNull('group_id')->value('id');
        if ($db2Id) {
            DB::table('options')->where('question_id', $db2Id)->where('code', 'ix')->update(['is_indeterminate' => false]);
        }
    }
};
