<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// "Exit Your Investment" -- 26 Oct 2026, corrected 26 Oct 2026 (penalty direction + an
// automatic 7-day claim window). Un-inerts GrowthStory.vue's 7th product card. A member
// initiates exiting their own stake; the group's resolved DB2 (Early Exit Mechanism --
// channel/sequence) and DB3 (Distress Exit Mechanism -- net-proceeds modifier) answers decide
// the channel and price (see App\Services\ExitTermsResolver). One row per exit attempt (not
// per group/member) since a member could, in principle, exit, rejoin later via a fresh
// property_interests approval, and exit again -- each attempt gets its own row and its own
// resolution.
//
// agreed_value_inr/buyer_pays_inr/seller_net_inr are snapshotted at initiation, read fresh from
// groups.property_cost/group_members.stake_inr -- not re-derived later, same discipline as the
// db2/db3 snapshot columns below. buyer_pays_inr always equals agreed_value_inr (the owner's
// own correction: the buyer never pays more or less than the full agreed/planned disposal
// value); seller_net_inr is agreed_value_inr * ExitTermsResolver's seller_net_multiplier (null
// when neither groups.property_cost nor the member's own stake_inr is known -- never
// fabricated). No real payment/escrow rail exists in this app yet (escrow_records is designed
// but unimplemented -- CLAUDE.md Still Open #7), so these are informational figures only: what
// should change hands under the resolved terms, not an actual funds movement this code
// performs.
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('group_member_exits', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->uuid('group_id');
            $table->uuid('exiting_member_id'); // group_members.id at the moment of exit
            $table->uuid('exiting_user_id');
            $table->decimal('stake_pct', 5, 2); // the % being exited, snapshotted at initiation

            // Snapshot of the resolved DB2/DB3 answers at the moment this exit was initiated --
            // read fresh from group_consensus, not re-derived later, so a later vote change on
            // an unrelated matter can never retroactively alter an exit already in progress.
            $table->string('db2_option_code', 5)->nullable();
            $table->string('db3_option_code', 5)->nullable();
            $table->string('channel_label', 150)->nullable();
            $table->string('seller_net_rule', 30)->nullable(); // ExitTermsResolver rule key
            $table->string('seller_net_label', 220)->nullable();

            // The owner's own corrected model (26 Oct 2026): the buyer always pays the full
            // agreed/planned disposal value; only the exiting member's own net proceeds ever
            // change. buyer_pays_inr === agreed_value_inr always (kept as its own column for a
            // clear, self-explaining read on screen/in PDFs rather than one shared field).
            $table->decimal('agreed_value_inr', 12, 2)->nullable();
            $table->decimal('buyer_pays_inr', 12, 2)->nullable();
            $table->decimal('seller_net_inr', 12, 2)->nullable();

            // unresolved_routed_to_restructure: DB2/DB3 weren't both resolved -- routed to the
            //   existing Restructure Your Asset flow instead of running the matrix at all.
            // open_for_claim: notice floated, waiting for a group member to claim within the
            //   claim window (see claim_deadline_at) or for it to be distributed proportionately
            //   once that window closes (automatically, or earlier by admin's own judgment).
            // claimed: another active member bought the vacated stake.
            // distributed: nobody claimed it (automatically once the window closed, or admin
            //   acted early); split proportionately among the remaining active members instead.
            $table->enum('status', ['unresolved_routed_to_restructure', 'open_for_claim', 'claimed', 'distributed'])
                ->default('open_for_claim');

            // Real automatic 7-day claim window, 26 Oct 2026 -- replaces the earlier admin-only
            // manual-judgment-call mechanism per the owner's own direct instruction ("it is to
            // be fixed by you"). Set at store() time to now()+7 days for an open_for_claim row
            // only (never for unresolved_routed_to_restructure, which isn't waiting on a claim
            // at all). CheckExitClaimWindow compares this timestamp directly
            // (`claim_deadline_at <= now()`) rather than any diffIn*() call -- deliberately
            // avoiding the exact signed-Carbon-difference bug already found and fixed twice
            // elsewhere this session (Check48hrWindow.php, CheckSelfFormedGroupActionWindow.php).
            $table->timestamp('claim_deadline_at')->nullable();
            $table->boolean('auto_distributed')->default(false);

            $table->uuid('claimed_by_member_id')->nullable();
            $table->timestamp('claimed_at')->nullable();
            $table->timestamp('resolved_at')->nullable();
            $table->uuid('notice_message_id')->nullable(); // the group_messages row floated to the group
            $table->timestamps();

            $table->foreign('group_id')->references('id')->on('groups')->cascadeOnDelete();
            $table->foreign('exiting_member_id')->references('id')->on('group_members')->cascadeOnDelete();
            $table->foreign('exiting_user_id')->references('id')->on('users')->cascadeOnDelete();
            $table->foreign('claimed_by_member_id')->references('id')->on('group_members')->nullOnDelete();
            $table->foreign('notice_message_id')->references('id')->on('group_messages')->nullOnDelete();
            $table->index(['group_id', 'status']);
            $table->index(['status', 'claim_deadline_at']); // CheckExitClaimWindow's own scan
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('group_member_exits');
    }
};
