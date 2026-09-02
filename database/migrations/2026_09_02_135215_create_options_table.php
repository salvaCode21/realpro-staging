<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('options', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->uuid('question_id');
            $table->string('code', 5); // a/b/c/d/e/f/g/h
            $table->string('display_name', 100); // e.g. The SPV Shield
            $table->string('description', 200); // one-line benefit shown on card
            $table->smallInteger('deviance_score'); // +3 anchor, +2 positive, -1 to -3 negative
            $table->string('icon', 50)->nullable(); // icon identifier for frontend
            $table->boolean('is_anchor')->default(false);
            $table->boolean('is_anchor_compatible')->default(false);
            $table->smallInteger('sequence')->default(0); // display order
            $table->timestamps();

            $table->foreign('question_id')->references('id')->on('db_questions')->onDelete('cascade');
            $table->unique(['question_id', 'code']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('options');
    }
};
