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
