<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * 24 Dec 2026 -- admin user management: activity tracking, restriction, KYC review and
 * text warnings sent by an admin to a user.
 */
return new class extends Migration {
    public function up(): void
    {
        Schema::table('users', function (Blueprint $t) {
            $t->timestamp('last_seen_at')->nullable()->index();
            $t->timestamp('restricted_at')->nullable()->index();
            $t->string('restricted_reason', 500)->nullable();
            $t->uuid('restricted_by')->nullable();
            $t->timestamp('kyc_reviewed_at')->nullable();
            $t->uuid('kyc_reviewed_by')->nullable();
        });

        Schema::create('user_warnings', function (Blueprint $t) {
            $t->uuid('id')->primary();
            $t->foreignUuid('user_id')->constrained('users')->cascadeOnDelete();
            $t->foreignUuid('sent_by')->nullable()->constrained('users')->nullOnDelete();
            $t->string('level', 20)->default('warning'); // notice | warning | final
            $t->text('message');
            $t->timestamp('read_at')->nullable();
            $t->timestamps();
            $t->index(['user_id', 'read_at']);
        });

        // Best starting value for "last seen": the newest session row for each user.
        DB::statement("UPDATE users u SET last_seen_at = to_timestamp(s.la) AT TIME ZONE 'UTC'
            FROM (SELECT user_id, max(last_activity) la FROM sessions WHERE user_id IS NOT NULL GROUP BY user_id) s
            WHERE s.user_id = u.id");
    }

    public function down(): void
    {
        Schema::dropIfExists('user_warnings');
        Schema::table('users', function (Blueprint $t) {
            $t->dropColumn(['last_seen_at', 'restricted_at', 'restricted_reason', 'restricted_by', 'kyc_reviewed_at', 'kyc_reviewed_by']);
        });
    }
};
