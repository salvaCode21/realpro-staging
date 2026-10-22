<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// Built 20 Oct 2026 -- owner uploaded the full original reference screenshots again for the
// Legal Agent directory/profile pages, confirming the first Legal build (19 Oct, item 30) only
// covered discoverability, not the actual card/profile layout or the "Query/Consultation" and
// "Fix an appointment" buttons -- both of those were explicitly deferred in that same build
// ("belong to the separately-sequenced query/ticket system and visit-request flow, not this
// pass"). Owner's direct instruction this round: "contact form... appointment form is also
// submitted in screen shot, which also is to be made. same be built." Two genuinely new fields
// plus two new tables, scoped narrowly to a provider-contact-form capture, NOT the broader
// staff-routed query/ticket system described separately in CLAUDE.md's front-end clarifications
// (that one needs Legal/Property/Finance staff roles that don't exist yet).
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('resource_providers', function (Blueprint $table) {
            // "Name" in the reference card -- the individual contact person, distinct from the
            // company/practice name already captured in company_name.
            $table->string('contact_name', 100)->nullable()->after('company_name');
            // The "Attorney" / "Law Company" pill badge under the photo in the reference --
            // free-form per provider_type (legal: Attorney/Law Company; broker: Individual
            // Agent/Brokerage Firm; finance: Individual Advisor/Finance Company), not a new enum
            // since the options differ by type and may grow.
            $table->string('sub_type', 50)->nullable()->after('provider_type');
        });

        Schema::create('resource_provider_queries', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->uuid('provider_id');
            $table->uuid('user_id')->nullable();
            $table->string('full_name', 100);
            $table->string('email', 150);
            $table->string('mobile', 20)->nullable();
            $table->string('service', 150)->nullable();
            $table->text('query_text');
            $table->enum('status', ['pending', 'answered'])->default('pending');
            $table->timestamps();

            $table->foreign('provider_id')->references('id')->on('resource_providers')->onDelete('cascade');
            $table->foreign('user_id')->references('id')->on('users')->onDelete('set null');
        });

        Schema::create('resource_provider_appointments', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->uuid('provider_id');
            $table->uuid('user_id')->nullable();
            $table->string('full_name', 100);
            $table->string('email', 150);
            $table->date('requested_date');
            $table->string('requested_time', 30);
            $table->enum('meeting_place_type', ['property_project', 'other_place', 'agent_office']);
            $table->string('meeting_place_detail', 255)->nullable();
            $table->string('google_location_url', 500)->nullable();
            $table->text('query_text')->nullable();
            $table->enum('status', ['pending', 'confirmed', 'declined'])->default('pending');
            $table->timestamps();

            $table->foreign('provider_id')->references('id')->on('resource_providers')->onDelete('cascade');
            $table->foreign('user_id')->references('id')->on('users')->onDelete('set null');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('resource_provider_appointments');
        Schema::dropIfExists('resource_provider_queries');
        Schema::table('resource_providers', function (Blueprint $table) {
            $table->dropColumn(['contact_name', 'sub_type']);
        });
    }
};
