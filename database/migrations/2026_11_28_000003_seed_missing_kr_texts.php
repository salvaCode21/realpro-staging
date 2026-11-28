<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Database\Seeders\KrTextsSeeder;

// 28 Nov 2026 -- CRITICAL, found live during the owner's own first full-flow production
// check ("not throwing voting, no KR"). Started as a narrow fix for DB6 (Early Exit
// Mechanism, restored this session as a real 6th deal-breaker question) having zero
// kr_texts rows -- but tracing WHY surfaced a far bigger gap, confirmed by reading every
// migration in this repo (`grep -rl kr_texts database/migrations/` before this file existed
// returned only the table-creation migration): no migration has EVER inserted kr_texts
// content for ANY question (DB1-5, MH1-8, MI1-10, VAL) -- the only writer is
// KrTextsSeeder::run(), and the only thing that ever calls a seeder's run() is
// `php artisan db:seed`, which this project's own real deploy routine (git pull -> composer
// install -> migrate --force -> npm run build) has NEVER included. Confirmed live: a fresh
// database built via `migrate --force` ALONE (the real production deploy path, reproduced
// exactly) ends up with a `kr_texts` table that has however many rows production's own history
// happens to hold already -- and if that number is zero for the current 24-Nov-restoration
// question set (plausible: db:seed is a mechanism introduced BY that same restoration, and
// nothing in this project's deploy history before today ever ran it), then EVERY voter on
// EVERY question -- not just DB6 -- would silently never receive a GOAL/KR message, exactly
// matching the owner's own report (iv)/(v) far more completely than the original, DB6-only
// diagnosis.
//
// Fixed generally, not just for DB6: seeds kr_texts for ANY live question (by question_id)
// that currently has zero rows, using KrTextsSeeder::rowsFor() -- the exact same generator a
// full `db:seed` reseed uses, so a migrate-only production deploy and a dev/test db:seed
// reset can never produce different content. Idempotent per-question (checks
// `where('question_id', ...)->exists()` before inserting), so re-running this migration (or
// running it after a db:seed has already populated some/all questions) never duplicates rows,
// and it correctly fills in ONLY whichever questions are actually still empty -- whether
// that's just DB6, or (if the bigger hypothesis above is right) the entire catalog.
return new class extends Migration
{
    public function up(): void
    {
        $questionDefs = require database_path('data/restored_consensus_engine_data.php');
        $liveQuestions = DB::table('db_questions')->get()->keyBy('code');

        foreach ($questionDefs as $def) {
            $live = $liveQuestions[$def['code']] ?? null;
            if (!$live) continue;
            if (DB::table('kr_texts')->where('question_id', $live->id)->exists()) continue;

            $rows = KrTextsSeeder::rowsFor($def, $live);
            if ($rows) DB::table('kr_texts')->insert($rows);
        }

        // GOAL-V (Valuation) -- same generic-but-separate handling KrTextsSeeder::run() itself
        // uses, since VAL isn't part of the DB/MH/MI question-definition array.
        if ($val = $liveQuestions['VAL'] ?? null) {
            if (!DB::table('kr_texts')->where('question_id', $val->id)->exists()) {
                DB::table('kr_texts')->insert(KrTextsSeeder::row('V', $val->id, null, 'GOAL-V -- Valuation Question Guidance',
                    "VALUATION QUESTION -- GOAL GUIDANCE\n[VOTER_NAME], the group is deciding how the property will be valued when any member exits or the group sells.\n\n"
                    ."Current group VAL consensus: [CONSENSUS_PCT] | Threshold: 80%\n\nGroup votes: [GROUP_VOTES]\n\n"
                    ."At your [STAKE_PCT] stake ([STAKE_INR]), the valuation method directly determines how much you receive if you exit.\n\n"
                    ."Key consideration: a pre-agreed method avoids disputes at the worst possible time -- when someone needs to exit urgently."));
            }
        }
    }

    public function down(): void
    {
        // Deliberately a no-op: this migration only ever fills in kr_texts rows that were
        // genuinely missing (per-question, checked before insert) -- there is no reliable way
        // to tell its own inserts apart from a later db:seed's identical regeneration of the
        // same content, so rolling back would risk deleting rows this migration didn't create.
    }
};
