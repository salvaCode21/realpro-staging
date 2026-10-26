<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// "Exit Your Investment" -- the sign-off gate before a stake transfer actually executes, 26 Oct
// 2026. Same lightweight tick + typed-name mechanism as group_document_signatures (the 3-stage
// legal document system), but a separate table rather than widening that one's
// document_type enum: this signs off on one specific EXIT ROW (group_member_exits.id), not one
// of a fixed 3 document types per group, and a given member may need to sign exits from
// different attempts over a group's lifetime. One row per (exit, member) -- a member who is
// both a buyer and a penalty recipient on the same exit still signs once, acknowledging
// everything that applies to them (computed server-side in GroupExitController, never split
// into separate rows). Unlike group_document_signatures, member_id here is always a real
// group_members row -- sellers are never party to a member-to-member stake exit, so there's no
// signed_as_seller case to carry.
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('group_exit_signatures', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->uuid('exit_id');
            $table->uuid('member_id');
            $table->string('signed_name', 150);
            $table->boolean('agreed')->default(true);
            $table->timestamp('signed_at');
            $table->timestamps();

            $table->foreign('exit_id')->references('id')->on('group_member_exits')->cascadeOnDelete();
            $table->foreign('member_id')->references('id')->on('group_members')->cascadeOnDelete();
            $table->unique(['exit_id', 'member_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('group_exit_signatures');
    }
};
