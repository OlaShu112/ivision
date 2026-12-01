<?php

return [

    /*
    |--------------------------------------------------------------------------
    | International Management Permissions
    |--------------------------------------------------------------------------
    */

    'permissions' => [

        'international.overview.view' =>
            'View international management overview',

        'international.currencies.view' =>
            'View platform currencies',

        'international.currencies.manage' =>
            'Manage platform currency configuration',

        'international.countries.view' =>
            'View countries and territories',

        'international.countries.manage' =>
            'Manage country and market configuration',

        'international.exchange_rates.view' =>
            'View exchange rates and rate history',

        'international.exchange_rates.manage' =>
            'Record authorised exchange rates',

        'international.settings.view' =>
            'View international platform settings',

        'international.settings.manage' =>
            'Manage international platform settings',

        'international.audit.view' =>
            'View international management audit history',

    ],

    /*
    |--------------------------------------------------------------------------
    | Security Configuration
    |--------------------------------------------------------------------------
    */

    'security' => [

        'protect_default_currency' => true,

        'protect_reporting_currency' => true,

        'allow_currency_deletion' => false,

        'allow_country_deletion' => false,

        'allow_exchange_rate_deletion' => false,

        'allow_exchange_rate_overwrite' => false,

        'require_exchange_rate_source' => true,

        'require_change_reason' => true,

        'audit_configuration_changes' => true,

    ],

    /*
    |--------------------------------------------------------------------------
    | Management Configuration
    |--------------------------------------------------------------------------
    */

    'management' => [

        'default_per_page' => 25,

        'maximum_per_page' => 100,

        'allow_manual_exchange_rates' => true,

        'allow_payment_activation' => false,

        'allow_registration_activation' => false,

    ],

];