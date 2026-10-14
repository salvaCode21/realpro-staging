<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// Owner requirement, 14 Oct 2026: "the 90% and 75% are admin given values... but the group
// which started with what 90%/75% value get run by that historic value." Today these are all
// read live (db_questions.consensus_threshold, config('consensus.maq_threshold_pct'/
// 'min_consensus_bloc_pct')) -- an admin changing a default later would retroactively shift
// every group already in progress. This migration adds the per-group snapshot.
//
// Also adds groups.seller_user_id (design settled 14 Oct 2026 -- the seller is a real
// registered platform user, admitted once DB consensus + 100% stake are finalized, never a
// group_members row) and group_messages.sender_role (server-determined owner/admin/seller tag,
// admin displays as "Coordinator").
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('groups', function (Blueprint $table) {
            $table->uuid('seller_user_id')->nullable()->after('business_head_user_id');
            $table->foreign('seller_user_id')->references('id')->on('users')->onDelete('set null');
            $table->decimal('pinned_maq_threshold_pct', 5, 2)->nullable()->after('seller_user_id');
            $table->decimal('pinned_min_consensus_bloc_pct', 5, 2)->nullable()->after('pinned_maq_threshold_pct');
        });

        Schema::create('group_question_thresholds', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->uuid('group_id');
            $table->uuid('question_id');
            $table->decimal('consensus_threshold_pct', 5, 2);
            $table->timestamps();
            $table->foreign('group_id')->references('id')->on('groups')->onDelete('cascade');
            $table->foreign('question_id')->references('id')->on('db_questions')->onDelete('cascade');
            $table->unique(['group_id', 'question_id']);
        });

        Schema::table('group_messages', function (Blueprint $table) {
            $table->enum('sender_role', ['owner', 'admin', 'seller'])->default('admin')->after('sender_user_id');
        });
    }

    public function down(): void
    {
        Schema::table('group_messages', function (Blueprint $table) {
            $table->dropColumn('sender_role');
        });

        Schema::dropIfExists('group_question_thresholds');

        Schema::table('groups', function (Blueprint $table) {
            $table->dropForeign(['seller_user_id']);
            $table->dropColumn(['seller_user_id', 'pinned_maq_threshold_pct', 'pinned_min_consensus_bloc_pct']);
        });
    }
};
