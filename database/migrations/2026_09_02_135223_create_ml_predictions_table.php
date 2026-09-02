<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('ml_predictions', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->uuid('group_id')->nullable(); // null = synthetic seed data
            $table->boolean('is_synthetic')->default(false); // true = seed data
            $table->decimal('predicted_rounds', 4, 2)->nullable(); // e.g. 2.3 rounds to consensus
            $table->uuid('predicted_consistent_no_member_id')->nullable(); // predicted holdout member
            $table->uuid('predicted_consistent_no_question_id')->nullable(); // on which question
            $table->decimal('consistent_no_confidence', 5, 2)->nullable(); // e.g. 74.00 = 74%
            $table->decimal('model_accuracy', 5, 2)->nullable(); // current model accuracy %
            $table->string('model_version', 20)->nullable(); // e.g. v1.0-seed / v1.1-real
            $table->json('input_features')->nullable(); // voter profile vectors used
            $table->json('raw_output')->nullable(); // full model output
            $table->timestamp('predicted_at')->useCurrent();
            $table->timestamps();

            $table->foreign('group_id')->references('id')->on('groups')->nullOnDelete();
            $table->index(['group_id', 'is_synthetic']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('ml_predictions');
    }
};
