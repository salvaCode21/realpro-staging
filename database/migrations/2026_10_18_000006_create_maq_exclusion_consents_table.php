<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// MAQ methodology rebuild, 18 Oct 2026 -- owner's corrected spec (see CLAUDE.md Still Open #23):
// excluding a dissenter's stake from a DB question's consensus math is only ever a HYPOTHETICAL
// trial calculation until the group's remaining (non-excluded) active members individually agree
// to actually run the question on the diluted 75% bar instead of the 90% they originally signed
// up for. Owner's own words: "it is not share % basis but every one individually -- this is
// wrong behaviour to push change of people who are sitting and consented... you must ask and not
// force." One row per (group, question, candidate signature, member) -- the candidate signature
// is the sorted, comma-joined list of group_members.id being proposed for exclusion in THIS
// specific trial; if the trial membership changes (a different set becomes the candidate because
// votes/stake changed), old consents under a different signature are simply never matched again,
// not cleaned up -- same "superseded, not deleted" convention as other append-style tables in
// this app. Re-submitting consent for the same signature updates the row rather than stacking.
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('maq_exclusion_consents', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->uuid('group_id');
            $table->uuid('question_id');
            $table->text('candidate_signature'); // sorted comma-joined group_members.id list of the proposed exclusion set
            $table->uuid('member_id'); // the REMAINING (non-excluded) active member giving/declining consent
            $table->boolean('agreed');
            $table->timestamp('responded_at');
            $table->timestamps();

            $table->foreign('group_id')->references('id')->on('groups')->cascadeOnDelete();
            $table->foreign('question_id')->references('id')->on('db_questions')->cascadeOnDelete();
            $table->unique(['question_id', 'candidate_signature', 'member_id'], 'maq_consent_unique');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('maq_exclusion_consents');
    }
};
