<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// Seller Listing Pipeline v2, follow-up (c) -- stage-escalation queries (a field skipped at
// Stage N that becomes required at Stage N+1, still blank by Stage III) are system-raised, not
// by a human admin -- raised_by must be nullable for that case, flagged by auto_raised so the
// admin review screen can tell the two apart.
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('property_admin_queries', function (Blueprint $table) {
            $table->uuid('raised_by')->nullable()->change();
            $table->boolean('auto_raised')->default(false)->after('raised_by');
        });
    }

    public function down(): void
    {
        Schema::table('property_admin_queries', function (Blueprint $table) {
            $table->dropColumn('auto_raised');
            $table->uuid('raised_by')->nullable(false)->change();
        });
    }
};
