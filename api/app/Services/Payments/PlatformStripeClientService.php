<?php

namespace App\Services\Payments;

use Stripe\StripeClient;
use RuntimeException;

class PlatformStripeClientService
{
    public function client(): StripeClient
    {
        return new StripeClient(
            $this->secretKey()
        );
    }

    private function secretKey(): string
    {
        if (
            (bool) config('finance.default_livemode', false)
            || (bool) config(
                'finance.live_operations_enabled',
                false
            )
        ) {
            throw new RuntimeException(
                'Only Stripe Test Mode is currently supported.'
            );
        }

        $secret = trim(
            (string) (app(\App\Services\Payments\PlatformStripeCredentialService::class)->secretKey() ?? '')
        );

        if (!str_starts_with($secret, 'sk_test_')) {
            throw new RuntimeException(
                'Stripe test credentials are not configured.'
            );
        }

        return $secret;
    }

    public function environment(): string
    {
        return 'test';
    }

    public function isLiveMode(): bool
    {
        return false;
    }

    public function configurationStatus(): array
    {
        $configured = false;

        try {
            $this->secretKey();
            $configured = true;
        } catch (RuntimeException $exception) {
            $configured = false;
        }

        return [
            'provider' => 'stripe',
            'environment' => 'test',
            'livemode' => false,
            'configured' => $configured,
            'credential_source' => 'environment',
            'database_activation_enabled' => false,
        ];
    }
}
