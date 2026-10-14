<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

// 3 of the owner's 4 standing/exit tags (14 Oct 2026) already exist on this
// enum (reserve_list, waiting_list, exited) -- only the pending-approval
// state between "member requested exit" and "admin approved it" is new.
// Rejoin requests reuse the same request -> admin-approve pattern through
// this same column rather than a second new value.
// stake_confirmed_at: set when a member confirms their stake_pct during the
// new 'stake_reconciliation' stage (see groups.status fix) -- lets that
// screen know who's still pending.
return new class extends Migration
{
    public function up(): void
    {
        DB::statement('ALTER TABLE group_members DROP CONSTRAINT group_members_status_check');
        DB::statement("ALTER TABLE group_members ADD CONSTRAINT group_members_status_check CHECK (status IN (
            'active','waiting_list','reserve_list','exited','exit_request_pending'
        ))");

        Schema::table('group_members', function (Blueprint $table) {
            $table->timestamp('stake_confirmed_at')->nullable()->after('maq_accepted');
        });
    }

    public function down(): void
    {
        Schema::table('group_members', function (Blueprint $table) {
            $table->dropColumn('stake_confirmed_at');
        });

        DB::statement('ALTER TABLE group_members DROP CONSTRAINT group_members_status_check');
        DB::statement("ALTER TABLE group_members ADD CONSTRAINT group_members_status_check CHECK (status IN (
            'active','waiting_list','reserve_list','exited'
        ))");
    }
};
