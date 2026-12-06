<?php

/*
|--------------------------------------------------------------------------
| IVISION Central Permission Catalogue
|--------------------------------------------------------------------------
|
| Defines the permissions displayed within Access Management.
|
| Registration does not automatically grant access.
| Permissions must be explicitly enforced by the backend.
|
*/

return [

    /*
    |--------------------------------------------------------------------------
    | IVISION Marketplace Management Permissions
    |--------------------------------------------------------------------------
    */

    'marketplace' => (require __DIR__ . '/marketplace.php')['permissions'],


    'dashboard' => [

        'dashboard.view' => 'View dashboard',

        'dashboard.analytics.view' => 'View platform analytics',

        'dashboard.business_performance.view' => 'View business performance',

    ],

    'users' => [

        'users.view' => 'View users',

        'users.create' => 'Create users',

        'users.update' => 'Edit users',

        'users.invite' => 'Invite users',

        'users.suspend' => 'Suspend users',

        'users.activate' => 'Activate users',

        'users.archive' => 'Archive users',

        'users.assign_roles' => 'Assign roles',

        'users.revoke_roles' => 'Revoke roles',

        'users.reset_password' => 'Reset passwords',

        'users.revoke_sessions' => 'Revoke user sessions',

        'users.export' => 'Export users',

    ],

    'roles' => [

        'roles.view' => 'View roles',

        'roles.create' => 'Create roles',

        'roles.update' => 'Edit roles',

        'roles.duplicate' => 'Duplicate roles',

        'roles.archive' => 'Archive roles',

        'roles.activate' => 'Activate roles',

        'roles.deactivate' => 'Deactivate roles',

        'roles.assign_permissions' => 'Assign permissions',

        'roles.revoke_permissions' => 'Revoke permissions',

        'roles.view_history' => 'View role history',

        'roles.view_impact' => 'View permission impact',

    ],

    'departments' => [

        'departments.view' => 'View departments',

        'departments.create' => 'Create departments',

        'departments.update' => 'Edit departments',

        'departments.archive' => 'Archive departments',

        'departments.assign_users' => 'Assign employees',

    ],

    'businesses' => [

        'businesses.view' => 'View businesses',

        'businesses.create' => 'Create businesses',

        'businesses.update' => 'Edit businesses',

        'businesses.approve' => 'Approve businesses',

        'businesses.suspend' => 'Suspend businesses',

        'businesses.archive' => 'Archive businesses',

    ],

    'customers' => [

        'customers.view' => 'View customers',

        'customers.create' => 'Create customers',

        'customers.update' => 'Edit customers',

        'customers.suspend' => 'Suspend customers',

        'customers.archive' => 'Archive customers',

        'customers.export' => 'Export customers',

    ],

    'orders' => [

        'orders.view' => 'View orders',

        'orders.create' => 'Create orders',

        'orders.update' => 'Edit orders',

        'orders.cancel' => 'Cancel orders',

        'orders.process' => 'Process orders',

        'orders.export' => 'Export orders',

    ],

    'products' => [

        'products.view' => 'View products',

        'products.create' => 'Create products',

        'products.update' => 'Edit products',

        'products.archive' => 'Archive products',

        'products.inventory.manage' => 'Manage inventory',

        'products.categories.manage' => 'Manage categories',

    ],

    'subscriptions' => [

        'subscriptions.view' => 'View subscriptions',

        'subscriptions.create' => 'Create subscriptions',

        'subscriptions.update' => 'Edit subscriptions',

        'subscriptions.cancel' => 'Cancel subscriptions',

        'subscriptions.plans.manage' => 'Manage subscription plans',

        'subscriptions.pricing.manage' => 'Manage subscription pricing',

        'subscriptions.discounts.manage' => 'Manage discounts',

    ],

    'website_templates' => [

        'website_templates.view' => 'View website templates',

        'website_templates.create' => 'Create website templates',

        'website_templates.update' => 'Edit website templates',

        'website_templates.publish' => 'Publish website templates',

        'website_templates.archive' => 'Archive website templates',

        'website_templates.versions.manage' => 'Manage template versions',

        'website_templates.versions.publish' => 'Publish template versions',

        'website_templates.pricing.view' => 'View template pricing',

        'website_templates.pricing.manage' => 'Manage template pricing',

        'website_templates.pricing.activate' => 'Activate template pricing',

        'website_templates.pricing.history' => 'View template pricing history',

        'website_templates.licenses.view' => 'View template licences',

        'website_templates.licenses.grant' => 'Grant template licences',

        'website_templates.licenses.manage' => 'Manage template licences',

        'website_templates.licenses.revoke' => 'Revoke template licences',

        'website_templates.purchases.view' => 'View template purchases',

    ],

    'finance' => [

        'finance.overview.view' => 'View financial overview',

        'finance.invoices.view' => 'View invoices',

        'finance.invoices.create' => 'Create invoices',

        'finance.invoices.update' => 'Edit draft invoices',

        'finance.invoices.issue' => 'Issue invoices',

        'finance.invoices.void' => 'Void invoices',

        'finance.payments.view' => 'View payments',

        'finance.expenses.view' => 'View expenses',

        'finance.expenses.create' => 'Create expenses',

        'finance.expenses.update' => 'Edit expenses',

        'finance.expenses.approve' => 'Approve expenses',

        'finance.refunds.view' => 'View refunds',

        'finance.refunds.request' => 'Request refunds',

        'finance.refunds.approve' => 'Approve refunds',

        'finance.payouts.manage' => 'Manage payouts',

        'finance.credit_notes.manage' => 'Manage credit notes',

        'finance.reconciliation.manage' => 'Manage reconciliation',

        'finance.reports.view' => 'View financial reports',

        'finance.reports.export' => 'Export financial reports',

    ],

    'communication' => [

        'communication.messages.view' => 'View messages',

        'communication.messages.create' => 'Create messages',

        'communication.messages.send' => 'Send messages',

        'communication.templates.manage' => 'Manage email templates',

        'communication.announcements.manage' => 'Manage announcements',

        'communication.notifications.manage' => 'Manage notifications',

        'communication.recipients.manage' => 'Manage recipients',

        'communication.delivery.view' => 'View delivery history',

        'communication.automation.manage' => 'Manage automation',

        'communication.settings.manage' => 'Manage communication settings',

    ],

    'international' => [

        'international.overview.view' => 'View international overview',

        'international.currencies.view' => 'View currencies',

        'international.currencies.manage' => 'Manage currencies',

        'international.countries.view' => 'View countries',

        'international.countries.manage' => 'Manage countries',

        'international.exchange_rates.view' => 'View exchange rates',

        'international.exchange_rates.manage' => 'Manage exchange rates',

        'international.regional_pricing.manage' => 'Manage regional pricing',

        'international.settings.view' => 'View international settings',

        'international.settings.manage' => 'Manage international settings',

        'international.audit.view' => 'View international audit history',

    ],

    'branding' => [

        'branding.view' => 'View platform branding',

        'branding.update' => 'Edit platform branding',

        'branding.logos.manage' => 'Manage platform logos',

        'branding.colours.manage' => 'Manage platform colours',

        'branding.typography.manage' => 'Manage platform typography',

    ],

    'settings' => [

        'settings.view' => 'View platform settings',

        'settings.update' => 'Edit platform settings',

        'settings.integrations.manage' => 'Manage integrations',

        'settings.payments.manage' => 'Manage payment settings',

        'settings.email.manage' => 'Manage email settings',

    ],

    'ai' => [

        'ai.dashboard.view' => 'View AI dashboard',

        'ai.configuration.manage' => 'Manage AI configuration',

        'ai.models.manage' => 'Manage AI models',

        'ai.knowledge_base.manage' => 'Manage knowledge base',

        'ai.automation.create' => 'Create automation rules',

        'ai.automation.update' => 'Edit automation rules',

        'ai.automation.activate' => 'Activate automation rules',

        'ai.automation.history.view' => 'View automation history',

    ],

    'reports' => [

        'reports.view' => 'View reports',

        'reports.generate' => 'Generate reports',

        'reports.export' => 'Export reports',

        'reports.schedule' => 'Schedule reports',

    ],

    'system' => [

        'system.health.view' => 'View system health',

        'system.logs.view' => 'View application logs',

        'system.performance.view' => 'View system performance',

        'system.maintenance.manage' => 'Manage maintenance settings',

    ],

    'security' => [

        'security.dashboard.view' => 'View security dashboard',

        'security.audit.view' => 'View audit logs',

        'security.audit.export' => 'Export audit logs',

        'security.sessions.view' => 'View active sessions',

        'security.sessions.revoke' => 'Revoke active sessions',

        'security.settings.manage' => 'Manage security settings',

        'security.mfa.manage' => 'Manage MFA',

        'security.access_history.view' => 'View access history',

        'security.access_reviews.view' => 'View access reviews',

        'security.access_reviews.manage' => 'Manage access reviews',

        'security.permissions.view' => 'View permission registry',

    ],

];