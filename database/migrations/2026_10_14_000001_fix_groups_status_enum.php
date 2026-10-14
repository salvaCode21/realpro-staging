<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

// Live writers already use 5 values the original 13-value enum never had:
// WindowController::submit()/AdminController::closeWindow() -> 'window_closed',
// triggerKr2() -> 'kr2', triggerValuation() -> 'valuation', triggerLlp() ->
// 'llp_formation'. Each throws a real CHECK-constraint error the moment that
// code path runs (confirmed 13 Oct 2026, see CLAUDE.md Still Open #5/#14).
// recordGo()'s 'communications' write is handled separately in app code
// (switched to the already-valid 'agreement', matching what purchaseVoteSubmit()
// already sets automatically) rather than added here, since nothing needs a
// sixth value for the same event.
// 'stake_reconciliation' is new: the group's own >100%/<100% stake cleanup
// stage, triggered once n-1 of the group's DB questions reach consensus
// (owner-agreed 14 Oct 2026), sitting between MAQ and Valuation Q.
return new class extends Migration
{
    public function up(): void
    {
        DB::statement('ALTER TABLE groups DROP CONSTRAINT groups_status_check');
        DB::statement("ALTER TABLE groups ADD CONSTRAINT groups_status_check CHECK (status IN (
            'forming','active','voting','polis_shown','doodle_shown','window_open',
            'window_closed','goal_fired','kr2','batna','maq','stake_reconciliation',
            'valuation','purchase_vote','seller_discussion','llp_formation',
            'agreement','complete'
        ))");
    }

    public function down(): void
    {
        DB::statement('ALTER TABLE groups DROP CONSTRAINT groups_status_check');
        DB::statement("ALTER TABLE groups ADD CONSTRAINT groups_status_check CHECK (status IN (
            'forming','active','voting','polis_shown','doodle_shown','window_open',
            'goal_fired','batna','maq','purchase_vote','seller_discussion','agreement','complete'
        ))");
    }
};
