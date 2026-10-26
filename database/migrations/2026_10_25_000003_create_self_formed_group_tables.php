<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// "Form Your own Group" -- 25 Oct 2026. Scoped to the "forming a group for investing" case
// only (property already listed on the platform; the "already have a property spotted"
// variant stays out of scope for this pass, per the owner's own instruction). An organizer
// picks a real listed property and submits a full roster (name/mobile/email/pledged %) in one
// go; admin reviews before anything real is created, same gate pattern as every other
// admin-approved flow in this app (seller listings, resource providers, question proposals).
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('self_formed_group_proposals', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->uuid('property_id');
            $table->uuid('proposed_by_user_id');
            // Filled only at admin approval -- lets AdminController::permitGroup() cheaply
            // check "did this group originate from a self-formed proposal" without a join.
            $table->uuid('group_id')->nullable();
            $table->enum('status', ['pending', 'approved', 'rejected'])->default('pending');
            $table->timestamps();

            $table->foreign('property_id')->references('id')->on('properties')->cascadeOnDelete();
            $table->foreign('proposed_by_user_id')->references('id')->on('users')->cascadeOnDelete();
            $table->foreign('group_id')->references('id')->on('groups')->nullOnDelete();
        });

        Schema::create('self_formed_group_proposal_members', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->uuid('proposal_id');
            $table->string('name', 150);
            $table->string('mobile', 20);
            $table->string('email', 150)->nullable();
            $table->decimal('pledged_stake_pct', 5, 2);
            // Matched to a real, already-registered user by phone at admin-approval time;
            // stays null for anyone who hasn't registered yet -- they're simply not seeded
            // into group_members until they do.
            $table->uuid('user_id')->nullable();
            $table->timestamps();

            $table->foreign('proposal_id')->references('id')->on('self_formed_group_proposals')->cascadeOnDelete();
            $table->foreign('user_id')->references('id')->on('users')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('self_formed_group_proposal_members');
        Schema::dropIfExists('self_formed_group_proposals');
    }
};
