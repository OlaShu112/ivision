<?php

return [

    'test_payments_enabled' => env(
        'SUBSCRIPTION_TEST_PAYMENTS_ENABLED',
        false
    ),


    'checkout_enabled' => env(
        'SUBSCRIPTION_CHECKOUT_ENABLED',
        false
    ),

    'live_payments_enabled' => env(
        'SUBSCRIPTION_LIVE_PAYMENTS_ENABLED',
        false
    ),

    'currency' => 'gbp',


    'webhook_secret' => env(
        'STRIPE_SUBSCRIPTION_WEBHOOK_SECRET'
    ),

    'settlement_ready' => env(
        'SUBSCRIPTION_SETTLEMENT_READY',
        false
    ),
];
