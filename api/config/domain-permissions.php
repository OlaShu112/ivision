<?php

return [

    'permissions' => [

        'domains.view',

        'domains.registrations.view',
        'domains.registrations.manage',

        'domains.extensions.view',
        'domains.extensions.manage',

        'domains.pricing.view',
        'domains.pricing.manage',
        'domains.pricing.activate',

        'domains.promotions.manage',

        'domains.registrar.view',
        'domains.registrar.manage',
        'domains.registrar.verify',
        'domains.registrar.activate',

        'domains.orders.view',
        'domains.orders.manage',

        'domains.renewals.manage',
        'domains.dns.manage',
        'domains.connections.manage',

        'domains.audit.view',
        'domains.settings.manage',

    ],

    'profiles' => [

        'domain_manager' => [
            'domains.view',
            'domains.registrations.view',
            'domains.registrations.manage',
            'domains.extensions.view',
            'domains.extensions.manage',
            'domains.orders.view',
            'domains.orders.manage',
            'domains.renewals.manage',
            'domains.dns.manage',
            'domains.connections.manage',
        ],

        'domain_finance_manager' => [
            'domains.view',
            'domains.pricing.view',
            'domains.pricing.manage',
            'domains.promotions.manage',
            'domains.orders.view',
        ],

        'domain_auditor' => [
            'domains.view',
            'domains.registrations.view',
            'domains.extensions.view',
            'domains.pricing.view',
            'domains.registrar.view',
            'domains.orders.view',
            'domains.audit.view',
        ],

    ],

];
