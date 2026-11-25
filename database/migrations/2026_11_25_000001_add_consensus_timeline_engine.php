<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

// 25 Nov 2026 -- the deadline-driven closure chain the owner specified this session:
// window close -> 3-day wait -> KR2 (its own GOAL round, real round=3) -> 3-day response ->
// 3-day wait -> BATNA -> 5-day response -> MAQ -> (fail) reserve rigid members -> share-increase
// or a transparent, re-firing "consensus not succeeding" notice. Plus Concept (i)/(ii), the
// proactive sub-coalition self-fund invitation, checked on every recompute once >=40% of the
// property's stake is tendered.
//
// 'kr2_pending'/'batna_pending' are the real "waiting for the clock (or an early member
// request) to fire the next stage" states -- 'kr2'/'batna'/'maq' already existed in the enum
// but, until now, carried no real timing/content of their own for kr2 specifically.
// 'consensus_stalled' is new: MAQ failed, the vacated stake gap wasn't closed, and the group
// has been told so, transparently, including members already on Reserve.
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('groups', function (Blueprint $table) {
            // Stamped every time the group enters a new stage of this clock -- the deadline
            // jobs compare now() against this, not against updated_at (which churns for
            // unrelated reasons, e.g. a member's own vote write elsewhere touching the row).
            $table->timestamp('stage_entered_at')->nullable();
        });

        DB::statement('ALTER TABLE groups DROP CONSTRAINT groups_status_check');
        DB::statement("ALTER TABLE groups ADD CONSTRAINT groups_status_check CHECK (status IN (
            'forming','active','voting','polis_shown','doodle_shown','window_open',
            'window_closed','goal_fired','kr2_pending','kr2','batna_pending','batna','maq',
            'consensus_stalled','stake_reconciliation','valuation','purchase_vote',
            'seller_discussion','llp_formation','agreement','complete'
        ))");

        // Append-only audit trail of every automatic/early-requested stage transition and
        // notification this clock fires -- same "never silent, always traceable" convention
        // as vote_history elsewhere in this app. Deliberately NOT deduplicated: a repeated
        // stall-notice refire, or a concept-trigger hit that recurs on a later recompute, is
        // its own distinct logged row every time (owner's own explicit instruction).
        Schema::create('consensus_timeline_events', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->uuid('group_id');
            $table->string('event_type', 40); // kr2_triggered, kr2_early_request, batna_triggered,
            // batna_early_request, maq_triggered, maq_failed_reserved, stall_notice,
            // stall_notice_refire, share_increase_resolved_stall
            $table->uuid('question_id')->nullable();
            $table->json('detail')->nullable();
            $table->timestamp('created_at')->useCurrent();

            $table->foreign('group_id')->references('id')->on('groups')->onDelete('cascade');
            $table->index(['group_id', 'created_at']);
        });

        // Every qualifying Concept (i)/(ii) hit, logged every time it's checked and matches --
        // never deduplicated against an earlier identical hit, per the owner's own instruction
        // ("That shall be another event offer. We shall send that also with event detailing.").
        Schema::create('concept_trigger_events', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->uuid('group_id');
            $table->string('concept', 5); // 'i' or 'ii'
            $table->uuid('excluded_question_id')->nullable();
            $table->uuid('excluded_member_id')->nullable();
            $table->json('member_ids'); // the aligned sub-coalition this hit is addressed to
            $table->decimal('combined_stake_pct', 5, 2);
            $table->timestamp('created_at')->useCurrent();

            $table->foreign('group_id')->references('id')->on('groups')->onDelete('cascade');
            $table->index(['group_id', 'created_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('concept_trigger_events');
        Schema::dropIfExists('consensus_timeline_events');

        DB::statement('ALTER TABLE groups DROP CONSTRAINT groups_status_check');
        DB::statement("ALTER TABLE groups ADD CONSTRAINT groups_status_check CHECK (status IN (
            'forming','active','voting','polis_shown','doodle_shown','window_open',
            'window_closed','goal_fired','kr2','batna','maq','stake_reconciliation',
            'valuation','purchase_vote','seller_discussion','llp_formation',
            'agreement','complete'
        ))");

        Schema::table('groups', function (Blueprint $table) {
            $table->dropColumn('stage_entered_at');
        });
    }
};
