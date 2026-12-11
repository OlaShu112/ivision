<?php

return [

    'scheduler_enabled' => env(
        'DOMAIN_FULFILMENT_SCHEDULER_ENABLED',
        false
    ),


    'automatic_registration' => env(
        'DOMAIN_AUTOMATIC_REGISTRATION',
        false
    ),

    'automatic_refunds' => env(
        'DOMAIN_AUTOMATIC_REFUNDS',
        false
    ),

    'registration_batch_size' => 10,

    'refund_batch_size' => 20,

    'registration_review_after_minutes' => 10,

];
