<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('group_members', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->uuid('group_id');
            $table->uuid('user_id');
            $table->decimal('stake_pct', 5, 2); // percentage — primary value
            $table->decimal('stake_inr', 12, 2)->nullable(); // INR — calculated from stake_pct * property_cost
            $table->decimal('stake_inr_input', 12, 2)->nullable(); // what member entered in INR (if they chose INR input)
            $table->boolean('stake_entered_as_inr')->default(false); // true if member typed INR, false if typed %
            $table->string('anonymous_label', 10); // M1/M2/M3/M4/M5
            $table->enum('status', ['active', 'waiting_list', 'reserve_list', 'exited'])->default('active');
            $table->json('waiting_list_questions')->nullable(); // which DB questions on waiting list
            $table->json('maq_accepted')->nullable(); // MAQ acceptance per question
            $table->timestamp('joined_at')->useCurrent();
            $table->timestamps();

            $table->foreign('group_id')->references('id')->on('groups')->onDelete('cascade');
            $table->foreign('user_id')->references('id')->on('users')->onDelete('cascade');
            $table->unique(['group_id', 'user_id']);
            $table->unique(['group_id', 'anonymous_label']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('group_members');
    }
};
