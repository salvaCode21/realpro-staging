<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// Property Listing Card + Detail Page -- "Plan a Visit" flow, built 17 Oct 2026. Owner
// confirmed yes to building this (previously drafted, not owner-corrected -- see CLAUDE.md's
// front-end clarifications section). A request form off the property detail page's "Plan a
// Visit" button, landing in an admin/coordinator queue to confirm or counter-propose a slot.
// No general notification-center exists in this app yet (checked -- confirmed by grep, no such
// table/controller anywhere) so this stays a simple status flag the member's own page reflects,
// not a new notification subsystem.
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('property_visit_requests', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->uuid('property_id');
            $table->uuid('user_id');
            $table->string('visitor_name');
            $table->string('visitor_phone', 15);
            $table->date('requested_date');
            $table->string('requested_time_slot', 30);
            $table->text('note')->nullable();
            $table->enum('status', ['pending', 'confirmed', 'countered', 'declined'])->default('pending');
            $table->date('confirmed_date')->nullable();
            $table->string('confirmed_time_slot', 30)->nullable();
            $table->text('admin_note')->nullable();
            $table->uuid('confirmed_by')->nullable();
            $table->timestamp('confirmed_at')->nullable();
            $table->timestamps();

            $table->foreign('property_id')->references('id')->on('properties')->cascadeOnDelete();
            $table->foreign('user_id')->references('id')->on('users')->cascadeOnDelete();
            $table->foreign('confirmed_by')->references('id')->on('users')->nullOnDelete();
            $table->index(['property_id', 'status']);
            $table->index(['user_id', 'status']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('property_visit_requests');
    }
};
