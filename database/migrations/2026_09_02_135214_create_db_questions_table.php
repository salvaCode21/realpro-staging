<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('db_questions', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->string('code', 10)->unique(); // DB1/DB2/DB3/VAL/PUR
            $table->string('label', 100); // e.g. Ownership Structure
            $table->text('question_text'); // full question shown to voter
            $table->string('anchor_option_code', 5); // c/b/b for DB1/DB2/DB3
            $table->decimal('consensus_threshold', 5, 2)->default(90.00); // 90% for DB, 80% for VAL, 75% for PUR
            $table->smallInteger('sequence'); // display order 1/2/3/4/5
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('db_questions');
    }
};
