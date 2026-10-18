<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// 3-stage legal document system, built 18 Oct 2026, closing CLAUDE.md's Still Open #4 (Accord
// Record's db1/db2/db3_option_id columns had zero writers -- the closing record never actually
// captured what the group agreed to). This is Stage 1 -- "Consensus Record" -- the admin-
// reviewed, comment-prompted document generated the moment every applicable DB question (plus
// any group-added ad-hoc question) resolves and stake is back at 100%. Per the owner's exact
// spec: PDF generation is a deliberate admin-triggered step (admin may add a comment first), not
// fully automatic the instant GenerateAccordCard dispatches -- so the record (with real
// db1/db2/db3_option_id finally populated) is created immediately, but its PDF is rendered only
// once admin reviews and clicks "Generate Document".
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('accord_records', function (Blueprint $table) {
            $table->text('admin_comment')->nullable()->after('purchase_vote_pct');
            // Snapshot of any resolved group-scoped ad-hoc question (built via question_proposals
            // -> AdminController::populateProposal()) -- these aren't DB1/DB2/DB3/VAL/PUR, so they
            // have no dedicated column; owner's spec explicitly includes "non-db question
            // responses" in the Stage 1 document.
            $table->json('all_resolved_terms')->nullable()->after('admin_comment');
            $table->timestamp('pdf_generated_at')->nullable()->after('all_resolved_terms');
            $table->uuid('pdf_generated_by')->nullable()->after('pdf_generated_at');

            $table->foreign('pdf_generated_by')->references('id')->on('users')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('accord_records', function (Blueprint $table) {
            $table->dropForeign(['pdf_generated_by']);
            $table->dropColumn(['admin_comment', 'all_resolved_terms', 'pdf_generated_at', 'pdf_generated_by']);
        });
    }
};
