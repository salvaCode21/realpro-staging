<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Onboarding v2 (15 Dec 2026): mobile is verified by OTP once at sign-up, the user creates a
 * password, and picks one main role. Login is mobile + password; forgot password re-verifies
 * the same mobile by OTP.
 *
 * All three columns are nullable so existing (OTP-only) users keep working: on their next
 * login they verify their mobile once, set a password and pick a role (see
 * Auth\PasswordResetController / Auth\RoleController).
 *
 * `role` is the user's main platform role (config/roles.php). Planned: each role gets its own
 * dashboard for its activities -- not built yet, the column is the foundation for it.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->string('password')->nullable()->after('phone');
            $table->string('role', 40)->nullable()->after('password')->index();
            $table->timestamp('phone_verified_at')->nullable()->after('role');
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropIndex(['role']);
            $table->dropColumn(['password', 'role', 'phone_verified_at']);
        });
    }
};
