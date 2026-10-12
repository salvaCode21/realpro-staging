<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// Supports the Pvt Ltd guidance condition: "if voter is a pvt limited OR if option
// of a question is Pvt ltd" -- the second half (option=(e)) already has real data
// via vote_history; this column is the first half. NOT YET captured anywhere in the
// UI (ProfileSetup.vue asks 3 questions today, none about entity type) -- defaults
// to 'individual' until that capture point is built, flagged rather than guessed at.
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->string('entity_type', 20)->default('individual')->after('investment_interest');
            // values in use: individual, pvt_ltd, llp, huf, other
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn('entity_type');
        });
    }
};
