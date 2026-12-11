<?php

return [

    'enabled' => env('DOMAINS_ENABLED', false),

    'currency' => 'GBP',

    'registrar' => 'namecheap',

    'environment' => env(
        'DOMAIN_REGISTRAR_ENVIRONMENT',
        'sandbox'
    ),

    'search_enabled' => env(
        'DOMAIN_SEARCH_ENABLED',
        false
    ),

    'checkout_enabled' => env(
        'DOMAIN_CHECKOUT_ENABLED',
        false
    ),

    'registration_enabled' => env(
        'DOMAIN_REGISTRATION_ENABLED',
        false
    ),

    'renewal_enabled' => env(
        'DOMAIN_RENEWAL_ENABLED',
        false
    ),

    'dns_management_enabled' => env(
        'DOMAIN_DNS_MANAGEMENT_ENABLED',
        false
    ),

    'publication_enabled' => env(
        'DOMAIN_PUBLICATION_ENABLED',
        false
    ),

    'registrars' => [

        'namecheap' => [

            'name' => 'Namecheap',

            'sandbox_url' =>
                'https://api.sandbox.namecheap.com/xml.response',

            'production_url' =>
                'https://api.namecheap.com/xml.response',

            'timeout' => 30,

            'connect_timeout' => 10,

        ],

    ],

    'featured_extensions' => [
        'com',
        'co.uk',
        'net',
        'org',
        'store',
        'shop',
    ],

];
