<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// 2 Dec 2026 -- "Exit Your Investment has no real third-party/Platform buyer mechanism -- only
// an existing member claiming or absorbing proportionately": owner's own exact build spec --
// an exit's vacated stake may be relisted to OUTSIDE (non-group-member) investors, but only
// through admin approval, reusing the existing Restructure Your Asset (part_sale) listing
// shape: the exiting member's vacated % is "the % to be sold," the rest of the property is
// simply not part of this listing at all (it's still owned by the group's own remaining
// members, unaffected). The one real difference from an ordinary part_sale listing: for 14
// days after admin approval, a new investor who takes it does NOT get a fresh KR1-style vote --
// they accept the group's own already-resolved DB/MH/MI terms as fixed (the "seller" here being
// the group's own resolved position, not a literal person), same as how a part_sale/divest
// listing's buyer accepts the existing group's terms. If nobody takes it within 14 days, the
// fixed-terms shortcut simply lapses -- a later joiner on the same still-open listing votes
// fresh like any other late-joining member (item 27's own existing, unmodified behavior).
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('properties', function (Blueprint $table) {
            $table->uuid('relisting_of_exit_id')->nullable()->after('listing_intent');
            $table->foreign('relisting_of_exit_id')->references('id')->on('group_member_exits')->nullOnDelete();
        });

        Schema::table('group_member_exits', function (Blueprint $table) {
            // requested -> approved|rejected. Null = never asked for an outside-buyer relisting
            // at all (the exit may still be claimed/distributed internally regardless).
            $table->string('relisting_status', 20)->nullable()->after('status');
            $table->uuid('relisting_requested_by')->nullable()->after('relisting_status');
            $table->timestamp('relisting_requested_at')->nullable()->after('relisting_requested_by');
            $table->uuid('relisting_decided_by')->nullable()->after('relisting_requested_at');
            $table->timestamp('relisting_decided_at')->nullable()->after('relisting_decided_by');
            $table->uuid('relisted_property_id')->nullable()->after('relisting_decided_at');
            // Admin-approval time + 14 days -- the window in which a new investor accepts the
            // group's existing resolved DB/MH/MI terms as fixed, no fresh vote.
            $table->timestamp('fixed_terms_deadline_at')->nullable()->after('relisted_property_id');

            $table->foreign('relisting_requested_by')->references('id')->on('group_members')->nullOnDelete();
            $table->foreign('relisting_decided_by')->references('id')->on('users')->nullOnDelete();
            $table->foreign('relisted_property_id')->references('id')->on('properties')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('group_member_exits', function (Blueprint $table) {
            $table->dropForeign(['relisting_requested_by']);
            $table->dropForeign(['relisting_decided_by']);
            $table->dropForeign(['relisted_property_id']);
            $table->dropColumn([
                'relisting_status', 'relisting_requested_by', 'relisting_requested_at',
                'relisting_decided_by', 'relisting_decided_at', 'relisted_property_id',
                'fixed_terms_deadline_at',
            ]);
        });

        Schema::table('properties', function (Blueprint $table) {
            $table->dropForeign(['relisting_of_exit_id']);
            $table->dropColumn('relisting_of_exit_id');
        });
    }
};
