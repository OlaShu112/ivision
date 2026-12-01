<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Verified Permissions
    |--------------------------------------------------------------------------
    |
    | Only permissions whose backend enforcement has been implemented
    | and tested should be added to this list.
    |
    */

    'verified' => [

        // Populated after implementation and security testing.

    ],

    /*
    |--------------------------------------------------------------------------
    | Protected Permissions
    |--------------------------------------------------------------------------
    |
    | These permissions cannot be assigned through ordinary custom roles.
    |
    */

    'protected' => [

        'roles.assign_permissions',

        'roles.revoke_permissions',

        'users.assign_roles',

        'users.revoke_roles',

        'security.settings.manage',

        'security.mfa.manage',

        'settings.payments.manage',

    ],

    /*
    |--------------------------------------------------------------------------
    | Sensitive Permissions
    |--------------------------------------------------------------------------
    */

    'sensitive' => [

        'users.create',

        'users.invite',

        'users.activate',

        'users.suspend',

        'users.archive',

        'users.reset_password',

        'users.revoke_sessions',

        'users.export',

        'roles.create',

        'roles.update',

        'roles.duplicate',

        'roles.archive',

        'roles.activate',

        'roles.deactivate',

        'roles.assign_permissions',

        'roles.revoke_permissions',

        'users.assign_roles',

        'users.revoke_roles',

        'businesses.suspend',

        'businesses.archive',

        'customers.export',

        'orders.cancel',

        'subscriptions.pricing.manage',

        'subscriptions.discounts.manage',

        'website_templates.publish',

        'website_templates.versions.publish',

        'website_templates.pricing.activate',

        'website_templates.licenses.grant',

        'website_templates.licenses.revoke',

        'finance.invoices.issue',

        'finance.invoices.void',

        'finance.expenses.approve',

        'finance.refunds.approve',

        'finance.payouts.manage',

        'finance.credit_notes.manage',

        'finance.reports.export',

        'communication.messages.send',

        'international.currencies.manage',

        'international.countries.manage',

        'international.exchange_rates.manage',

        'international.settings.manage',

        'settings.integrations.manage',

        'settings.payments.manage',

        'settings.email.manage',

        'security.audit.export',

        'security.sessions.revoke',

        'security.settings.manage',

        'security.mfa.manage',

        'security.access_reviews.manage',

        'system.maintenance.manage',

    ],

];