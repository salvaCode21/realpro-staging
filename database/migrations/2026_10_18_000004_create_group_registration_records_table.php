<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// 3-stage legal document system, 18 Oct 2026 -- Stage 3, "Post-Registration Record". Owner:
// "after they conclude purchase and get revenue department registration is done then members
// can upload for another documentation with all details of (i) and (ii)." One row per group,
// created the moment a member or admin uploads the real government registration proof -- a
// real file upload, per the owner's own direct answer ("item 1: file upload. Real.").
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('group_registration_records', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->uuid('group_id')->unique();
            $table->string('registration_proof_url', 500);
            $table->string('registration_number', 100)->nullable();
            $table->uuid('uploaded_by_user_id');
            $table->string('uploaded_by_role', 20)->nullable();
            $table->timestamp('registered_at')->nullable();
            $table->string('pdf_url', 500)->nullable();
            $table->timestamp('pdf_generated_at')->nullable();
            $table->timestamps();

            $table->foreign('group_id')->references('id')->on('groups')->cascadeOnDelete();
            $table->foreign('uploaded_by_user_id')->references('id')->on('users')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('group_registration_records');
    }
};
