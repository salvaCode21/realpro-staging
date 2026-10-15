<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// Built 15 Oct 2026 -- resolves the Discover.vue/Properties.vue duplication (CLAUDE.md Still
// Open #15): both are intentional, by owner's own confirmation -- the swipe/gamified Discover
// for Gen-Z-style users, the plain Properties/Browse for millennial-style users. This is the
// stored preference that decides which one "Browse properties" actually sends someone to.
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->enum('ui_flow_preference', ['classic', 'swipe'])->nullable()->after('joint_preference');
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn('ui_flow_preference');
        });
    }
};
