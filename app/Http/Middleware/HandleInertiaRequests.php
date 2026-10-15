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
                ] : null,
            ],
            'flash' => [
                'status' => $request->session()->get('status'),
            ],
        ]);
    }
}
