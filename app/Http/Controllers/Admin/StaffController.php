<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Services\AdminAccess;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Illuminate\Validation\Rules\Password;
use Inertia\Inertia;

/**
 * Admin Users screen (19 Dec 2026). Guarded by manage_admins.
 * Safety rules: you can't deactivate yourself, the last active Super Admin can't be demoted
 * or deactivated, and only a Super Admin can give the Super Admin role or edit a Super Admin.
 */
class StaffController extends Controller
{
    public function index(Request $request)
    {
        $staff = DB::table('users as u')
            ->leftJoin('admin_roles as r', 'r.id', '=', 'u.admin_role_id')
            ->where(fn ($q) => $q->where('u.is_admin', true)->orWhereNotNull('u.admin_role_id'))
            ->orderByDesc('u.is_admin')->orderBy('u.name')
            ->get(['u.id', 'u.name', 'u.username', 'u.email', 'u.phone', 'u.is_admin', 'u.created_at', 'u.last_admin_login_at',
                   'u.admin_role_id', 'r.name as role_name', 'r.slug as role_slug'])
            ->map(fn ($s) => [
                'id' => $s->id, 'name' => $s->name, 'username' => $s->username, 'email' => $s->email,
                'phone' => $s->phone ? substr($s->phone, -10) : null,
                'active' => (bool) $s->is_admin, 'role_id' => $s->admin_role_id, 'role_name' => $s->role_name,
                'is_super' => $s->role_slug === AdminAccess::SUPER,
                'created_at' => $s->created_at, 'last_login' => $s->last_admin_login_at,
            ]);

        return Inertia::render('Admin/Staff', [
            'staff' => $staff,
            'roles' => DB::table('admin_roles')->where('is_active', true)->orderByDesc('is_system')->orderBy('name')->get(['id', 'name', 'slug']),
            'meId' => $request->user()->id,
            'iAmSuper' => AdminAccess::forUser($request->user())['super'],
        ]);
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'name' => 'required|string|min:2|max:100',
            'username' => ['required', 'string', 'min:3', 'max:40', 'regex:/^[A-Za-z0-9._-]+$/'],
            'email' => 'required|email:rfc|max:150',
            'phone' => ['required', 'regex:/^[6-9]\d{9}$/'],
            'role_id' => 'required|uuid|exists:admin_roles,id',
            'password' => ['required', 'confirmed', Password::min(10)->letters()->numbers()],
        ], ['phone.regex' => 'Enter a valid 10-digit mobile number.', 'username.regex' => 'Use only letters, numbers, dot, dash or underscore.']);

        if ($err = $this->usernameTaken($data['username'])) return back()->withErrors(['username' => $err]);
        if ($err = $this->cannotAssignRole($request, $data['role_id'])) return back()->withErrors(['role_id' => $err]);

        $phone = '91' . $data['phone'];
        $existing = DB::table('users')->where('phone', $phone)->first();
        if ($existing && $existing->is_admin) {
            return back()->withErrors(['phone' => 'This mobile already belongs to an admin.']);
        }

        $values = [
            'username' => trim($data['username']), 'email' => trim($data['email']), 'admin_role_id' => $data['role_id'], 'is_admin' => true,
            'password' => Hash::make($data['password']), 'updated_at' => now(),
        ];
        if ($existing) {
            DB::table('users')->where('id', $existing->id)->update($values);
            $id = $existing->id;
        } else {
            $id = Str::uuid()->toString();
            DB::table('users')->insert($values + ['id' => $id, 'name' => trim($data['name']), 'phone' => $phone, 'created_at' => now()]);
        }

        AdminAccess::log($request->user()->id, 'staff.created', 'user', $id, [
            'username' => $values['username'], 'role' => $this->roleName($data['role_id']), 'existing_account' => (bool) $existing,
        ], $request);

        [$sent, $mailMsg] = AdminAccess::sendAccessEmail($id, 'welcome', $data['password'], [], $request->user(), $request);

        return back()->with($sent ? 'status' : 'warning', ($existing
            ? "Existing account {$existing->name} is now an admin. "
            : "Admin {$values['username']} added. ") . $mailMsg);
    }

    public function update(Request $request, string $id)
    {
        $target = DB::table('users')->where('id', $id)->firstOrFail();
        $data = $request->validate([
            'name' => 'required|string|min:2|max:100',
            'username' => ['required', 'string', 'min:3', 'max:40', 'regex:/^[A-Za-z0-9._-]+$/'],
            'email' => 'nullable|email:rfc|max:150',
            'role_id' => 'required|uuid|exists:admin_roles,id',
            'active' => 'required|boolean',
            'password' => ['nullable', 'confirmed', Password::min(10)->letters()->numbers()],
        ], ['username.regex' => 'Use only letters, numbers, dot, dash or underscore.']);

        $me = $request->user();
        $targetIsSuper = $this->isSuperRole($target->admin_role_id);
        $newIsSuper = $this->isSuperRole($data['role_id']);

        if ($targetIsSuper && !AdminAccess::forUser($me)['super']) {
            return back()->withErrors(['form' => 'Only a Super Admin can change a Super Admin account.']);
        }
        if ($err = $this->usernameTaken($data['username'], $id)) return back()->withErrors(['username' => $err]);
        if ($err = $this->cannotAssignRole($request, $data['role_id'])) return back()->withErrors(['role_id' => $err]);
        if ($id === $me->id && !$data['active']) {
            return back()->withErrors(['form' => "You can't deactivate your own account."]);
        }
        if ($targetIsSuper && $target->is_admin && (!$newIsSuper || !$data['active']) && AdminAccess::activeSuperAdminCount($id) === 0) {
            return back()->withErrors(['form' => 'This is the only active Super Admin. Make someone else Super Admin first.']);
        }

        $values = [
            'name' => trim($data['name']), 'username' => trim($data['username']), 'email' => isset($data['email']) ? trim($data['email']) : null,
            'admin_role_id' => $data['role_id'], 'is_admin' => $data['active'], 'updated_at' => now(),
        ];
        if (!empty($data['password'])) {
            $values['password'] = Hash::make($data['password']);
            $values['remember_token'] = null;
        }
        DB::table('users')->where('id', $id)->update($values);
        AdminAccess::forget($id);

        AdminAccess::log($me->id, 'staff.updated', 'user', $id, [
            'username' => $values['username'], 'role' => $this->roleName($data['role_id']), 'active' => $data['active'],
            'password_changed' => !empty($data['password']),
        ], $request);

        // Email the admin about what changed (role, password, Admin ID, on/off).
        $changes = [];
        if ($target->admin_role_id !== $data['role_id']) $changes[] = 'Your role is now ' . $this->roleName($data['role_id']) . '.';
        if ($target->username !== $values['username']) $changes[] = "Your Admin ID is now {$values['username']}.";
        if (!empty($data['password'])) $changes[] = 'Your password was reset.';
        if (!$target->is_admin && $data['active']) $changes[] = 'Your admin access was switched back on.';

        $kind = ($target->is_admin && !$data['active']) ? 'deactivated' : ($changes ? 'updated' : null);
        $msg = "Saved {$values['name']}.";
        if ($kind) {
            [$sent, $mailMsg] = AdminAccess::sendAccessEmail($id, $kind, $data['password'] ?? null, $changes, $me, $request);
            return back()->with($sent ? 'status' : 'warning', "{$msg} {$mailMsg}");
        }

        return back()->with('status', $msg);
    }

    private function usernameTaken(string $username, ?string $ignoreId = null): ?string
    {
        $taken = DB::table('users')->whereRaw('lower(username) = ?', [mb_strtolower(trim($username))])
            ->when($ignoreId, fn ($q) => $q->where('id', '!=', $ignoreId))->exists();
        return $taken ? 'This Admin ID is already used.' : null;
    }

    private function cannotAssignRole(Request $request, string $roleId): ?string
    {
        if ($this->isSuperRole($roleId) && !AdminAccess::forUser($request->user())['super']) {
            return 'Only a Super Admin can give the Super Admin role.';
        }
        if (!DB::table('admin_roles')->where('id', $roleId)->where('is_active', true)->exists()) {
            return 'That role is inactive.';
        }
        return null;
    }

    private function isSuperRole(?string $roleId): bool
    {
        return $roleId && DB::table('admin_roles')->where('id', $roleId)->value('slug') === AdminAccess::SUPER;
    }

    private function roleName(string $roleId): ?string
    {
        return DB::table('admin_roles')->where('id', $roleId)->value('name');
    }
}
