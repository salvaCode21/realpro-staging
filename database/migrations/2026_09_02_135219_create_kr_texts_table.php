<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('kr_texts', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->string('goal_code', 5); // A/B/C/D/E/F/G/V
            $table->uuid('question_id');
            $table->string('option_code', 5)->nullable(); // for option-specific KRs
            $table->string('title', 100); // short label e.g. "Near-Anchor Invitation — DB1"
            $table->text('template_text'); // full KR text with placeholders:
            // [VOTER_NAME] [STAKE_PCT] [STAKE_INR] [PROPERTY_COST]
            // [ANCHOR_OPTION] [VOTER_OPTION] [UPSIDE_INR] [GROUP_VOTES]
            // [CONSENSUS_PCT] [GAP_PCT] [COMBINED_STAKE_PCT]
            $table->smallInteger('version')->default(1); // for A/B testing
            $table->boolean('is_active')->default(true);
            $table->integer('send_count')->default(0); // track usage
            $table->integer('move_count')->default(0); // track effectiveness
            $table->text('admin_notes')->nullable(); // admin notes on this KR text
            $table->timestamps();

            $table->foreign('question_id')->references('id')->on('db_questions')->onDelete('cascade');
            $table->index(['goal_code', 'question_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('kr_texts');
    }
};
