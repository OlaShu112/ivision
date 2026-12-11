<?php

namespace App\Services\Domains\Payments;

use App\Services\Payments\PlatformStripeCredentialService;
use DomainException;

class DomainPaymentModeService
{
    public function __construct(
        private readonly PlatformStripeCredentialService $credentials
    ) {
    }

    public function environment(): string
    {
        $environment = config(
            'domain-payments.environment'
        );

        if (!in_array($environment, ['test', 'live'], true)) {
            throw new DomainException(
                'Invalid domain payment environment.'
            );
        }

        return $environment;
    }

    public function livemode(): bool
    {
        return $this->environment() === 'live';
    }

    public function assertEnabled(): void
    {
        $environment = $this->environment();

        $enabled = config(
            "domain-payments.{$environment}_payments_enabled"
        );

        if ($enabled !== true) {
            throw new DomainException(
                'The selected domain payment mode is unavailable.'
            );
        }

        if ($this->credentials->environment() !== $environment) {
            throw new DomainException(
                'Stripe credential environment mismatch.'
            );
        }

        if (
            $this->livemode() &&
            config('finance.live_operations_enabled') !== true
        ) {
            throw new DomainException(
                'Live financial operations are unavailable.'
            );
        }
    }

    public function assertPaymentEnvironment(
        string $environment
    ): void {
        $this->assertEnabled();

        if ($environment !== $this->environment()) {
            throw new DomainException(
                'Payment environment mismatch.'
            );
        }
    }

    public function assertProviderMode(
        bool $livemode
    ): void {
        $this->assertEnabled();

        if ($livemode !== $this->livemode()) {
            throw new DomainException(
                'Stripe provider environment mismatch.'
            );
        }
    }

    public function secretKey(): string
    {
        $this->assertEnabled();

        $secret = $this->credentials->secretKey();

        $prefix = $this->livemode()
            ? 'sk_live_'
            : 'sk_test_';

        if (
            !is_string($secret) ||
            !str_starts_with($secret, $prefix)
        ) {
            throw new DomainException(
                'Stripe credentials do not match payment mode.'
            );
        }

        return $secret;
    }
}
