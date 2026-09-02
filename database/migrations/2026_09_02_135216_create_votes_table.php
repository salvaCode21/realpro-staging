<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('votes', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->uuid('group_id');
            $table->uuid('member_id');
            $table->uuid('question_id');
            $table->smallInteger('round'); // 1=KR1, 2=48hr self-correction, 3=KR2/post-KR, 4=BATNA
            $table->uuid('option_id');
            $table->json('concern_chip_ids')->nullable(); // selected concern chips
            $table->text('concern_text')->nullable(); // free text concern if not anchor
            $table->boolean('is_current')->default(true); // only latest vote per member/question is true
            $table->smallInteger('deviance_score')->nullable(); // computed at vote time
            $table->string('tier', 30)->nullable(); // Anchor/Near-Anchor/Positive/Negative/Above-Anchor
            $table->decimal('cosine_signal', 5, 4)->nullable(); // cosine alignment with group
            $table->timestamps();

            $table->foreign('group_id')->references('id')->on('groups')->onDelete('cascade');
            $table->foreign('member_id')->references('id')->on('group_members')->onDelete('cascade');
            $table->foreign('question_id')->references('id')->on('db_questions')->onDelete('cascade');
            $table->foreign('option_id')->references('id')->on('options')->onDelete('cascade');

            $table->index(['group_id', 'question_id', 'is_current']);
            $table->index(['member_id', 'question_id', 'round']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('votes');
    }
};
