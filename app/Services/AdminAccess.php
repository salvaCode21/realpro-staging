<?php

namespace App\Services;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * Admin roles & permissions (19 Dec 2026).
 *
 * - users.is_admin       -- the person is (active) staff. Every older is_admin check in the app
 *                           keeps working; deactivating an admin sets it to false.
 * - users.admin_role_id  -- which admin_roles row they have; the role's permissions decide
 *                           which admin pages and actions they can use.
 * - The "super-admin" role always has every permission.
 */
class AdminAccess
{
    public const SUPER = 'super-admin';

    private static array $cache = [];

    /** Inserts/updates the permission catalog from config/admin_permissions.php. */
    public static function syncCatalog(): void
    {
        $i = 0;
        foreach (config('admin_permissions.permissions') as $key => [$name, $group, $description]) {
            $i++;
            $existing = DB::table('admin_permissions')->where('key', $key)->first();
            $values = ['name' => $name, 'group_name' => $group, 'description' => $description, 'sort_order' => $i, 'updated_at' => now()];
            if ($existing) {
                DB::table('admin_permissions')->where('id', $existing->id)->update($values);
            } else {
                DB::table('admin_permissions')->insert($values + ['id' => Str::uuid()->toString(), 'key' => $key, 'created_at' => now()]);
            }
        }
    }

    /** Creates the starter roles once (never overwrites roles an admin has edited). */
    public static function seedDefaultRoles(): void
    {
        $allIds = DB::table('admin_permissions')->pluck('id', 'key');
        foreach (config('admin_permissions.default_roles') as $slug => [$name, $description, $system, $keys]) {
            if (DB::table('admin_roles')->where('slug', $slug)->exists()) continue;
            $id = Str::uuid()->toString();
            DB::table('admin_roles')->insert([
                'id' => $id, 'slug' => $slug, 'name' => $name, 'description' => $description,
                'is_system' => $system, 'is_active' => true, 'created_at' => now(), 'updated_at' => now(),
            ]);
            $ids = $keys === ['*'] ? $allIds->values() : $allIds->only($keys)->values();
            DB::table('admin_role_permission')->insert($ids->map(fn ($p) => ['role_id' => $id, 'permission_id' => $p])->all());
        }
    }

    /** ['role' => {id,name,slug}|null, 'super' => bool, 'permissions' => [keys]] for an admin user. */
    public static function forUser($user): array
    {
        if (!$user || !$user->is_admin) return ['role' => null, 'super' => false, 'permissions' => []];
        if (isset(self::$cache[$user->id])) return self::$cache[$user->id];

        $role = $user->admin_role_id
            ? DB::table('admin_roles')->where('id', $user->admin_role_id)->where('is_active', true)->first(['id', 'name', 'slug'])
            : null;

        if (!$role) {
            $result = ['role' => null, 'super' => false, 'permissions' => []];
        } elseif ($role->slug === self::SUPER) {
            $result = ['role' => $role, 'super' => true, 'permissions' => array_keys(config('admin_permissions.permissions'))];
        } else {
            $keys = DB::table('admin_role_permission as rp')
                ->join('admin_permissions as p', 'p.id', '=', 'rp.permission_id')
                ->where('rp.role_id', $role->id)->pluck('p.key')->all();
            $result = ['role' => $role, 'super' => false, 'permissions' => $keys];
        }

        return self::$cache[$user->id] = $result;
    }

    public static function forget(string $userId): void
    {
        unset(self::$cache[$userId]);
    }

    /** Permission key a named admin route needs, or null = Super Admin only. */
    public static function permissionForRoute(?string $routeName): ?string
    {
        if (!$routeName) return null;
        foreach (config('admin_permissions.routes') as $pattern => $key) {
            if (Str::is($pattern, $routeName)) return $key;
        }
        return null;
    }

    public static function can($user, string $key): bool
    {
        $a = self::forUser($user);
        return $a['super'] || in_array($key, $a['permissions'], true);
    }

    /** Number of active admins holding the super-admin role (used to never lock everyone out). */
    public static function activeSuperAdminCount(?string $exceptUserId = null): int
    {
        return DB::table('users as u')->join('admin_roles as r', 'r.id', '=', 'u.admin_role_id')
            ->where('r.slug', self::SUPER)->where('u.is_admin', true)
            ->when($exceptUserId, fn ($q) => $q->where('u.id', '!=', $exceptUserId))
            ->count();
    }

    /**
     * Sends the admin access email (welcome / updated / deactivated) to the admin's email.
     * Never throws: returns [bool sent, string message for the screen]. The password is only
     * used for this email and is never stored or logged in plain text.
     */
    public static function sendAccessEmail(string $userId, string $kind, ?string $password, array $changes, $actor, ?Request $request = null): array
    {
        $u = DB::table('users')->where('id', $userId)->first();
        if (!$u || !$u->email) {
            return [false, 'No email address on this admin, so no email was sent.'];
        }

        $role = $u->admin_role_id ? DB::table('admin_roles')->where('id', $u->admin_role_id)->first() : null;
        $permissions = [];
        if ($role && $role->slug === self::SUPER) {
            $rows = DB::table('admin_permissions')->orderBy('sort_order')->get();
        } elseif ($role) {
            $rows = DB::table('admin_role_permission as rp')->join('admin_permissions as p', 'p.id', '=', 'rp.permission_id')
                ->where('rp.role_id', $role->id)->orderBy('p.sort_order')->get(['p.*']);
        } else {
            $rows = collect();
        }
        foreach ($rows as $p) $permissions[] = [$p->group_name, $p->name, $p->description];

        $data = [
            'name' => $u->name, 'username' => $u->username, 'role' => $role?->name ?? 'No role',
            'permissions' => $permissions, 'password' => $password, 'changes' => $changes,
            'login_url' => rtrim(config('app.url'), '/') . '/admin/login',
            'set_by' => $actor ? ($actor->name . ($actor->username ? " ({$actor->username})" : '')) : null,
        ];

        try {
            \Illuminate\Support\Facades\Mail::mailer(config('mail.admin_mailer', 'admin_notices'))
                ->to($u->email, $u->name)->send(new \App\Mail\AdminAccessMail($kind, $data));
        } catch (\Throwable $e) {
            report($e);
            self::log($actor?->id, 'staff.email_failed', 'user', $userId, ['kind' => $kind, 'to' => $u->email, 'error' => mb_substr($e->getMessage(), 0, 200)], $request);
            return [false, "The email to {$u->email} could not be sent. Check the mail settings and try again."];
        }

        self::log($actor?->id, 'staff.email_sent', 'user', $userId, ['kind' => $kind, 'to' => $u->email], $request);
        return [true, "Email sent to {$u->email}."];
    }

    public static function log(?string $actorId, string $action, ?string $targetType = null, ?string $targetId = null, array $details = [], ?Request $request = null): void
    {
        DB::table('admin_audit_logs')->insert([
            'id' => Str::uuid()->toString(),
            'actor_user_id' => $actorId,
            'action' => $action,
            'target_type' => $targetType,
            'target_id' => $targetId,
            'details' => $details ? json_encode($details) : null,
            'ip' => $request?->ip(),
            'created_at' => now(),
        ]);
    }
}
