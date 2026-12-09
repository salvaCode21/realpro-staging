<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

// 9 Dec 2026 -- real production bug, found live: users.consensus_score was decimal(5,2),
// a hard ceiling of 999.99. A real account already at 950.00 crashed the moment it tried
// to add the usual +150 vote XP (950+150=1100 > 999.99) -- and since that XP write sits
// inside the SAME database transaction as the vote itself (VoteController::store()), the
// crash rolled back the vote too, not just the score. Any real user whose score climbs
// near 1000 would hit this on their very next login/profile-save/vote, silently losing
// that action. Widened to decimal(10,2) (max ~99,999,999.99) -- this is a purely cosmetic
// XP/gamification number (shown on the dashboard, never money or stake), so there's no
// reason to ever cap it; widening is the correct fix, not capping someone's real earned
// score.
// Raw SQL rather than Schema::change() -- this app doesn't have doctrine/dbal installed,
// which Laravel's column-change helper can depend on; a direct ALTER COLUMN TYPE is the
// standard, certain way to widen a decimal column on Postgres and needs no such package.
return new class extends Migration
{
    public function up(): void
    {
        DB::statement('ALTER TABLE users ALTER COLUMN consensus_score TYPE DECIMAL(10,2)');
    }

    public function down(): void
    {
        DB::statement('ALTER TABLE users ALTER COLUMN consensus_score TYPE DECIMAL(5,2)');
    }
};
