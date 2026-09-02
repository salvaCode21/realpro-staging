<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('accord_records', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->uuid('group_id')->unique();
            $table->uuid('db1_option_id'); // agreed ownership structure
            $table->uuid('db2_option_id'); // agreed early exit term
            $table->uuid('db3_option_id'); // agreed distress exit term
            $table->uuid('valuation_option_id'); // agreed valuation formula
            $table->decimal('valuation_increment_pct', 5, 2)->nullable(); // agreed annual %
            $table->decimal('final_property_cost', 12, 2)->nullable(); // final agreed price in INR
            $table->decimal('purchase_vote_pct', 5, 2)->nullable(); // % that voted GO
            $table->string('accord_card_url', 500)->nullable(); // S3 URL of generated card PNG
            $table->string('charter_pdf_url', 500)->nullable(); // S3 URL of Charter PDF
            $table->string('blockchain_hash', 255)->nullable(); // blockchain stamp after all signatures
            $table->string('blockchain_block', 100)->nullable(); // block number
            $table->timestamp('blockchain_stamped_at')->nullable();
            $table->timestamp('accord_reached_at')->nullable();
            $table->timestamps();

            $table->foreign('group_id')->references('id')->on('groups')->onDelete('cascade');
            $table->foreign('db1_option_id')->references('id')->on('options');
            $table->foreign('db2_option_id')->references('id')->on('options');
            $table->foreign('db3_option_id')->references('id')->on('options');
            $table->foreign('valuation_option_id')->references('id')->on('options');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('accord_records');
    }
};
