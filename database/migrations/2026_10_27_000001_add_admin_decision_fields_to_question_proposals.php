<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// 27 Oct 2026 -- owner asked for a real cross-group admin review screen for question_proposals
// (CLAUDE.md Still Open #3/item 33's flagged gap: "no way for admin to discover, from one
// screen, that ANY group across the whole platform has an approved proposal waiting"), plus a
// new capability that didn't exist at all before now: admin rejecting a proposal with required
// remarks. status='rejected' was already a valid enum value on question_proposals but nothing
// anywhere ever wrote it, and there was no column to hold a reason. Adding both here.
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('question_proposals', function (Blueprint $table) {
            $table->text('admin_remarks')->nullable()->after('populated_question_id');
            $table->uuid('decided_by')->nullable()->after('admin_remarks');
            $table->timestamp('decided_at')->nullable()->after('decided_by');

            $table->foreign('decided_by')->references('id')->on('users')->onDelete('set null');
        });
    }

    public function down(): void
    {
        Schema::table('question_proposals', function (Blueprint $table) {
            $table->dropForeign(['decided_by']);
            $table->dropColumn(['admin_remarks', 'decided_by', 'decided_at']);
        });
    }
};
