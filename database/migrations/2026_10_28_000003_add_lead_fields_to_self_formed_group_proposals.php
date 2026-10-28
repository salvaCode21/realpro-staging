<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// 28 Oct 2026 -- owner's own report: the Form Your own Group "Proceed to Create" page was
// missing the lead's own name/mobile/email/willingness-to-invest fields entirely (not a login
// redirect bug -- confirmed live with a real authenticated session, the route itself returns
// 200 cleanly; the page genuinely never rendered these 4 fields, which read as "asking a
// logged-in member to log in" since none of their own known details were shown at all).
// `lead_willingness_to_invest` is new -- no existing column captures this (distinct from the
// generic profile-level `investment_interest`, since this is a per-proposal declaration, not a
// standing profile attribute). The lead's name/mobile/email themselves are NOT duplicated here
// -- they're read live from `users` and shown pre-filled; email is written back to `users.email`
// if the lead fills a previously-blank one.
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('self_formed_group_proposals', function (Blueprint $table) {
            $table->string('lead_willingness_to_invest', 255)->nullable()->after('declared_total_stake_pct');
        });
    }

    public function down(): void
    {
        Schema::table('self_formed_group_proposals', function (Blueprint $table) {
            $table->dropColumn('lead_willingness_to_invest');
        });
    }
};
