<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// 27 Nov 2026 -- group_member_exits.db2_option_code was named for the question code it used to
// read ('DB2'); now that the real channel-governing question has moved to DB6 (see migration
// 2026_11_27_000006), the old name actively misleads -- DB2 now means "Ownership Structure".
// Renamed rather than left stale, matching the owner's own "clean build, no connection to the
// old build" instruction. db3_option_code is untouched -- DB3 (Distress Exit Mechanism) did not
// move.
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('group_member_exits', function (Blueprint $table) {
            $table->renameColumn('db2_option_code', 'channel_option_code');
        });
    }

    public function down(): void
    {
        Schema::table('group_member_exits', function (Blueprint $table) {
            $table->renameColumn('channel_option_code', 'db2_option_code');
        });
    }
};
