<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// Form Your own Group, corrected 26 Oct 2026. The 25 Oct build was a one-shot submission
// against a single property (full roster required up front, Invest-only). Corrected per the
// owner's direct instructions:
//  (1) Incremental roster -- the lead's own identity is taken from their own verified account
//      (never re-typed/re-trusted from the client); other members' name/mobile/pledged % are
//      requested but not required at submission, and can be added/completed later via
//      addMember()/updateMember(), before or after admin's initial admission.
//  (2) The group can act across any of the 8 chooser products, not just Invest -- each
//      specific action the group takes is its own row in the new self_formed_group_actions
//      table, so the original 1:1 proposal<->property tie is relaxed to 1:many
//      proposal<->action. The existing self_formed_group_proposals/_members tables stay as the
//      group's own durable identity + roster (correcting in place, not rebuilt from zero).
//  (3) Per-action timing -- self_formed_group_actions carries its own window_started_at/
//      warning_sent_at/grace_deadline_at, started fresh at THAT action's own initiation, not a
//      single group-wide clock.
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('self_formed_group_proposal_members', function (Blueprint $table) {
            $table->string('name', 150)->nullable()->change();
            $table->string('mobile', 20)->nullable()->change();
            $table->decimal('pledged_stake_pct', 5, 2)->nullable()->change();
            $table->boolean('is_lead')->default(false)->after('pledged_stake_pct');
        });

        Schema::table('self_formed_group_proposals', function (Blueprint $table) {
            // The lead's own declared combined share -- usable even while the rest of the
            // roster is still incomplete (unnamed/unpledged members), since the roster no
            // longer has to be filled out in full before the lead can submit at all.
            $table->decimal('declared_total_stake_pct', 5, 2)->nullable()->after('status');
        });

        Schema::create('self_formed_group_actions', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->uuid('proposal_id'); // self_formed_group_proposals.id -- "the group"
            // One of the 8 GrowthStory.vue product keys this group is acting under for this
            // specific action (invest/create_value/restructure/free_up/divest/exit/reinvest --
            // "form_group" itself excluded, it's this mechanism).
            $table->string('action_type', 30);
            $table->uuid('target_property_id')->nullable();
            $table->decimal('declared_combined_stake_pct', 5, 2);
            $table->enum('status', ['in_progress', 'warned', 'eliminated', 'completed'])->default('in_progress');
            $table->timestamp('window_started_at')->nullable();
            $table->timestamp('warning_sent_at')->nullable();
            $table->timestamp('grace_deadline_at')->nullable();
            $table->timestamp('eliminated_at')->nullable();
            $table->timestamp('completed_at')->nullable();
            $table->string('status_note', 255)->nullable();
            $table->timestamps();

            $table->foreign('proposal_id')->references('id')->on('self_formed_group_proposals')->cascadeOnDelete();
            $table->foreign('target_property_id')->references('id')->on('properties')->nullOnDelete();
            $table->index(['status', 'window_started_at']);
        });

        // Per-member inner-layer completion for one specific action -- only a matched
        // (user_id not null) roster member can get a row here, since only a real user account
        // can personally complete that action type's own normal process.
        Schema::create('self_formed_group_action_members', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->uuid('action_id');
            $table->uuid('member_id'); // self_formed_group_proposal_members.id
            $table->boolean('inner_layer_complete')->default(false);
            $table->timestamp('completed_at')->nullable();
            $table->timestamps();

            $table->foreign('action_id')->references('id')->on('self_formed_group_actions')->cascadeOnDelete();
            $table->foreign('member_id')->references('id')->on('self_formed_group_proposal_members')->cascadeOnDelete();
            $table->unique(['action_id', 'member_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('self_formed_group_action_members');
        Schema::dropIfExists('self_formed_group_actions');

        Schema::table('self_formed_group_proposals', function (Blueprint $table) {
            $table->dropColumn('declared_total_stake_pct');
        });

        Schema::table('self_formed_group_proposal_members', function (Blueprint $table) {
            $table->dropColumn('is_lead');
        });
    }
};
