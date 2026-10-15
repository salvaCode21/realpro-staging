<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// Built 15 Oct 2026 per the owner's spec (CLAUDE.md Still Open #15, "Group-added questions"):
// "it can be floated by any property group member or admin and we can set rule that if 75%
// share vote agree to bring that question in db, admin populates it." The vote only gates
// whether admin should act -- it does not auto-create the db_questions row itself.
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('question_proposals', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->uuid('group_id');
            $table->uuid('proposed_by');
            $table->string('title', 100);
            $table->text('question_text');
            $table->enum('status', ['voting', 'approved', 'rejected', 'populated'])->default('voting');
            $table->uuid('populated_question_id')->nullable();
            $table->timestamps();

            $table->foreign('group_id')->references('id')->on('groups')->onDelete('cascade');
            $table->foreign('proposed_by')->references('id')->on('users')->onDelete('cascade');
            $table->foreign('populated_question_id')->references('id')->on('db_questions')->onDelete('set null');
        });

        Schema::create('question_proposal_votes', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->uuid('proposal_id');
            $table->uuid('member_id');
            $table->enum('vote', ['yes', 'no']);
            $table->timestamps();

            $table->foreign('proposal_id')->references('id')->on('question_proposals')->onDelete('cascade');
            $table->foreign('member_id')->references('id')->on('group_members')->onDelete('cascade');
            $table->unique(['proposal_id', 'member_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('question_proposal_votes');
        Schema::dropIfExists('question_proposals');
    }
};
