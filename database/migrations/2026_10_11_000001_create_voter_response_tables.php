<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // BATNA round-3 votes (yes=move-to-anchor / no=reserve-list)
        Schema::create('batna_responses', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->uuid('group_id');
            $table->uuid('member_id');
            $table->uuid('question_id');
            $table->enum('response', ['yes', 'no']); // yes = accept anchor, no = reserve list
            $table->uuid('option_id')->nullable(); // option chosen if yes
            $table->timestamps();

            $table->foreign('group_id')->references('id')->on('groups')->onDelete('cascade');
            $table->foreign('member_id')->references('id')->on('group_members')->onDelete('cascade');
            $table->foreign('question_id')->references('id')->on('db_questions')->onDelete('cascade');
            $table->unique(['group_id', 'member_id', 'question_id']);
        });

        // MAQ responses — per member per question
        Schema::create('maq_responses', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->uuid('group_id');
            $table->uuid('member_id');
            $table->uuid('question_id');
            $table->enum('response', ['yes', 'no']); // yes = accept majority, no = reserve list
            $table->timestamps();

            $table->foreign('group_id')->references('id')->on('groups')->onDelete('cascade');
            $table->foreign('member_id')->references('id')->on('group_members')->onDelete('cascade');
            $table->foreign('question_id')->references('id')->on('db_questions')->onDelete('cascade');
            $table->unique(['group_id', 'member_id', 'question_id']);
        });

        // Valuation Q votes — weighted by stake %
        Schema::create('valuation_votes', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->uuid('group_id');
            $table->uuid('member_id');
            $table->uuid('option_id'); // valuation option chosen
            $table->decimal('increment_pct', 5, 2)->nullable(); // annual % if chosen option requires it
            $table->decimal('stake_weight', 5, 2); // member stake_pct at time of vote
            $table->boolean('is_current')->default(true);
            $table->timestamps();

            $table->foreign('group_id')->references('id')->on('groups')->onDelete('cascade');
            $table->foreign('member_id')->references('id')->on('group_members')->onDelete('cascade');
            $table->foreign('option_id')->references('id')->on('options')->onDelete('cascade');
            $table->unique(['group_id', 'member_id']);
        });

        // Purchase votes — GO / NO
        Schema::create('purchase_votes', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->uuid('group_id');
            $table->uuid('member_id');
            $table->enum('vote', ['go', 'no']); // GO = proceed, NO = exit
            $table->text('reason')->nullable(); // optional reason if NO
            $table->timestamps();

            $table->foreign('group_id')->references('id')->on('groups')->onDelete('cascade');
            $table->foreign('member_id')->references('id')->on('group_members')->onDelete('cascade');
            $table->unique(['group_id', 'member_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('purchase_votes');
        Schema::dropIfExists('valuation_votes');
        Schema::dropIfExists('maq_responses');
        Schema::dropIfExists('batna_responses');
    }
};
