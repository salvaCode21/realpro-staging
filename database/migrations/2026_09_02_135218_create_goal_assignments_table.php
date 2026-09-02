<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('goal_assignments', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->uuid('group_id');
            $table->uuid('member_id');
            $table->uuid('question_id');
            $table->string('goal_code', 5); // A/B/C/D/E/F/G/V
            $table->string('goal_label', 60); // e.g. Near-Anchor — One Step Invitation
            $table->uuid('kr_text_id')->nullable(); // which KR was sent
            $table->text('kr_text_final')->nullable(); // actual text sent after placeholder fill
            $table->decimal('property_cost_at_fire', 12, 2)->nullable(); // property cost when GOAL fired
            $table->decimal('member_stake_pct_at_fire', 5, 2)->nullable(); // stake % when fired
            $table->decimal('member_stake_inr_at_fire', 12, 2)->nullable(); // INR at fire time
            $table->string('dispatch_channel', 20)->default('whatsapp'); // whatsapp/sms/email
            $table->boolean('dispatched')->default(false);
            $table->timestamp('dispatched_at')->nullable();
            $table->boolean('voter_moved_after')->nullable(); // did voter move after receiving KR?
            $table->smallInteger('round'); // 1=KR1, 2=KR2, 3=KR3
            $table->timestamp('fired_at')->useCurrent();
            $table->timestamps();

            $table->foreign('group_id')->references('id')->on('groups')->onDelete('cascade');
            $table->foreign('member_id')->references('id')->on('group_members')->onDelete('cascade');
            $table->foreign('question_id')->references('id')->on('db_questions')->onDelete('cascade');

            $table->index(['group_id', 'member_id', 'question_id', 'round']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('goal_assignments');
    }
};
