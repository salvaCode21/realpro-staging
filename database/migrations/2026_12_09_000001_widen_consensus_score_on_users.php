<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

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
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->decimal('consensus_score', 10, 2)->default(0)->change();
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->decimal('consensus_score', 5, 2)->default(0)->change();
        });
    }
};
