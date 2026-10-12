<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

// AdminController::storePropertyLink() has always written city/property_type/admin_note/
// is_active, and the live Admin/PropertyLinks.vue form has always collected them (the
// admin_note placeholder literally says "shown to users on Discover") -- but the original
// property_links migration (2026_09_02_135222) never declared any of the four. Every real
// "Add Property Link" submission errors on these undefined columns today. Confirmed by
// reading the migration, the controller, and the Vue form side by side -- this is a real,
// reachable crash in live admin code, not a stub. Adding the columns the code and UI already
// assume exist, not inventing new ones.
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('property_links', function (Blueprint $table) {
            $table->string('city', 100)->nullable()->after('location');
            $table->string('property_type', 30)->nullable()->after('city'); // residential/commercial/mixed
            $table->text('admin_note')->nullable()->after('is_selected'); // shown to users on Discover
            $table->boolean('is_active')->default(true)->after('admin_note');
        });

        // group_id was never nullable, but storePropertyLink() has always inserted it as
        // null on purpose (an admin-curated link not yet tied to any group -- a shared
        // pool, read back via whereNull('group_id')). Every real insert violated NOT NULL.
        DB::statement('ALTER TABLE property_links ALTER COLUMN group_id DROP NOT NULL');
    }

    public function down(): void
    {
        Schema::table('property_links', function (Blueprint $table) {
            $table->dropColumn(['city', 'property_type', 'admin_note', 'is_active']);
        });
        DB::statement('ALTER TABLE property_links ALTER COLUMN group_id SET NOT NULL');
    }
};
