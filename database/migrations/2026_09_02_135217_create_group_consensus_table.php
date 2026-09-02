<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('group_consensus', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->uuid('group_id');
            $table->uuid('question_id');
            $table->decimal('anchor_pct', 5, 2)->default(0); // current % at anchor option
            $table->uuid('majority_option_id')->nullable();
            $table->decimal('majority_pct', 5, 2)->nullable();
            $table->decimal('deviance_score', 5, 2)->nullable(); // 0-90 degrees
            $table->enum('status', [
                'voting',
                'polis_shown',
                'doodle_shown',
                'window_open',
                'window_closed',
                'goal_fired',
                'kr_sent',
                'batna',
                'maq',
                'resolved',
                'waiting'
            ])->default('voting');
            $table->timestamp('polis_shown_at')->nullable();
            $table->timestamp('doodle_shown_at')->nullable();
            $table->timestamp('window_opens_at')->nullable();
            $table->timestamp('window_closes_at')->nullable(); // 48hr window expiry
            $table->timestamp('goal_fired_at')->nullable();
            $table->timestamp('resolved_at')->nullable();
            $table->timestamps();

            $table->foreign('group_id')->references('id')->on('groups')->onDelete('cascade');
            $table->foreign('question_id')->references('id')->on('db_questions')->onDelete('cascade');
            $table->foreign('majority_option_id')->references('id')->on('options')->nullOnDelete();
            $table->unique(['group_id', 'question_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('group_consensus');
    }
};
