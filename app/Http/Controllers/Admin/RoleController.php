<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Services\AdminAccess;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Inertia\Inertia;

/** Roles & Permissions screen (19 Dec 2026). Guarded by the manage_roles permission. */
class RoleController extends Controller
{
    public function index()
    {
        $permissions = DB::table('admin_permissions')->orderBy('sort_order')->get(['id', 'key', 'name', 'group_name', 'description']);
        $allIds = $permissions->pluck('id')->all();

        $roles = DB::table('admin_roles')->orderByDesc('is_system')->orderBy('name')->get()->map(function ($r) use ($allIds) {
            $permIds = $r->slug === AdminAccess::SUPER
                ? $allIds
                : DB::table('admin_role_permission')->where('role_id', $r->id)->pluck('permission_id')->all();
            return [
                'id' => $r->id, 'slug' => $r->slug, 'name' => $r->name, 'description' => $r->description,
                'is_system' => (bool) $r->is_system, 'is_active' => (bool) $r->is_active,
                'permission_ids' => $permIds,
                'user_count' => DB::table('users')->where('admin_role_id', $r->id)->where('is_admin', true)->count(),
            ];
        });

        return Inertia::render('Admin/Roles', ['roles' => $roles, 'permissions' => $permissions]);
    }

    public function store(Request $request)
    {
        $data = $this->validated($request);
        $id = Str::uuid()->toString();
        DB::transaction(function () use ($data, $id) {
            DB::table('admin_roles')->insert([
                'id' => $id, 'slug' => $this->uniqueSlug($data['name']), 'name' => $data['name'],
                'description' => $data['description'] ?? null, 'is_system' => false,
                'is_active' => $data['is_active'], 'created_at' => now(), 'updated_at' => now(),
            ]);
            $this->syncPermissions($id, $data['permission_ids']);
        });
        AdminAccess::log($request->user()->id, 'role.created', 'admin_role', $id, ['name' => $data['name'], 'permissions' => $this->keys($data['permission_ids'])], $request);

        return back()->with('status', "Role \"{$data['name']}\" created.");
    }

    public function update(Request $request, string $id)
    {
        $role = DB::table('admin_roles')->where('id', $id)->firstOrFail();
        $data = $this->validated($request, $id);

        if ($role->slug === AdminAccess::SUPER) {
            // Super Admin always keeps every permission and stays active; only text can change.
            DB::table('admin_roles')->where('id', $id)->update(['description' => $data['description'] ?? null, 'updated_at' => now()]);
            AdminAccess::log($request->user()->id, 'role.updated', 'admin_role', $id, ['name' => $role->name, 'description_only' => true], $request);
            return back()->with('status', 'Super Admin always has full access; description saved.');
        }

        DB::transaction(function () use ($data, $id) {
            DB::table('admin_roles')->where('id', $id)->update([
                'name' => $data['name'], 'description' => $data['description'] ?? null,
                'is_active' => $data['is_active'], 'updated_at' => now(),
            ]);
            $this->syncPermissions($id, $data['permission_ids']);
        });
        AdminAccess::log($request->user()->id, 'role.updated', 'admin_role', $id, [
            'name' => $data['name'], 'active' => $data['is_active'], 'permissions' => $this->keys($data['permission_ids']),
        ], $request);

        return back()->with('status', "Role \"{$data['name']}\" saved.");
    }

    public function destroy(Request $request, string $id)
    {
        $role = DB::table('admin_roles')->where('id', $id)->firstOrFail();
        if ($role->is_system) {
            return back()->withErrors(['form' => 'System roles cannot be deleted.']);
        }
        $inUse = DB::table('users')->where('admin_role_id', $id)->count();
        if ($inUse) {
            return back()->withErrors(['form' => "\"{$role->name}\" is assigned to {$inUse} admin(s). Give them another role first."]);
        }
        DB::table('admin_roles')->where('id', $id)->delete();
        AdminAccess::log($request->user()->id, 'role.deleted', 'admin_role', $id, ['name' => $role->name], $request);

        return back()->with('status', "Role \"{$role->name}\" deleted.");
    }

    private function validated(Request $request, ?string $ignoreId = null): array
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'min:2', 'max:80', Rule::unique('admin_roles', 'name')->ignore($ignoreId)],
            'description' => 'nullable|string|max:255',
            'is_active' => 'boolean',
            'permission_ids' => 'array',
            'permission_ids.*' => 'uuid|exists:admin_permissions,id',
        ]);
        $data['name'] = trim($data['name']);
        $data['is_active'] = $data['is_active'] ?? true;
        $data['permission_ids'] = array_values(array_unique($data['permission_ids'] ?? []));
        return $data;
    }

    private function syncPermissions(string $roleId, array $permissionIds): void
    {
        DB::table('admin_role_permission')->where('role_id', $roleId)->delete();
        if ($permissionIds) {
            DB::table('admin_role_permission')->insert(array_map(fn ($p) => ['role_id' => $roleId, 'permission_id' => $p], $permissionIds));
        }
    }

    private function keys(array $permissionIds): array
    {
        return DB::table('admin_permissions')->whereIn('id', $permissionIds)->orderBy('sort_order')->pluck('key')->all();
    }

    private function uniqueSlug(string $name): string
    {
        $base = Str::slug($name) ?: 'role';
        $slug = $base;
        for ($i = 2; DB::table('admin_roles')->where('slug', $slug)->exists(); $i++) $slug = "{$base}-{$i}";
        return $slug;
    }
}
