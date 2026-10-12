<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// Added to `groups`, not `properties` -- a group has no FK to the properties
// catalogue (that table is a separate admin-curated listing feature); the real
// per-transaction property data (property_cost, property_city, property_type)
// already lives inline on `groups` itself, so these two calculated fields belong
// there too, for the same real property. Per the project owner's explicit
// instruction: define the field now with a placeholder value; the real per-property
// formula is a future build, not guessed at here.
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('groups', function (Blueprint $table) {
            $table->decimal('yield_diff_llp_coownership', 5, 2)->nullable()->default(2.00)
                ->after('property_cost');
            $table->decimal('yield_diff_llp_pvtltd', 5, 2)->nullable()->default(2.00)
                ->after('yield_diff_llp_coownership');
        });
    }

    public function down(): void
    {
        Schema::table('groups', function (Blueprint $table) {
            $table->dropColumn(['yield_diff_llp_coownership', 'yield_diff_llp_pvtltd']);
        });
    }
};
