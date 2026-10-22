<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// Seller Listing rebuild, 22 Oct 2026 -- re-read against the owner's own old-RealPra Sell
// Step 1/2/3 reference screenshots after they reported the pages were "not well made... need
// to be remade." Checked every reference field against the real schema + the real Stage1/2/3
// Vue forms + SellerPropertyController's validate() lists first (not guessed): most of the
// reference's fields were already real columns (price/size/loan/RERA/amenities/ownership etc.)
// -- several (year_built, property_condition) were even already validated server-side but never
// actually exposed in Stage2.vue's form at all, and the whole Lease/Construction sub-sections'
// columns (lease_rent_per_month, security_deposit, construction_start_date, etc.) existed but
// were never in Stage2Store()'s validate()/update() lists or the form, despite being real,
// pre-existing columns. Those gaps are closed in the controller/Vue changes alongside this
// migration -- this file only adds the handful of fields that were genuinely missing from the
// schema entirely.
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('properties', function (Blueprint $table) {
            // Stage 1 -- project/building identity, not previously captured distinct from the
            // free-text property_address.
            $table->string('project_name', 150)->nullable()->after('property_address');
            $table->string('builder_name', 150)->nullable()->after('project_name');
            $table->string('locality', 150)->nullable()->after('landmark');

            // Stage 2 -- lightweight "select location on map" proxy: a pasted map link, same
            // honest-capture convention already used for the Finance-Agent Appointment Form's
            // "Insert Google Location" field, rather than building a real interactive map
            // widget (no maps API/budget decision has been made for this app).
            $table->string('google_maps_url', 500)->nullable()->after('landmark');

            // Lease sub-section's one genuinely new field -- the renewal-rate columns already
            // exist (rent_increase_on_renewal_pct); this is the separate categorical choice the
            // reference shows (same rate / negotiate down / negotiate total period / unlikely).
            $table->string('lease_escalation_terms', 100)->nullable()->after('rent_increase_on_renewal_pct');

            // Construction sub-section -- construction_start_date/expected_completion_date/
            // construction_progress_pct/delay_possible already exist; these 2 are new.
            $table->unsignedTinyInteger('construction_phase')->nullable()->after('construction_progress_pct');
            $table->string('construction_period_text', 100)->nullable()->after('construction_phase');

            // "Cases related to property" -- had no column at all.
            $table->boolean('has_dispute_or_court_case')->nullable()->after('registry_blocker_reason');
            $table->text('dispute_case_details')->nullable()->after('has_dispute_or_court_case');

            // Price -- expected_price_lacs already serves as "Target Price" everywhere else in
            // the app (PropertyController::financials() and others depend on that column name,
            // so it's reused as-is, not renamed); this adds the separate "Minimum Price" the
            // reference also asks for, plus the lease-potential min/max pair (Stage 1's screen
            // shows a "Maximum lease potential," Stage 2's shows a "Minimum" one -- both real,
            // both new).
            $table->decimal('minimum_price_lacs', 12, 2)->nullable()->after('expected_price_lacs');
            $table->decimal('min_lease_potential_price_lacs', 12, 2)->nullable()->after('lease_rent_per_sqft');
            $table->decimal('max_lease_potential_price_lacs', 12, 2)->nullable()->after('min_lease_potential_price_lacs');
            $table->decimal('area_circle_rate_lacs', 12, 2)->nullable()->after('minimum_price_lacs');

            // Registry -- no column existed for either of these.
            $table->string('signing_of_sale_agreement', 50)->nullable()->after('registry_blocker_reason');
            $table->text('signing_of_registry_office')->nullable()->after('signing_of_sale_agreement');

            // Stage 3 "Other Information" / "Realpra other role" -- genuinely new, distinct
            // from the existing property_categories/property_sub_type (those describe what the
            // property IS, not what else the seller might want RealPra to help arrange).
            $table->string('other_possible_usage', 100)->nullable()->after('ownership_title');
            $table->string('alternate_options_interest', 100)->nullable()->after('sell_channel_preference');
        });
    }

    public function down(): void
    {
        Schema::table('properties', function (Blueprint $table) {
            $table->dropColumn([
                'project_name', 'builder_name', 'locality', 'google_maps_url',
                'lease_escalation_terms', 'construction_phase', 'construction_period_text',
                'has_dispute_or_court_case', 'dispute_case_details', 'minimum_price_lacs',
                'min_lease_potential_price_lacs', 'max_lease_potential_price_lacs',
                'area_circle_rate_lacs', 'signing_of_sale_agreement', 'signing_of_registry_office',
                'other_possible_usage', 'alternate_options_interest',
            ]);
        });
    }
};
