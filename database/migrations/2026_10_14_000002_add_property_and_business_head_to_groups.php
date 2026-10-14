<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// `groups` had no link to `properties` at all -- property_city/property_type/
// property_cost were always free-text, copied in once at storeGroup() time.
// The interest -> approval -> group-formation flow (owner-agreed 14 Oct 2026)
// needs a real FK: multiple groups can form against the same property over
// time, and an exited member needs to be findable against ANY group on that
// property, not just the one they left.
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('groups', function (Blueprint $table) {
            $table->uuid('property_id')->nullable()->after('id');
            $table->uuid('business_head_user_id')->nullable()->after('permitted_by');

            $table->foreign('property_id')->references('id')->on('properties')->onDelete('set null');
            $table->foreign('business_head_user_id')->references('id')->on('users')->onDelete('set null');
        });
    }

    public function down(): void
    {
        Schema::table('groups', function (Blueprint $table) {
            $table->dropForeign(['property_id']);
            $table->dropForeign(['business_head_user_id']);
            $table->dropColumn(['property_id', 'business_head_user_id']);
        });
    }
};
