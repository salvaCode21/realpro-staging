<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// Seller Listing Pipeline v2 -- built 15 Oct 2026 from the owner's full seller-data spec
// (Seller_data_23May26.xlsx + SELL_Full_Page_Stages_1_2_3_14June26.xlsx). The original
// properties table (2026_09_06) already had a Stage I/II/III skeleton matching this same
// structure -- this migration fills in the much larger set of fields the full spec adds on
// top of that skeleton, rather than building a parallel table.
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('properties', function (Blueprint $table) {
            // Submission workflow -- the actual seller intake pipeline. admin_status
            // (pending/approved) already existed but had zero writers before this build;
            // submission_stage/stage*_submitted_at are the new Stage I/II/III tracking this
            // whole feature is built around.
            $table->smallInteger('submission_stage')->default(1)->after('admin_status');
            $table->timestamp('stage1_submitted_at')->nullable()->after('submission_stage');
            $table->timestamp('stage2_submitted_at')->nullable()->after('stage1_submitted_at');
            $table->timestamp('stage3_submitted_at')->nullable()->after('stage2_submitted_at');
            $table->timestamp('mobile_verified_at')->nullable()->after('stage3_submitted_at');
            // Seller-facing lifecycle state once live, distinct from admin_status's
            // pending/approved review gate.
            $table->string('live_status')->default('draft')->after('mobile_verified_at');
            $table->date('live_start_date')->nullable()->after('live_status');
            $table->date('live_end_date')->nullable()->after('live_start_date');

            // Seller identity extensions
            $table->string('seller_mobile_2')->nullable()->after('seller_phone');
            $table->string('seller_email_2')->nullable()->after('seller_email');
            $table->string('seller_role_other')->nullable()->after('seller_type');

            // Multi-select category ticks (spec: "more than one tick permissible") and the
            // long tail of category-conditional micro-fields (e.g. farm house plot
            // length/width, co-work cabin counts, advertisement space area) -- these vary in
            // shape per category, so one JSON column rather than dozens of sparse columns.
            $table->jsonb('property_categories')->nullable()->after('property_sub_type');
            $table->jsonb('category_specific_data')->nullable()->after('property_categories');

            // Papers & title
            $table->text('papers_unavailable_explanation')->nullable()->after('ownership_papers_available');
            $table->string('title_document_type')->nullable()->after('papers_unavailable_explanation');
            $table->boolean('is_first_owner')->nullable()->after('chain_of_ownership_docs');
            $table->integer('ownership_changes_count')->nullable()->after('is_first_owner');
            $table->boolean('registry_possible')->nullable()->after('ownership_changes_count');
            $table->string('registry_blocker_reason')->nullable()->after('registry_possible');
            $table->date('last_registered_sale_date')->nullable()->after('last_registered_sale_value_lacs');

            // Status cascade (under-construction possession estimate bucket)
            $table->string('possession_timeline')->nullable()->after('property_status');

            // Multi-listing / exclusivity commitment (Stage I)
            $table->boolean('listed_elsewhere')->nullable()->after('ready_to_move');
            $table->jsonb('multi_listing_sites')->nullable()->after('listed_elsewhere');
            $table->integer('listing_open_days')->nullable()->after('multi_listing_sites');
            $table->boolean('exclusivity_commitment')->nullable()->after('listing_open_days');
            $table->string('sell_channel_preference')->nullable()->after('exclusivity_commitment');

            // Lease detail extensions
            $table->decimal('lease_rent_max_per_sqft', 10, 2)->nullable()->after('lease_rent_per_sqft');
            $table->decimal('lease_rent_min_per_sqft', 10, 2)->nullable()->after('lease_rent_max_per_sqft');
            $table->decimal('lease_total_years', 5, 2)->nullable()->after('lease_special_notes');
            $table->integer('lock_in_period_months')->nullable()->after('lease_total_years');
            $table->string('lease_type')->nullable()->after('lock_in_period_months');
            $table->text('tenant_address')->nullable()->after('lease_type');
            $table->text('not_on_lease_reason')->nullable()->after('tenant_address');
            $table->decimal('last_lease_rate', 12, 2)->nullable()->after('not_on_lease_reason');
            $table->decimal('years_since_possession_not_leased', 5, 2)->nullable()->after('last_lease_rate');

            // Loan / RERA
            $table->string('loan_ineligible_reason')->nullable()->after('qualifies_for_loan');
            $table->string('rera_certificate_url')->nullable()->after('rera_number');
            $table->string('rera_not_certified_reason')->nullable()->after('rera_certificate_url');

            // Price / description
            $table->string('price_basis')->nullable()->after('expected_price_lacs');
            $table->boolean('price_negotiable')->nullable()->after('price_basis');
            $table->text('description_superiority')->nullable()->after('property_description');
            $table->text('description_negatives_admin')->nullable()->after('description_superiority');
            $table->text('description_positives_admin')->nullable()->after('description_negatives_admin');

            // Size & general
            $table->decimal('saleable_area_sqft', 10, 2)->nullable()->after('carpet_area_sqft');
            $table->integer('open_sides')->nullable()->after('storeys');
            $table->string('facing_direction')->nullable()->after('open_sides');
            $table->boolean('vastu_amenable')->nullable()->after('facing_direction');
            $table->string('furnish_status')->nullable()->after('vastu_amenable');
            $table->string('floor_allowed_construction')->nullable()->after('furnish_status');
            $table->string('visitor_parking')->nullable()->after('floor_allowed_construction');

            // Amenities extension -- same flat-boolean convention as the original 11
            $table->boolean('lift')->nullable()->after('waste_disposal');
            $table->boolean('service_lift')->nullable()->after('lift');
            $table->boolean('security')->nullable()->after('service_lift');
            $table->boolean('entertainment_room')->nullable()->after('security');
            $table->boolean('cafeteria')->nullable()->after('entertainment_room');
            $table->boolean('food_court')->nullable()->after('cafeteria');
            $table->boolean('health_club')->nullable()->after('food_court');
            $table->boolean('central_cooling')->nullable()->after('health_club');
            $table->boolean('fitness_centre')->nullable()->after('central_cooling');
            $table->boolean('lounge')->nullable()->after('fitness_centre');
            $table->boolean('zen_park')->nullable()->after('lounge');
            $table->boolean('wifi')->nullable()->after('zen_park');
            $table->boolean('elec_backup')->nullable()->after('wifi');
            $table->boolean('amc_available')->nullable()->after('elec_backup');
            $table->boolean('food_service')->nullable()->after('amc_available');
            $table->boolean('ac_available')->nullable()->after('food_service');
            $table->boolean('cleaning_service')->nullable()->after('ac_available');
            $table->boolean('wet_pantry')->nullable()->after('cleaning_service');
            $table->jsonb('custom_amenities')->nullable()->after('wet_pantry');

            // Repairs -- spec allows up to 3, existing table had repair_1/2 only
            $table->text('repair_3_description')->nullable()->after('repair_2_cost_lacs');
            $table->decimal('repair_3_cost_lacs', 8, 2)->nullable()->after('repair_3_description');

            // Contact preference (phone/email x weekday/weekend x time slot)
            $table->jsonb('contact_preference')->nullable()->after('property_description');

            // Business / fractional-chip admin parameters
            $table->integer('total_chips')->nullable()->after('is_featured');
            $table->decimal('single_chip_value', 12, 2)->nullable()->after('total_chips');
            $table->integer('min_chip_purchase')->nullable()->after('single_chip_value');
            $table->integer('min_buyers')->nullable()->after('min_chip_purchase');
            $table->integer('max_buyers')->nullable()->after('min_buyers');
            $table->decimal('bidding_amount_pct', 5, 2)->nullable()->after('max_buyers');
            $table->decimal('registration_confirmation_pct', 5, 2)->nullable()->after('bidding_amount_pct');
            $table->boolean('bidding_refundable')->nullable()->after('registration_confirmation_pct');
            $table->decimal('registry_consultation_charge_pct', 5, 2)->nullable()->after('bidding_refundable');

            // Admin verification / investment-profile fields
            $table->string('verified_by')->nullable()->after('agent_rera_approved');
            $table->string('investment_category')->nullable()->after('verified_by');
            $table->string('advisable_horizon')->nullable()->after('investment_category');
            $table->boolean('fit_for_mortgage')->nullable()->after('advisable_horizon');
            $table->string('exit_opportunities')->nullable()->after('fit_for_mortgage');
            $table->boolean('suitable_for_reits')->nullable()->after('exit_opportunities');
            $table->string('reit_size_bracket')->nullable()->after('suitable_for_reits');
            $table->smallInteger('accessibility_rating')->nullable()->after('reit_size_bracket');
        });
    }

    public function down(): void
    {
        Schema::table('properties', function (Blueprint $table) {
            $table->dropColumn([
                'submission_stage', 'stage1_submitted_at', 'stage2_submitted_at', 'stage3_submitted_at',
                'mobile_verified_at', 'live_status', 'live_start_date', 'live_end_date',
                'seller_mobile_2', 'seller_email_2', 'seller_role_other',
                'property_categories', 'category_specific_data',
                'papers_unavailable_explanation', 'title_document_type', 'is_first_owner',
                'ownership_changes_count', 'registry_possible', 'registry_blocker_reason',
                'last_registered_sale_date', 'possession_timeline',
                'listed_elsewhere', 'multi_listing_sites', 'listing_open_days',
                'exclusivity_commitment', 'sell_channel_preference',
                'lease_rent_max_per_sqft', 'lease_rent_min_per_sqft', 'lease_total_years',
                'lock_in_period_months', 'lease_type', 'tenant_address', 'not_on_lease_reason',
                'last_lease_rate', 'years_since_possession_not_leased',
                'loan_ineligible_reason', 'rera_certificate_url', 'rera_not_certified_reason',
                'price_basis', 'price_negotiable', 'description_superiority',
                'description_negatives_admin', 'description_positives_admin',
                'saleable_area_sqft', 'open_sides', 'facing_direction', 'vastu_amenable',
                'furnish_status', 'floor_allowed_construction', 'visitor_parking',
                'lift', 'service_lift', 'security', 'entertainment_room', 'cafeteria',
                'food_court', 'health_club', 'central_cooling', 'fitness_centre', 'lounge',
                'zen_park', 'wifi', 'elec_backup', 'amc_available', 'food_service',
                'ac_available', 'cleaning_service', 'wet_pantry', 'custom_amenities',
                'repair_3_description', 'repair_3_cost_lacs', 'contact_preference',
                'total_chips', 'single_chip_value', 'min_chip_purchase', 'min_buyers',
                'max_buyers', 'bidding_amount_pct', 'registration_confirmation_pct',
                'bidding_refundable', 'registry_consultation_charge_pct',
                'verified_by', 'investment_category', 'advisable_horizon', 'fit_for_mortgage',
                'exit_opportunities', 'suitable_for_reits', 'reit_size_bracket', 'accessibility_rating',
            ]);
        });
    }
};
