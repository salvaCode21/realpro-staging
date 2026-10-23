<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// Items 9/10 of the owner's 23 Oct 2026 itemized batch: a new "Lease" flow reusing the real
// Sell Stage 1/2/3 pages (same fields, 3 described differences), plus items 8/10's guest-lead
// capture -- Stage 1 is now reachable without login; a visitor who fills it and doesn't log in
// at Submit still has their real contact details captured (owner's own stated reason: so the
// data isn't lost, the same way an abandoned-cart tracker captures a lead's email/phone).
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('properties', function (Blueprint $table) {
            $table->string('listing_intent', 10)->default('sale')->after('property_type');
            $table->boolean('is_guest_lead')->default(false)->after('seller_user_id');
        });
    }

    public function down(): void
    {
        Schema::table('properties', function (Blueprint $table) {
            $table->dropColumn(['listing_intent', 'is_guest_lead']);
        });
    }
};
