<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// Seller Listing Pipeline v2 -- child tables for genuinely repeating/variable-cardinality
// data the full spec asks for (top-3 ranked neighbourhood entries per category, a full
// chain-of-title across every past owner, multiple lease periods, multi-file document/media
// uploads, staged payment plans, prior-listing history, and the per-field admin
// query/reply mechanic AQ1/AQ2/AQ3).
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('property_neighbourhood_entries', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->uuid('property_id');
            $table->string('category'); // metro, school_primary, school_secondary, college, hospital, amenity_x, amenity_y
            $table->smallInteger('rank')->default(1); // 1 = best/nearest
            $table->string('name')->nullable();
            $table->decimal('distance_km', 6, 2)->nullable();
            $table->integer('time_minutes')->nullable();
            $table->timestamps();
            $table->foreign('property_id')->references('id')->on('properties')->cascadeOnDelete();
            $table->index(['property_id', 'category']);
        });

        Schema::create('property_lease_history', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->uuid('property_id');
            $table->string('period_type'); // current, past, future_intent
            $table->date('from_date')->nullable();
            $table->date('to_date')->nullable();
            $table->decimal('lease_rent', 12, 2)->nullable();
            $table->string('tenant_name')->nullable();
            $table->string('tenant_type')->nullable();
            $table->timestamps();
            $table->foreign('property_id')->references('id')->on('properties')->cascadeOnDelete();
            $table->index('property_id');
        });

        Schema::create('property_ownership_chain', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->uuid('property_id');
            $table->smallInteger('owner_sequence'); // 1 = original/first owner
            $table->string('owner_name')->nullable();
            $table->decimal('purchase_cost', 12, 2)->nullable();
            $table->date('purchase_date')->nullable();
            $table->string('document_type')->nullable();
            $table->string('document_url')->nullable();
            $table->timestamps();
            $table->foreign('property_id')->references('id')->on('properties')->cascadeOnDelete();
            $table->index('property_id');
        });

        Schema::create('property_documents', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->uuid('property_id');
            $table->string('doc_type'); // sale_agreement, noc, possession_letter, title_transfer, rera_cert, building_plan, floor_plan, layout_plan, inspection_report, other
            $table->string('file_url');
            $table->timestamp('uploaded_at')->useCurrent();
            $table->timestamps();
            $table->foreign('property_id')->references('id')->on('properties')->cascadeOnDelete();
            $table->index('property_id');
        });

        Schema::create('property_media', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->uuid('property_id');
            $table->string('media_type'); // photo, video, virtual_tour, map, floor_plan, building_plan, layout_plan
            $table->string('url');
            $table->smallInteger('sequence')->default(1);
            $table->timestamps();
            $table->foreign('property_id')->references('id')->on('properties')->cascadeOnDelete();
            $table->index('property_id');
        });

        Schema::create('property_payment_plan_stages', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->uuid('property_id');
            $table->string('stage_name');
            $table->integer('due_days_after_booking')->nullable();
            $table->decimal('percent_of_price', 5, 2);
            $table->smallInteger('sequence')->default(1);
            $table->timestamps();
            $table->foreign('property_id')->references('id')->on('properties')->cascadeOnDelete();
            $table->index('property_id');
        });

        Schema::create('property_listing_history', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->uuid('property_id');
            $table->date('listed_at')->nullable();
            $table->decimal('rate_offered', 12, 2)->nullable();
            $table->boolean('withdrawn')->default(false);
            $table->string('withdrawn_by')->nullable(); // seller, realpra, other_site
            $table->string('reason')->nullable();
            $table->timestamps();
            $table->foreign('property_id')->references('id')->on('properties')->cascadeOnDelete();
            $table->index('property_id');
        });

        // The AQ1/AQ2/AQ3 mechanic: admin can raise a query against any specific field at any
        // stage; seller sees and replies to it on their next visit; if still unresolved by
        // Stage III, admin fills it in themselves (per spec's own escalation rule).
        Schema::create('property_admin_queries', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->uuid('property_id');
            $table->smallInteger('stage'); // 1, 2, or 3 -- which stage this query was raised against
            $table->string('field_key'); // e.g. "price_basis", "rera_certified"
            $table->text('admin_query');
            $table->text('seller_reply')->nullable();
            $table->string('status')->default('open'); // open, replied, resolved
            $table->uuid('raised_by'); // admin user id
            $table->timestamps();
            $table->foreign('property_id')->references('id')->on('properties')->cascadeOnDelete();
            $table->index(['property_id', 'stage', 'status']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('property_admin_queries');
        Schema::dropIfExists('property_listing_history');
        Schema::dropIfExists('property_payment_plan_stages');
        Schema::dropIfExists('property_media');
        Schema::dropIfExists('property_documents');
        Schema::dropIfExists('property_ownership_chain');
        Schema::dropIfExists('property_lease_history');
        Schema::dropIfExists('property_neighbourhood_entries');
    }
};
