<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('escrow_records', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->uuid('group_id');
            $table->uuid('member_id')->nullable(); // null = group-level escrow
            $table->string('type', 30); // bidding/phase1/phase2/phase3/full
            $table->decimal('amount_inr', 12, 2); // amount in INR
            $table->decimal('amount_pct', 5, 2)->nullable(); // % of property cost
            $table->enum('status', [
                'dormant',      // D1 decision — built but inactive
                'pending',      // payment initiated
                'held',         // funds received in escrow
                'release_requested', // finance head submitted release
                'released',     // admin approved and released
                'refunded',     // returned to member
                'referred_back' // admin referred back with remarks
            ])->default('dormant');
            $table->string('razorpay_order_id', 100)->nullable();
            $table->string('razorpay_payment_id', 100)->nullable();
            $table->text('release_remarks')->nullable(); // admin remarks on refer-back
            $table->uuid('release_requested_by')->nullable(); // finance head
            $table->uuid('released_by')->nullable(); // admin who approved
            $table->timestamp('release_requested_at')->nullable();
            $table->timestamp('released_at')->nullable();
            $table->timestamps();

            $table->foreign('group_id')->references('id')->on('groups')->onDelete('cascade');
            $table->foreign('member_id')->references('id')->on('group_members')->nullOnDelete();
            $table->index(['group_id', 'status']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('escrow_records');
    }
};
