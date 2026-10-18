<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// 3-stage legal document system, 18 Oct 2026 -- Stage 2, "Deal-Closed / Purchase Record".
// Owner's exact spec: "let there be an update from group members, seller, admin either to do
// that by tap to update: dear succeeded/failed/in process. That shall trigger once succeeded
// tapped by someone." One row per group (the live status + the captured deal details once
// "succeeded" is tapped); status changes before "succeeded" (in_process/failed) are logged to
// `vote_history` instead of a new table, matching this app's existing audit-trail convention.
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('group_deal_records', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->uuid('group_id')->unique();
            $table->enum('status', ['in_process', 'succeeded', 'failed'])->default('in_process');
            $table->uuid('last_updated_by_user_id')->nullable();
            $table->string('last_updated_by_role', 20)->nullable(); // member/seller/admin -- server-determined, never client-supplied

            // Captured only at the moment someone taps "succeeded" -- owner's spec item (ii):
            // company registration paper or applied-for details, or "under formation" if
            // neither exists yet; purchase price; payment terms.
            $table->string('company_registration_status', 20)->nullable(); // registered / applied / under_formation
            $table->string('company_registration_number', 100)->nullable();
            $table->string('company_registration_doc_url', 500)->nullable();
            $table->decimal('purchase_price_inr', 14, 2)->nullable();
            $table->text('payment_terms')->nullable();

            $table->timestamp('succeeded_at')->nullable();
            $table->string('pdf_url', 500)->nullable();
            $table->timestamp('pdf_generated_at')->nullable();
            $table->timestamps();

            $table->foreign('group_id')->references('id')->on('groups')->cascadeOnDelete();
            $table->foreign('last_updated_by_user_id')->references('id')->on('users')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('group_deal_records');
    }
};
