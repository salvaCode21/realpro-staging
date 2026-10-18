<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// Property Listing Card + Detail Page -- built 17 Oct 2026 from the design mockup
// (https://claude.ai/artifact/R2VSpNb6Jagc4AkFd67EkA), 5 review rounds. Adds only what's
// genuinely missing after checking the real schema (2026_09_06 base table +
// 2026_10_15_000003 Seller Pipeline extension) -- price/loan/amenity/lease fields already
// exist and are reused as-is, not duplicated here.
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('properties', function (Blueprint $table) {
            // Admin-given rating -- owner's explicit call (17 Oct 2026): "the site has its own
            // rating model... after admin approval of property listing with data points, this
            // rating data point is also given. So an input in property data you get from
            // property data details approved by admin." NOT a crowd-sourced review table (an
            // earlier mockup-review pass had floated a seller_reviews table for this -- that
            // proposal is superseded by this direct instruction).
            $table->decimal('admin_rating', 2, 1)->nullable()->after('verified_by');
            $table->text('admin_rating_notes')->nullable()->after('admin_rating');

            // Financials tab -- the valuator-report price and historical high/low pair have no
            // real equivalent anywhere in the schema; added as plain admin-entered fields.
            $table->decimal('valuator_report_price_lacs', 12, 2)->nullable()->after('expected_price_lacs');
            $table->string('valuator_report_url')->nullable()->after('valuator_report_price_lacs');
            $table->decimal('historical_high_price_lacs', 12, 2)->nullable()->after('valuator_report_url');
            $table->date('historical_high_date')->nullable()->after('historical_high_price_lacs');
            $table->decimal('historical_low_price_lacs', 12, 2)->nullable()->after('historical_high_date');
            $table->date('historical_low_date')->nullable()->after('historical_low_price_lacs');

            // Financials calculator assumptions -- see PropertyController::financials() for
            // the formula. These are the only 4 inputs the calc needs that properties doesn't
            // already carry (price, rent, and loan-amount/on-loan flag are all real columns
            // already); each has a sane platform-wide default so the calculator still renders
            // something sensible before an admin ever fills these in per-listing.
            $table->decimal('down_payment_pct', 5, 2)->default(20)->after('qualifies_for_loan');
            $table->decimal('loan_interest_rate_pct', 5, 2)->default(8.5)->after('down_payment_pct');
            $table->decimal('closing_costs_pct', 5, 2)->default(2)->after('loan_interest_rate_pct');
            $table->decimal('annual_appreciation_pct', 5, 2)->default(5)->after('closing_costs_pct');

            // Buy Process tab's "Buying the property details" / "More buying guide" blocks --
            // owner (17 Oct 2026): "they be there, your call [on content]" -- stored as a real,
            // admin-editable column rather than hardcoded template copy, so the first-draft
            // wording here is genuinely replaceable later, not a permanent placeholder.
            $table->text('buying_guide_copy')->nullable()->after('description_positives_admin');
        });
    }

    public function down(): void
    {
        Schema::table('properties', function (Blueprint $table) {
            $table->dropColumn([
                'admin_rating', 'admin_rating_notes',
                'valuator_report_price_lacs', 'valuator_report_url',
                'historical_high_price_lacs', 'historical_high_date',
                'historical_low_price_lacs', 'historical_low_date',
                'down_payment_pct', 'loan_interest_rate_pct', 'closing_costs_pct', 'annual_appreciation_pct',
                'buying_guide_copy',
            ]);
        });
    }
};
