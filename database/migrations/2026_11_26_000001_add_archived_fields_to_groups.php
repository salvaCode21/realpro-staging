<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// 26 Nov 2026 -- owner decision: every group that voted before the 24 Nov restoration
// (identified by having votes against the now-inactive *_LEGACY DB questions) is dissolved and
// its members start fresh on the real 5-question DB basket, including groups already at a
// signed legal-document stage. Nothing is deleted (vote_history/votes/goal_assignments/
// accord_records/signed documents all stay as historical record, per this project's standing
// never-delete-audit-data rule) -- the group itself is just marked archived so nothing live
// reads it as current, and group_members/property_interests are reset so members re-enter the
// normal property-interest pipeline from scratch. See ResetLegacyConsensusGroups command.
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('groups', function (Blueprint $table) {
            $table->timestamp('archived_at')->nullable()->after('status');
            $table->string('archived_reason', 100)->nullable()->after('archived_at');
        });
    }

    public function down(): void
    {
        Schema::table('groups', function (Blueprint $table) {
            $table->dropColumn(['archived_at', 'archived_reason']);
        });
    }
};
