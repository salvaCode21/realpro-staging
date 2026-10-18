<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// Resource Providers -- built 16 Oct 2026, from the "Edit_to_Post_on_Claude_June26" reference
// material (the pre-rebrand "RealPra" screen walkthrough). Owner's sequencing: build this one
// generic schema now (shared across legal/broker/finance -- identical field set in the
// reference material for all three), but only wire up the Finance Agent role's UI/entry
// points first; legal and broker reuse the same table/controller later without a new
// migration, "one by one" per the owner's own words -- not an unreachable-feature oversight.
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('resource_providers', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->uuid('user_id');
            $table->enum('provider_type', ['legal', 'broker', 'finance']);
            $table->string('company_name', 150)->nullable();
            $table->string('field_of_service', 150)->nullable();
            $table->string('email', 150)->nullable();
            $table->string('alt_email', 150)->nullable();
            $table->string('phone', 20)->nullable();
            $table->string('alt_phone', 20)->nullable();
            $table->string('whatsapp', 20)->nullable();
            $table->string('website', 255)->nullable();
            $table->text('address')->nullable();
            $table->string('logo_url', 500)->nullable();
            $table->json('services')->nullable();
            $table->json('areas_served')->nullable();
            $table->text('bio')->nullable();
            $table->json('social_links')->nullable();
            $table->enum('status', ['pending', 'approved', 'rejected'])->default('pending');
            $table->uuid('approved_by')->nullable();
            $table->timestamp('approved_at')->nullable();
            $table->timestamps();

            $table->foreign('user_id')->references('id')->on('users')->onDelete('cascade');
            $table->foreign('approved_by')->references('id')->on('users')->onDelete('set null');
            $table->unique(['user_id', 'provider_type']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('resource_providers');
    }
};
