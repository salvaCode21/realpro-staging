<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('guidance_content', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->string('question_code', 10); // DB1 / DB2 / DB3, generic for future question codes
            $table->string('option_code', 5);     // lettered option, e.g. "a".."h"
            $table->string('domain_code', 20);    // Legal / CA-Tax / Financial / Market / Buyer / Property / Consensus / Platform
            $table->string('heading', 150)->nullable();
            $table->enum('content_class', ['general', 'specific']);
            $table->smallInteger('sequence')->default(1); // order within (question_code, option_code, domain_code)
            $table->text('fact_text'); // one atomic fact; may contain [PLACEHOLDER] tokens for calculated fields
            $table->enum('condition_type', ['always', 'registration_profile', 'vote_history', 'comparison_context'])
                ->default('always');
            $table->string('condition_value', 60)->nullable();
            $table->text('display_rule_prose')->nullable(); // the original human-written "when shown" note, kept verbatim
            $table->boolean('is_active')->default(true);
            $table->timestamps();

            $table->index(['question_code', 'option_code', 'domain_code'], 'guidance_content_qod_idx');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('guidance_content');
    }
};
