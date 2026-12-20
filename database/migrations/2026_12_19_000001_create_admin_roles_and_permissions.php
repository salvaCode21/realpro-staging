<?php

use App\Services\AdminAccess;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Admin roles & permissions + admin ID/password login (19 Dec 2026).
 * Every existing admin (users.is_admin = true) is given the Super Admin role, so nobody who
 * can use the admin area today loses access.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('admin_permissions', function (Blueprint $t) {
            $t->uuid('id')->primary();
            $t->string('key', 60)->unique();
            $t->string('name', 100);
            $t->string('group_name', 40)->default('General');
            $t->string('description', 255)->nullable();
            $t->smallInteger('sort_order')->default(0);
            $t->timestamps();
        });

        Schema::create('admin_roles', function (Blueprint $t) {
            $t->uuid('id')->primary();
            $t->string('slug', 60)->unique();
            $t->string('name', 80)->unique();
            $t->string('description', 255)->nullable();
            $t->boolean('is_system')->default(false);
            $t->boolean('is_active')->default(true);
            $t->timestamps();
        });

        Schema::create('admin_role_permission', function (Blueprint $t) {
            $t->uuid('role_id');
            $t->uuid('permission_id');
            $t->primary(['role_id', 'permission_id']);
            $t->foreign('role_id')->references('id')->on('admin_roles')->cascadeOnDelete();
            $t->foreign('permission_id')->references('id')->on('admin_permissions')->cascadeOnDelete();
        });

        Schema::create('admin_audit_logs', function (Blueprint $t) {
            $t->uuid('id')->primary();
            $t->uuid('actor_user_id')->nullable()->index();
            $t->string('action', 60);
            $t->string('target_type', 40)->nullable();
            $t->string('target_id', 64)->nullable();
            $t->json('details')->nullable();
            $t->string('ip', 45)->nullable();
            $t->timestamp('created_at')->useCurrent()->index();
        });

        Schema::table('users', function (Blueprint $t) {
            $t->string('username', 40)->nullable()->unique();
            $t->uuid('admin_role_id')->nullable()->index();
            $t->timestamp('last_admin_login_at')->nullable();
            $t->foreign('admin_role_id')->references('id')->on('admin_roles')->nullOnDelete();
        });

        AdminAccess::syncCatalog();
        AdminAccess::seedDefaultRoles();

        $superId = DB::table('admin_roles')->where('slug', AdminAccess::SUPER)->value('id');
        DB::table('users')->where('is_admin', true)->whereNull('admin_role_id')->update(['admin_role_id' => $superId]);
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $t) {
            $t->dropForeign(['admin_role_id']);
            $t->dropColumn(['username', 'admin_role_id', 'last_admin_login_at']);
        });
        Schema::dropIfExists('admin_audit_logs');
        Schema::dropIfExists('admin_role_permission');
        Schema::dropIfExists('admin_roles');
        Schema::dropIfExists('admin_permissions');
    }
};
