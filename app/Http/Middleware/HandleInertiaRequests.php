<?php

namespace App\Http\Middleware;

use Illuminate\Http\Request;
use Inertia\Middleware;

class HandleInertiaRequests extends Middleware
{
    protected $rootView = 'app';

    public function version(Request $request): ?string
    {
        return parent::version($request);
    }

    public function share(Request $request): array
    {
        return array_merge(parent::share($request), [
            'auth' => [
                'user' => $request->user() ? [
                    'id'                  => $request->user()->id,
                    'name'                => $request->user()->name,
                    'phone'               => $request->user()->phone,
                    'city'                => $request->user()->city,
                    'xp'                  => $request->user()->consensus_score ?? 0,
                    'kyc_complete'        => $request->user()->kyc_complete,
                    'rounds_completed'    => $request->user()->rounds_completed,
                    'ui_flow_preference'  => $request->user()->ui_flow_preference,
                    'role'                => $request->user()->role,
                    // AppLayout shows the Admin link only when this is true.
                    'is_admin'            => (bool) $request->user()->is_admin,
                    // Admin role + permission keys, used to show only the admin menu items
                    // this admin may open (the server checks again on every request).
                    'admin'               => $request->user()->is_admin ? (function () use ($request) {
                        $a = \App\Services\AdminAccess::forUser($request->user());
                        return ['role' => $a['role']?->name, 'super' => $a['super'], 'permissions' => $a['permissions'],
                                'username' => $request->user()->username];
                    })() : null,
                ] : null,
            ],
            'flash' => [
                'status' => $request->session()->get('status'),
                'warning' => $request->session()->get('warning'),
            ],
            // 24 Dec 2026 -- account restriction + unread admin warnings, shown as a banner
            // on member pages (AppLayout).
            'memberNotice' => fn () => $request->user() ? (function () use ($request) {
                $u = $request->user();
                $w = \Illuminate\Support\Facades\DB::table('user_warnings')->where('user_id', $u->id)->whereNull('read_at')
                    ->orderByDesc('created_at')->limit(5)->get(['id', 'level', 'message', 'created_at'])
                    ->map(fn ($r) => ['id' => $r->id, 'level' => $r->level, 'message' => $r->message,
                        'at' => \Illuminate\Support\Carbon::parse($r->created_at)->toIso8601String()]);
                if (!$u->restricted_at && $w->isEmpty()) return null;
                return ['restricted' => (bool) $u->restricted_at, 'reason' => $u->restricted_reason, 'warnings' => $w];
            })() : null,
            // Page title from Admin > Marketing > SEO, used for the browser tab on in-app navigation.
            'seoTitle' => fn () => \App\Services\Marketing::meta($request)['title'],
            // Public Firebase web config, sent only when Firebase OTP is switched on.
            'firebase' => fn () => config('services.otp_provider') === 'firebase' ? [
                'apiKey'     => config('services.firebase.api_key'),
                'authDomain' => config('services.firebase.auth_domain'),
                'projectId'  => config('services.firebase.project_id'),
                'appId'      => config('services.firebase.app_id'),
            ] : null,
        ]);
    }
}
