<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// The landing spot for a user expressing interest in a listed property before
// any group exists for it yet (owner-agreed 14 Oct 2026). Admin approves each
// row individually; approving the first one for a property creates the real
// `groups` row (+ chat + business head assignment); approving later ones adds
// a `group_members` row to the group that already exists. Many `pending` rows
// can coexist for one property with a combined requested stake well over
// 100% -- that's expected, shown on the property card, and only gets
// rationalised once consensus is in reach (see groups.status
// 'stake_reconciliation').
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('property_interests', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->uuid('property_id');
            $table->uuid('user_id');
            $table->decimal('requested_stake_pct', 5, 2);
            $table->enum('status', ['pending', 'approved', 'rejected'])->default('pending');
            $table->uuid('group_id')->nullable(); // filled in at approval time
            $table->uuid('decided_by')->nullable();
            $table->timestamp('decided_at')->nullable();
            $table->timestamps();

            $table->foreign('property_id')->references('id')->on('properties')->onDelete('cascade');
            $table->foreign('user_id')->references('id')->on('users')->onDelete('cascade');
            $table->foreign('group_id')->references('id')->on('groups')->onDelete('set null');
            $table->foreign('decided_by')->references('id')->on('users')->onDelete('set null');
            $table->index(['property_id', 'status']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('property_interests');
    }
};
