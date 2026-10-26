<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// Oversubscription-capping fix, 26 Oct 2026 -- approveInterest() previously flat-rejected
// (422) any request that would push a property's group past 100% stake. It now caps the
// request to whatever room remains instead (same min() pattern StakeFillController already
// uses), but that has to be visible, not a silent substitution -- this column records what
// was actually approved whenever it differs from requested_stake_pct, alongside the existing
// vote_history record and the admin's own flash message.
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('property_interests', function (Blueprint $table) {
            $table->decimal('approved_stake_pct', 5, 2)->nullable()->after('requested_stake_pct');
        });
    }

    public function down(): void
    {
        Schema::table('property_interests', function (Blueprint $table) {
            $table->dropColumn('approved_stake_pct');
        });
    }
};
