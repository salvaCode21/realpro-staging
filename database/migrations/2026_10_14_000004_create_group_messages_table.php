<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// The group-specific chat box (owner-agreed 14 Oct 2026), created the moment
// a group's first member is approved. Admin is never a group_members row --
// they participate here only, via groups.business_head_user_id. No separate
// sender-role column: a sender is either a group_members.user_id or the
// group's business_head_user_id, derivable at read time.
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('group_messages', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->uuid('group_id');
            $table->uuid('sender_user_id');
            $table->text('body')->nullable();
            $table->string('attachment_url', 500)->nullable();
            $table->timestamps();

            $table->foreign('group_id')->references('id')->on('groups')->onDelete('cascade');
            $table->foreign('sender_user_id')->references('id')->on('users')->onDelete('cascade');
            $table->index(['group_id', 'created_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('group_messages');
    }
};
