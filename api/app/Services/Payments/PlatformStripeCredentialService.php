<?php

namespace App\Services\Payments;

use RuntimeException;

class PlatformStripeCredentialService
{
    /*
    |--------------------------------------------------------------------------
    | Current Runtime Environment
    |--------------------------------------------------------------------------
    */

    public function environment(): string
    {
        return config('finance.default_livemode', false)
            ? 'live'
            : 'test';
    }

    public function isLiveMode(): bool
    {
        return $this->environment() === 'live';
    }

    /*
    |--------------------------------------------------------------------------
    | Runtime Credentials
    |--------------------------------------------------------------------------
    |
    | Existing environment configuration remains authoritative
    | until database activation has been fully integrated.
    |
    */

    private function databaseCredentials(): ?array
    {
        if (config('payment-runtime.database_credentials_enabled') !== true) {
            return null;
        }

        if ($this->isLiveMode()) {
            throw new RuntimeException(
                'Database-managed live payments are not enabled.'
            );
        }

        $service = app(PlatformStripeDatabaseCredentialService::class);

        $setting = $service->setting($this->environment());

        if (!$setting->is_active) {
            throw new RuntimeException(
                'Database payment credentials are not active.'
            );
        }

        return $service->credentials($this->environment());
    }

    public function secretKey(): ?string
    {
        $credentials = $this->databaseCredentials();

        return $credentials === null
            ? config('stripe.secret')
            : $credentials['secret_key'];
    }

    public function publishableKey(): ?string
    {
        $credentials = $this->databaseCredentials();

        return $credentials === null
            ? config('stripe.key')
            : $credentials['publishable_key'];
    }

    public function webhookSecret(): ?string
    {
        $credentials = $this->databaseCredentials();

        return $credentials === null
            ? config('stripe.webhook_secret')
            : $credentials['webhook_secret'];
    }

    public function subscriptionWebhookSecret(): ?string
    {
        if (
            config('payment-runtime.database_credentials_enabled')
                !== true
        ) {
            return config('subscriptions.webhook_secret');
        }

        $credentials = $this->databaseCredentials();

        $setting = app(
            PlatformStripeDatabaseCredentialService::class
        )->setting($this->environment());

        $secret = trim(
            (string) $setting->subscription_webhook_secret
        );

        if (
            !str_starts_with($secret, 'whsec_')
            || hash_equals(
                $credentials['webhook_secret'],
                $secret
            )
        ) {
            throw new RuntimeException(
                'A separate subscription webhook secret is required.'
            );
        }

        return $secret;
    }

    public function currency(): string
    {
        return strtolower(
            (string) config('stripe.currency', 'gbp')
        );
    }

    /*
    |--------------------------------------------------------------------------
    | Environment Validation
    |--------------------------------------------------------------------------
    */

    public function validateSecretKey(
        string $secret,
        string $environment
    ): void {

        if (!in_array($environment, ['test', 'live'], true)) {

            throw new RuntimeException(
                'Invalid Stripe environment.'
            );
        }

        $prefix = $environment === 'live'
            ? 'sk_live_'
            : 'sk_test_';

        if (!str_starts_with($secret, $prefix)) {

            throw new RuntimeException(
                'Stripe credential environment mismatch.'
            );
        }
    }

    /*
    |--------------------------------------------------------------------------
    | Safe Configuration Metadata
    |--------------------------------------------------------------------------
    */

    public function status(): array
    {
        $secret = (string) $this->secretKey();

        $keyEnvironment = match (true) {

            str_starts_with($secret, 'sk_test_') => 'test',

            str_starts_with($secret, 'sk_live_') => 'live',

            str_starts_with($secret, 'rk_test_') => 'test',

            str_starts_with($secret, 'rk_live_') => 'live',

            $secret === '' => 'not_configured',

            default => 'unknown',
        };

        return [

            'provider' => 'stripe',

            'environment' => $this->environment(),

            'livemode' => $this->isLiveMode(),

            'key_environment' => $keyEnvironment,

            'secret_configured' =>
                !empty($this->secretKey()),

            'publishable_configured' =>
                !empty($this->publishableKey()),

            'webhook_configured' =>
                !empty($this->webhookSecret()),

            'environment_matches' =>
                $keyEnvironment === $this->environment(),

            'currency' => strtoupper($this->currency()),

            'credential_source' =>
                config('payment-runtime.database_credentials_enabled') === true
                    ? 'database'
                    : 'environment',

            'database_activation_enabled' => false,

            'live_operations_enabled' =>
                (bool) config(
                    'finance.live_operations_enabled',
                    false
                ),
        ];
    }
}
