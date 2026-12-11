<?php

return [

    'environment' => env(
        'DOMAIN_STRIPE_ENVIRONMENT',
        'test'
    ),

    'test_payments_enabled' => env(
        'DOMAIN_TEST_PAYMENTS_ENABLED',
        false
    ),

    'live_payments_enabled' => env(
        'DOMAIN_LIVE_PAYMENTS_ENABLED',
        false
    ),


    'settlement_ready' => env(
        'DOMAIN_PAYMENT_SETTLEMENT_READY',
        false
    ),

    'stripe_account_id' => env(
        'DOMAIN_STRIPE_ACCOUNT_ID'
    ),

    'webhook_secret' => env(
        'DOMAIN_STRIPE_WEBHOOK_SECRET'
    ),

    'checkout_expiry_minutes' => 31,

];
