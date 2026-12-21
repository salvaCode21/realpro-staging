<?php

namespace App\Http\Middleware;

use App\Services\AdminAccess;
use Closure;
use Illuminate\Http\Request;

/**
 * Guards every /admin route (19 Dec 2026): the user must be an active admin AND their role
 * must include the permission mapped to this route in config/admin_permissions.php.
 * Routes not in that map are Super Admin only.
 */
class AdminAccessMiddleware
{
    public function handle(Request $request, Closure $next)
    {
        $user = $request->user();
        if (!$user || !$user->is_admin) {
            abort(403, 'Admin access required.');
        }

        $access = AdminAccess::forUser($user);
        if (!$access['role']) {
            abort(403, 'Your admin account has no active role yet. Ask a Super Admin to assign one.');
        }

        // Every admin with a role may open their own account page (change password).
        if (str_starts_with((string) $request->route()?->getName(), 'admin.account')) {
            return $next($request);
        }

        $needed = AdminAccess::permissionForRoute($request->route()?->getName());
        if ($access['super'] || ($needed && in_array($needed, $access['permissions'], true))) {
            return $next($request);
        }

        // Admin home without "View Dashboard": send them to the first page they can use.
        if ($request->isMethod('GET') && $request->route()?->getName() === 'admin.dashboard') {
            foreach (self::LANDING as $key => $url) {
                if (in_array($key, $access['permissions'], true)) return redirect($url);
            }
        }

        abort(403, "Your role ({$access['role']->name}) doesn't have access to this page.");
    }

    private const LANDING = [
        'manage_listings'    => '/admin/property-listings',
        'manage_interests'   => '/admin/property-interests',
        'manage_visits'      => '/admin/visit-requests',
        'manage_providers'   => '/admin/resource-provider-queries',
        'manage_documents'   => '/admin/accord-documents',
        'manage_content'     => '/admin/landing-content',
        'manage_data_import' => '/admin/data-import',
        'manage_media'       => '/admin/media',
        'view_traffic'       => '/admin/marketing',
        'view_analytics'     => '/admin/analytics',
        'manage_users'       => '/admin/users',
        'manage_admins'      => '/admin/staff',
        'manage_roles'       => '/admin/roles',
        'view_audit_log'     => '/admin/audit-log',
    ];
}
