<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// 3-stage legal document system, 18 Oct 2026 -- the lightweight in-platform sign-off shared by
// all 3 document stages. Owner's exact spec for this round: "on website document by a tick to
// effect that i agree and sign by each member (or by signature on paper pdf by adding name)" --
// a tick + typed name, NOT Aadhaar e-signature and NOT blockchain hashing (owner, explicitly:
// "but (ii) and (iii) not now. Note as pending to build" -- both left as deliberately deferred
// follow-ups, not attempted here). One signature row per (group, document_type, member) --
// re-signing the same document type updates the existing row rather than stacking duplicates,
// same convention as question_proposal_votes' unique(proposal_id, member_id).
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('group_document_signatures', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->uuid('group_id');
            $table->enum('document_type', ['consensus_record', 'deal_record', 'registration_record']);
            $table->uuid('member_id'); // group_members.id -- the seller signs too but has no group_members row, see signed_as_seller
            $table->boolean('signed_as_seller')->default(false);
            $table->string('signed_name', 150);
            $table->boolean('agreed')->default(true);
            $table->timestamp('signed_at');
            $table->timestamps();

            $table->foreign('group_id')->references('id')->on('groups')->cascadeOnDelete();
            $table->unique(['group_id', 'document_type', 'member_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('group_document_signatures');
    }
};
