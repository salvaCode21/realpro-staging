<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('faq_questions', function (Blueprint $table) {
            $table->uuid('id')->primary();
            // The 6 main fields from the owner's own spec: General / Property Related /
            // Finance / Legal / What is Unique / Miscellaneous. "What is Unique" is also the
            // direct destination of the top-nav "WHAT IS UNIQUE" bar item.
            $table->string('main_field', 50);
            $table->string('question', 255);
            // Order within main_field's own listing (source col E on the question's first
            // row). Null = add at the end, matching the source file's own stated convention.
            $table->unsignedSmallInteger('home_sequence')->nullable();
            // Cross-cutting "main Category" tags (source cols F/G) -- a question can carry 0,
            // 1, or 2 of these. A tag matching one of the 6 main fields appends this question
            // to the END of that field's own listing (after its home questions, per the
            // owner's own rule) without removing it from its home field. The special tag
            // "Why WeGrowTogetherr" has no matching main field of its own -- it is pulled
            // together only by the top-nav "WHAT IS UNIQUE" shortcut.
            $table->json('secondary_tags')->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();

            $table->index(['main_field', 'is_active']);
        });

        Schema::create('faq_answer_blocks', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->uuid('faq_question_id');
            // 1-based order of this content paragraph within the question -- one block is one
            // "page": the owner's spec shows one block, then a "...more..." tab to the next,
            // until the last block shows "...back to {field}..." instead.
            $table->unsignedSmallInteger('position');
            $table->text('body');
            $table->timestamps();

            $table->foreign('faq_question_id')->references('id')->on('faq_questions')->cascadeOnDelete();
            $table->unique(['faq_question_id', 'position']);
        });

        // Seeded in the same migration (same convention as landing_content_blocks) so a plain
        // `php artisan migrate` on deploy leaves the FAQ fully populated -- no separate manual
        // seeder-run step to remember.
        (new \Database\Seeders\FaqContentSeeder())->run();
    }

    public function down(): void
    {
        Schema::dropIfExists('faq_answer_blocks');
        Schema::dropIfExists('faq_questions');
    }
};
