<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

// "Exit Your Investment" -- real gap closed 26 Oct 2026, from the owner's own worked example.
// Until now, claim()/autoDistribute() computed buyer_pays_inr (full agreed value) and
// seller_net_inr (reduced by any DB3 penalty) but the DIFFERENCE -- the penalty amount --
// simply vanished in the model: nothing computed it as a number owed to anyone, nothing
// distributed it. Owner's exact correction: a DB3 penalty is the exiting member's own
// compensation TO the remaining existing shareholders (every active member other than the
// exiting one, as they stood immediately before the exit), split proportionate to THEIR OWN
// pre-exit stake_pct -- independent of who ends up buying the vacated stake. Confirmed
// directly by the owner: this applies always (claim or auto-distribute), and a remaining
// shareholder who is ALSO the buyer still collects their own proportionate penalty cut on top
// of whatever they pay to buy.
//
// Also adds the real confirmation/signature gate the owner asked for directly: claim()/
// autoDistribute() now only DETERMINE the terms (who owes what, who receives what) and
// generate the unsigned "minutes of sale" PDF -- the actual group_members stake transfer is
// deferred until every required signer (the exiting member + every buyer_breakdown/
// penalty_breakdown member) has signed via the new group_exit_signatures table (migration
// 2026_10_26_000005). Collapses the old 'claimed'/'distributed' terminal statuses into a single
// 'pending_signatures' stage (the buyer_breakdown/auto_distributed/claimed_by_member_id columns
// already capture which mechanism determined the buyer, so the status value's only job now is
// tracking lifecycle stage) plus a new terminal 'completed' status, set once the transfer
// actually executes. Safe to redefine outright (not additive) since this table has never
// shipped -- nothing has been committed/deployed yet this whole build.
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('group_member_exits', function (Blueprint $table) {
            // Total penalty owed by the exiting member, in INR -- agreed_value_inr -
            // seller_net_inr. Null whenever seller_net_inr itself is null (no agreed value on
            // file) or the resolved DB3 rule carries no penalty (seller_net_multiplier === 1.0)
            // or is free-market (seller_net_multiplier === null) -- never fabricated.
            $table->decimal('penalty_amount_inr', 12, 2)->nullable()->after('seller_net_inr');

            // One entry per remaining active member (every active group_members row other than
            // the exiting one, AS THEY STOOD immediately before this exit -- the claimer/buyer
            // included, since the penalty split is based on who held stake before the exit, not
            // on who ends up buying): {member_id, label, stake_pct_before_exit,
            // penalty_share_inr}. Null until claim()/autoDistribute() determines it.
            $table->json('penalty_breakdown')->nullable()->after('penalty_amount_inr');

            // Who owes what for the vacated stake. claim(): a single entry, the claimer, for
            // the FULL vacated stake_pct/buyer_pays_inr. autoDistribute(): one entry per
            // remaining member, their proportionate PORTION of the vacated stake_pct and the
            // INR owed for just that portion. {member_id, label, portion_of_vacated_stake_pct,
            // amount_owed_inr}.
            $table->json('buyer_breakdown')->nullable()->after('penalty_breakdown');

            // Null until every required signer (exiting member + union of buyer_breakdown/
            // penalty_breakdown member_ids) has signed via group_exit_signatures -- the actual
            // group_members stake transfer happens exactly once, the moment this gets set.
            $table->timestamp('stake_transferred_at')->nullable()->after('buyer_breakdown');

            // Same convention as the other 3 legal-document stages (accord_records/
            // group_deal_records/group_registration_records) -- generated immediately once the
            // buyer/penalty split is determined, re-rendered after every signature, and once
            // more when the transfer executes.
            $table->string('pdf_url', 500)->nullable()->after('stake_transferred_at');
            $table->timestamp('pdf_generated_at')->nullable()->after('pdf_url');
        });

        DB::statement('ALTER TABLE group_member_exits DROP CONSTRAINT group_member_exits_status_check');
        DB::statement("ALTER TABLE group_member_exits ADD CONSTRAINT group_member_exits_status_check CHECK (status IN (
            'unresolved_routed_to_restructure','open_for_claim','pending_signatures','completed'
        ))");
    }

    public function down(): void
    {
        DB::statement('ALTER TABLE group_member_exits DROP CONSTRAINT group_member_exits_status_check');
        DB::statement("ALTER TABLE group_member_exits ADD CONSTRAINT group_member_exits_status_check CHECK (status IN (
            'unresolved_routed_to_restructure','open_for_claim','claimed','distributed'
        ))");

        Schema::table('group_member_exits', function (Blueprint $table) {
            $table->dropColumn(['penalty_amount_inr', 'penalty_breakdown', 'buyer_breakdown', 'stake_transferred_at', 'pdf_url', 'pdf_generated_at']);
        });
    }
};
