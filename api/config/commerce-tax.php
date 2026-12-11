<?php

return [

    /*
    |--------------------------------------------------------------------------
    | IVISION Commerce Tax Configuration
    |--------------------------------------------------------------------------
    */

    'configured' => env(
        'COMMERCE_TAX_CONFIGURED',
        false
    ),

    'vat_registered' => env(
        'COMMERCE_VAT_REGISTERED',
        false
    ),

    'registration_country' => env(
        'COMMERCE_TAX_COUNTRY',
        'GB'
    ),

    'vat_number' => env(
        'COMMERCE_VAT_NUMBER'
    ),

    'supported_billing_countries' => [
        'GB',
    ],

    'products' => [

        'domain_registration' => [
            'tax_rate_id' => env(
                'COMMERCE_DOMAIN_TAX_RATE_ID'
            ),
        ],

        'domain_renewal' => [
            'tax_rate_id' => env(
                'COMMERCE_DOMAIN_RENEWAL_TAX_RATE_ID'
            ),
        ],

        'website_template' => [
            'tax_rate_id' => env(
                'COMMERCE_TEMPLATE_TAX_RATE_ID'
            ),
        ],

    ],

    'profitability' => [

        'configured' => env(
            'COMMERCE_PROFITABILITY_CONFIGURED',
            false
        ),

        'minimum_margin_basis_points' => (int) env(
            'COMMERCE_MINIMUM_MARGIN_BPS',
            1000
        ),

        'payment_fee_basis_points' => (int) env(
            'COMMERCE_PAYMENT_FEE_BPS',
            0
        ),

        'payment_fixed_fee_minor' => (int) env(
            'COMMERCE_PAYMENT_FIXED_FEE_MINOR',
            0
        ),

        'cost_buffer_basis_points' => (int) env(
            'COMMERCE_COST_BUFFER_BPS',
            0
        ),

    ],

];
