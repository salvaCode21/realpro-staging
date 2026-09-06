<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('properties', function (Blueprint $table) {
            $table->uuid('id')->primary();
            // Stage I — Seller
            $table->string('seller_name')->nullable();
            $table->string('seller_type')->nullable();
            $table->string('seller_phone')->nullable();
            $table->string('seller_email')->nullable();
            $table->uuid('seller_user_id')->nullable();
            // Stage I — Type
            $table->string('property_type')->nullable();
            $table->string('property_sub_type')->nullable();
            $table->string('property_use')->nullable();
            $table->string('bhk_type')->nullable();
            // Stage I — Location
            $table->text('property_address')->nullable();
            $table->string('city')->nullable();
            $table->string('state')->nullable();
            $table->string('pincode', 10)->nullable();
            $table->string('landmark')->nullable();
            $table->string('on_road')->nullable();
            $table->string('road_type')->nullable();
            $table->string('road_width')->nullable();
            $table->decimal('distance_from_main_road_km', 6, 2)->nullable();
            $table->decimal('distance_from_highway_km', 6, 2)->nullable();
            // Stage I — Dimensions
            $table->decimal('built_up_area_sqft', 10, 2)->nullable();
            $table->decimal('carpet_area_sqft', 10, 2)->nullable();
            $table->decimal('plot_size_sqyard', 10, 2)->nullable();
            $table->integer('floor_no')->nullable();
            $table->integer('total_floors_in_building')->nullable();
            $table->integer('storeys')->nullable();
            $table->integer('bedrooms')->nullable();
            $table->boolean('has_basement')->nullable();
            $table->boolean('has_stilt')->nullable();
            // Stage I — Price
            $table->decimal('expected_price_lacs', 12, 2)->nullable();
            $table->decimal('expected_price_per_sqft', 10, 2)->nullable();
            $table->decimal('lease_rent_per_month', 12, 2)->nullable();
            $table->decimal('lease_rent_per_sqft', 10, 2)->nullable();
            $table->decimal('gross_yield_pct', 5, 2)->nullable();
            $table->decimal('monthly_fixed_overheads', 12, 2)->nullable();
            // Stage I — Ownership
            $table->string('ownership_papers_available')->nullable();
            $table->string('ownership_title')->nullable();
            $table->boolean('chain_of_ownership_docs')->nullable();
            $table->date('current_owner_purchase_date')->nullable();
            $table->decimal('last_registered_sale_value_lacs', 12, 2)->nullable();
            // Stage I — Status
            $table->string('property_status')->nullable();
            $table->date('available_from')->nullable();
            $table->date('possession_date')->nullable();
            $table->boolean('ready_to_move')->nullable();
            // Stage II — Lease
            $table->boolean('currently_on_lease')->nullable();
            $table->date('lease_from_date')->nullable();
            $table->date('lease_to_date')->nullable();
            $table->string('tenant_name')->nullable();
            $table->string('tenant_use')->nullable();
            $table->decimal('security_deposit', 12, 2)->nullable();
            $table->boolean('lease_renewal_provision')->nullable();
            $table->decimal('rent_increase_on_renewal_pct', 5, 2)->nullable();
            $table->text('lease_special_notes')->nullable();
            // Stage II — Legal
            $table->boolean('property_on_loan')->nullable();
            $table->decimal('loan_amount_lacs', 12, 2)->nullable();
            $table->string('loan_from')->nullable();
            $table->boolean('qualifies_for_loan')->nullable();
            $table->boolean('rera_certified')->nullable();
            $table->string('rera_number')->nullable();
            $table->integer('year_built')->nullable();
            $table->integer('property_condition')->nullable();
            // Stage II — Construction
            $table->boolean('under_construction')->nullable();
            $table->date('construction_start_date')->nullable();
            $table->date('expected_completion_date')->nullable();
            $table->string('construction_progress_pct')->nullable();
            $table->boolean('delay_possible')->nullable();
            // Stage II — Amenities
            $table->boolean('cctv')->nullable();
            $table->boolean('water_supply_24hr')->nullable();
            $table->boolean('atm_nearby')->nullable();
            $table->boolean('wheelchair_friendly')->nullable();
            $table->boolean('gymnasium')->nullable();
            $table->boolean('piped_gas')->nullable();
            $table->boolean('kids_play_area')->nullable();
            $table->boolean('swimming_pool')->nullable();
            $table->boolean('conference_hall')->nullable();
            $table->boolean('park_garden')->nullable();
            $table->boolean('waste_disposal')->nullable();
            // Stage II — Parking
            $table->boolean('reserved_parking')->nullable();
            $table->string('parking_type')->nullable();
            $table->integer('parking_count_included')->nullable();
            $table->decimal('additional_parking_price_lacs', 8, 2)->nullable();
            // Stage II — Repairs
            $table->boolean('repairs_needed')->nullable();
            $table->text('repair_1_description')->nullable();
            $table->decimal('repair_1_cost_lacs', 8, 2)->nullable();
            $table->text('repair_2_description')->nullable();
            $table->decimal('repair_2_cost_lacs', 8, 2)->nullable();
            // Stage III — Documents
            $table->text('property_description')->nullable();
            $table->string('current_transfer_agreement_url')->nullable();
            $table->string('first_owner_transfer_url')->nullable();
            $table->string('floor_plan_url')->nullable();
            $table->string('layout_plan_url')->nullable();
            // Admin + Platform
            $table->string('portal_name')->nullable();
            $table->string('external_url')->nullable();
            $table->string('agent_name')->nullable();
            $table->string('agent_rera_approved')->nullable();
            $table->text('admin_note')->nullable();
            $table->integer('slots_available')->default(5);
            $table->boolean('is_featured')->default(false);
            $table->string('admin_status')->default('pending');
            $table->uuid('approved_by')->nullable();
            $table->timestamp('approved_at')->nullable();
            $table->integer('interest_count')->default(0);
            $table->boolean('is_active')->default(false);
            $table->timestamps();
        });

        // Indexes for fast search
        DB::statement('CREATE INDEX idx_properties_city ON properties(city)');
        DB::statement('CREATE INDEX idx_properties_type ON properties(property_type)');
        DB::statement('CREATE INDEX idx_properties_status ON properties(admin_status)');
        DB::statement('CREATE INDEX idx_properties_active ON properties(is_active)');
    }

    public function down(): void
    {
        Schema::dropIfExists('properties');
    }
};