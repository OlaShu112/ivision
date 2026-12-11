<?php

namespace App\Services\Domains\Payments;

use Stripe\StripeClient;
use DomainException;

class DomainStripeSettlementConnection
{
    public function __construct(
        private readonly DomainPaymentModeService $mode
    ) {
    }

    public function environment(): string
    {
        return $this->mode->environment();
    }

    public function livemode(): bool
    {
        return $this->mode->livemode();
    }

    public function accountId(): string
    {
        $this->mode->assertEnabled();

        $account = config(
            'domain-payments.stripe_account_id'
        );

        if (
            !is_string($account) ||
            !preg_match('/^acct_[A-Za-z0-9]+$/D', $account)
        ) {
            throw new DomainException(
                'Domain Stripe account is not configured.'
            );
        }

        return $account;
    }

    public function webhookSecret(): string
    {
        $this->mode->assertEnabled();

        $secret = config(
            'domain-payments.webhook_secret'
        );

        if (
            !is_string($secret) ||
            !str_starts_with($secret, 'whsec_')
        ) {
            throw new DomainException(
                'Domain webhook credentials are unavailable.'
            );
        }

        return $secret;
    }

    public function client(): StripeClient
    {
        $this->mode->assertEnabled();

        $client = new StripeClient(
            $this->mode->secretKey()
        );

        $account = $client->accounts->retrieve();

        if ($account->id !== $this->accountId()) {
            throw new DomainException(
                'Stripe settlement account mismatch.'
            );
        }

        return $client;
    }
}
