<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// "Restructure Your Asset" -- 25 Oct 2026: a part-sale listing, reusing the real Sell Stage
// 1-3 pages via a new 'part_sale' listing_intent value (the column is already varchar(10);
// 'part_sale' is 9 characters, fits without widening). The seller keeps (100 - X)% and the
// platform finds co-owners for the remaining X%, seeded as the group's founding member at
// AdminController::approveInterest() time.
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('properties', function (Blueprint $table) {
            $table->decimal('restructure_sell_pct', 5, 2)->nullable()->after('listing_intent');
        });
    }

    public function down(): void
    {
        Schema::table('properties', function (Blueprint $table) {
            $table->dropColumn('restructure_sell_pct');
        });
    }
};
