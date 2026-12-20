<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;

/** Admin audit log (19 Dec 2026): admin logins and role/staff changes. Guarded by view_audit_log. */
class AuditLogController extends Controller
{
    public function index(Request $request)
    {
        $logs = DB::table('admin_audit_logs as l')
            ->leftJoin('users as u', 'u.id', '=', 'l.actor_user_id')
            ->when($request->query('action'), fn ($q, $a) => $q->where('l.action', 'like', $a . '%'))
            ->orderByDesc('l.created_at')
            ->paginate(50, ['l.id', 'l.action', 'l.target_type', 'l.target_id', 'l.details', 'l.ip', 'l.created_at',
                            'u.name as actor_name', 'u.username as actor_username'])
            ->withQueryString()
            ->through(fn ($l) => [
                'id' => $l->id, 'action' => $l->action, 'target_type' => $l->target_type, 'target_id' => $l->target_id,
                'details' => $l->details ? json_decode($l->details, true) : null, 'ip' => $l->ip,
                'created_at' => $l->created_at, 'actor' => $l->actor_name ? ($l->actor_name . ($l->actor_username ? " ({$l->actor_username})" : '')) : null,
            ]);

        return Inertia::render('Admin/AuditLog', ['logs' => $logs, 'filter' => $request->query('action', '')]);
    }
}
