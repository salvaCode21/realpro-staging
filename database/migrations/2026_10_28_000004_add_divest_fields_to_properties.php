<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// 28 Oct 2026 -- Divest ("Divest Your Group Property"), owner's own words: "Divest is for
// whole group owned sale" -- a group collectively selling the entire property they already
// co-own, distinct from a single member's own partial exit (which stays scoped to the real
// GroupExitController flow, not this). Reuses the existing Seller Listing Pipeline Stage 1/2/3
// pages (new `listing_intent='divest'` value, same pattern as 'lease'/'part_sale') rather than
// a parallel flow. `source_property_id` records which real, already-owned WeGrowTogetherr
// property this divest listing was auto-filled from, when the lead answered "Yes, acquired on
// WeGrowTogetherr" and picked it from their own eligible list -- nullable, since a divest
// listing can also be filled manually (the "No" branch).
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('properties', function (Blueprint $table) {
            $table->uuid('source_property_id')->nullable()->after('listing_intent');
            $table->foreign('source_property_id')->references('id')->on('properties')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('properties', function (Blueprint $table) {
            $table->dropForeign(['source_property_id']);
            $table->dropColumn('source_property_id');
        });
    }
};
