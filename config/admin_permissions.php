<?php

/*
|--------------------------------------------------------------------------
| Admin permissions (19 Dec 2026)
|--------------------------------------------------------------------------
| The catalog of admin access keys. Roles (admin_roles) are made of these, and every admin
| route is mapped to one of them below. A key only controls something if a route below (or
| code) checks it, so the catalog lives here in code, not in an admin-editable form: adding a
| key here + `php artisan admin:sync-permissions` makes it appear on the Roles screen.
|
| The "super-admin" role always has every permission, including ones added later.
*/

return [
    'permissions' => [
        // key => [name, group, description]
        'view_dashboard'     => ['View Dashboard', 'General', 'Admin home page and the list of all groups'],
        'manage_groups'      => ['Manage Groups', 'Groups', 'Create groups, run consensus stages, proposals, self-formed groups, exits'],
        'manage_documents'   => ['Manage Accord Documents', 'Groups', 'Generate and review the legal consensus documents'],
        'manage_users'       => ['View Users', 'Users', 'See the list of registered users and their full profiles'],
        'moderate_users'     => ['Restrict & Warn Users', 'Users', 'Restrict or unrestrict a user, send warnings, mark KYC documents verified'],
        'manage_listings'    => ['Manage Listings', 'Properties', 'Review, query, approve and reject seller listings; property links'],
        'manage_interests'   => ['Manage Property Interests', 'Properties', 'Approve or reject "Want to invest" requests'],
        'manage_visits'      => ['Manage Visit Requests', 'Properties', 'Confirm, reschedule or decline property visits'],
        'manage_providers'   => ['Manage Service Providers', 'Partners', 'Approve legal, finance, broker and other partners; their queries'],
        'manage_content'     => ['Manage Content', 'Content', 'Front page content and KR texts'],
        'manage_data_import' => ['Data Import', 'Content', 'Upload and import spreadsheet data'],
        'manage_media'       => ['Media Library', 'Content', 'Upload images and copy their links for use on the site'],
        'view_analytics'     => ['View Analytics', 'Reports', 'Analytics and reports'],
        'view_traffic'       => ['View Site Traffic', 'Marketing', 'Website visitors, top pages, traffic sources and campaigns'],
        'manage_seo'         => ['Manage SEO & Tracking', 'Marketing', 'Page titles and descriptions, Google Analytics, Search Console and listing settings'],
        'manage_admins'      => ['Manage Admin Users', 'System', 'Add admins, set their ID and password, change roles, deactivate'],
        'manage_roles'       => ['Manage Roles & Permissions', 'System', 'Create and edit roles and what each role can do'],
        'view_audit_log'     => ['View Audit Log', 'System', 'History of admin logins and admin changes'],
    ],

    // Route name pattern => permission key. First match wins, so specific patterns go first.
    // An admin route that matches nothing here is Super Admin only (safe default).
    'routes' => [
        'admin.dashboard'                => 'view_dashboard',
        'admin.groups'                   => 'view_dashboard',
        'admin.accord.*'                 => 'manage_documents',
        'admin.make.admin'               => 'manage_admins',
        'admin.staff*'                   => 'manage_admins',
        'admin.roles*'                   => 'manage_roles',
        'admin.audit*'                   => 'view_audit_log',
        'admin.users.moderate.*'         => 'moderate_users',
        'admin.users*'                   => 'manage_users',
        'admin.property.interest*'       => 'manage_interests',
        'admin.property.listing*'        => 'manage_listings',
        'admin.property.links'           => 'manage_listings',
        'admin.property.store'           => 'manage_listings',
        'admin.property.delete'          => 'manage_listings',
        'admin.visit.request*'           => 'manage_visits',
        'admin.resource.provider*'       => 'manage_providers',
        'admin.kr.*'                     => 'manage_content',
        'admin.landing.*'                => 'manage_content',
        'admin.testimonials*'            => 'manage_content',
        'admin.data.*'                   => 'manage_data_import',
        'admin.media*'                   => 'manage_media',
        'admin.ledger*'                  => 'manage_groups',
        'admin.import.*'                 => 'manage_data_import',
        'admin.analytics'                => 'view_analytics',
        'admin.marketing'                => 'view_traffic',
        'admin.marketing.*'              => 'manage_seo',
        'admin.group.*'                  => 'manage_groups',
        'admin.trigger.*'                => 'manage_groups',
        'admin.close.window'             => 'manage_groups',
        'admin.send.*'                   => 'manage_groups',
        'admin.maq.response'             => 'manage_groups',
        'admin.record.go'                => 'manage_groups',
        'admin.admit.seller'             => 'manage_groups',
        'admin.proposals*'               => 'manage_groups',
        'admin.question.proposal*'       => 'manage_groups',
        'admin.exit.relisting*'          => 'manage_groups',
        'admin.self-groups*'             => 'manage_groups',
        'admin.activate.payment'         => 'manage_groups',
        'admin.mark.complete'            => 'manage_groups',
    ],

    // Starter roles created by the migration. Super Admin is a system role (cannot be deleted,
    // always has everything); the rest are ordinary roles the Super Admin can edit or delete.
    'default_roles' => [
        'super-admin' => ['Super Admin', 'Full access to everything', true, ['*']],
        'coordinator' => ['Group Coordinator', 'Runs groups through consensus and documents', false,
            ['view_dashboard', 'manage_groups', 'manage_documents', 'manage_visits', 'manage_users']],
        'listings'    => ['Listings Manager', 'Reviews seller listings and investor interest', false,
            ['view_dashboard', 'manage_listings', 'manage_interests', 'manage_visits']],
        'content'     => ['Content Manager', 'Front page, KR texts and data import', false,
            ['view_dashboard', 'manage_content', 'manage_data_import', 'manage_media']],
        'partners'    => ['Partner Manager', 'Approves service providers and answers their queries', false,
            ['view_dashboard', 'manage_providers']],
        'marketing'   => ['Marketing Manager', 'Site traffic, SEO, Google Analytics and Google listing', false,
            ['view_traffic', 'manage_seo', 'view_analytics', 'manage_media']],
    ],
];
