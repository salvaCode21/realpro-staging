<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// 25 Nov 2026 -- found live, not assumed: mass_position (varchar(60), added 24 Nov 2026)
// crashes on insert the moment ConsensusEngineService::driverDecision() returns its
// MAJORITY_PUSH message ("Majority leads anchor by {gap}% — social proof of majority is the
// primary lever", ~83 chars) -- every other driver's message fits under 60, so this was never
// caught until a real MAJORITY_PUSH scenario actually ran a recompute. Pre-existing bug, not
// introduced by the 25 Nov deadline-chain build, but that build's own much more frequent
// recompute (KR2/BATNA/MAQ deadlines, Concept triggers) now hits this path far more often,
// which is how it surfaced. Widened generously rather than truncating the message.
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('group_consensus', function (Blueprint $table) {
            $table->string('mass_position', 160)->nullable()->change();
        });
    }

    public function down(): void
    {
        Schema::table('group_consensus', function (Blueprint $table) {
            $table->string('mass_position', 60)->nullable()->change();
        });
    }
};
