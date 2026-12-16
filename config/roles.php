<?php

/*
|--------------------------------------------------------------------------
| Platform roles (chosen once at sign-up, stored in users.role)
|--------------------------------------------------------------------------
| One main role per user. Keys for the service/partner roles deliberately match the
| resource_providers.provider_type values already used by ResourceProviderController
| (broker, legal, finance, developer, channel-partner, financial-fund, financial-institution),
| so a user's role can later link straight to their provider profile.
|
| FUTURE (owner, 15 Dec 2026): every role will get its own dashboard for its own activities.
| Not built yet -- today every role lands on the same /dashboard.
*/

return [
    'groups' => [
        [
            'label' => 'Invest or sell',
            'roles' => [
                'buyer'  => ['label' => 'Buyer', 'description' => 'Co-own property with a group'],
                'seller' => ['label' => 'Seller', 'description' => 'List a property for co-ownership'],
            ],
        ],
        [
            'label' => 'Advisors & agents',
            'roles' => [
                'broker'  => ['label' => 'Brokers & Agents', 'description' => 'Bring properties and buyers'],
                'legal'   => ['label' => 'Legal Advisors', 'description' => 'Title, agreements and registration'],
                'finance' => ['label' => 'Finance Agents', 'description' => 'Loans and valuations'],
            ],
        ],
        [
            'label' => 'Partners & capital',
            'roles' => [
                'developer'             => ['label' => 'Developers', 'description' => 'Projects and builders'],
                'channel-partner'       => ['label' => 'Channel Partners', 'description' => 'Distribution partners'],
                'financial-fund'        => ['label' => 'Financial Funds', 'description' => 'Fund partners'],
                'financial-institution' => ['label' => 'Financial Institutions', 'description' => 'Banks and NBFCs'],
            ],
        ],
    ],
];
