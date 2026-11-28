<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// 28 Nov 2026 -- owner's own instruction: "In MAQ response we may add a write Box for each
// vote, to record, if he wishes. That be captured in admin dashboard for that property group."
// Optional (nullable) free-text box alongside the real yes/no response, surfaced on the admin
// Group Detail dashboard, not forced on the member.
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('maq_responses', function (Blueprint $table) {
            $table->text('comment')->nullable()->after('response');
        });
    }

    public function down(): void
    {
        Schema::table('maq_responses', function (Blueprint $table) {
            $table->dropColumn('comment');
        });
    }
};
