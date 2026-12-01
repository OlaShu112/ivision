<?php

return [

    /*
    |--------------------------------------------------------------------------
    | IVISION Employee Authentication
    |--------------------------------------------------------------------------
    */

    'enabled' => env(
        'IVISION_EMPLOYEE_AUTH_ENABLED',
        false
    ),

    /*
    |--------------------------------------------------------------------------
    | Password Security
    |--------------------------------------------------------------------------
    */

    'password' => [

        'minimum_length' => 12,

        'maximum_bytes' => 72,

        'require_uppercase' => true,

        'require_lowercase' => true,

        'require_numbers' => true,

        'require_symbols' => true,

        'maximum_login_attempts' => 5,

        'lockout_seconds' => 300,

    ],

    /*
    |--------------------------------------------------------------------------
    | Multi-Factor Authentication
    |--------------------------------------------------------------------------
    */

    'mfa' => [

        'required' => true,

        'method' => 'totp',

        'issuer' => 'IVISION',

        'digits' => 6,

        'period_seconds' => 30,

        'algorithm' => 'sha1',

        'allowed_clock_drift_steps' => 1,

        'prevent_code_replay' => true,

        'recovery_code_count' => 10,

    ],

    /*
    |--------------------------------------------------------------------------
    | Authentication Challenges
    |--------------------------------------------------------------------------
    */

    'challenges' => [

        'token_bytes' => 32,

        'expiry_minutes' => 5,

        'maximum_attempts' => 5,

        'single_use' => true,

    ],

    /*
    |--------------------------------------------------------------------------
    | Employee Sessions
    |--------------------------------------------------------------------------
    */

    'sessions' => [

        'token_name' => 'ivision-employee',

        'token_ability' => 'employee:authenticated',

        'lifetime_minutes' => 480,

        'inactivity_minutes' => 30,

        'activity_update_interval_seconds' => 60,

        'maximum_concurrent_sessions' => 5,

        'revoke_on_password_change' => true,

        'revoke_on_mfa_reset' => true,

        'revoke_on_suspension' => true,

        'revoke_on_archive' => true,

    ],

    /*
    |--------------------------------------------------------------------------
    | Security Auditing
    |--------------------------------------------------------------------------
    */

    'audit' => [

        'login_success' => true,

        'login_failure' => true,

        'mfa_enrolment' => true,

        'mfa_verification_failure' => true,

        'recovery_code_used' => true,

        'session_created' => true,

        'session_revoked' => true,

        'mfa_reset' => true,

        'password_changed' => true,

    ],

];