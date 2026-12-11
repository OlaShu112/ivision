<?php

namespace App\Services\Domains\Payments;

use App\Services\Payments\PlatformStripeCredentialService;
use Stripe\StripeClient;
use DomainException;

class DomainPaymentReadinessService
{
    public function __construct(
        private PlatformStripeCredentialService $credentials
    ) {
    }

    public function assertReady(): void
    {
        $required = [
            'domains.enabled',
            'domains.search_enabled',
            'domains.checkout_enabled',
            'domain-payments.settlement_ready',
            ...(app(\App\Services\Domains\Payments\DomainPaymentModeService::class)->livemode() ? ['finance.live_operations_enabled'] : []),
            'commerce-tax.configured',
            'commerce-tax.profitability.configured',
        ];

        foreach ($required as $setting) {
            if (config($setting) !== true) {
                throw new DomainException(
                    'Domain payments are not currently available.'
                );
            }
        }

        if ($this->credentials->environment() !== 'live') {
            throw new DomainException(
                'Production domains require the live payment environment.'
            );
        }

        if ($this->credentials->currency() !== 'gbp') {
            throw new DomainException(
                'Domain payments require GBP.'
            );
        }

        $accountId = config(
            'domain-payments.stripe_account_id'
        );

        if (
            !is_string($accountId) ||
            !preg_match('/^acct_[A-Za-z0-9]+$/D', $accountId)
        ) {
            throw new DomainException(
                'The platform payment account has not been verified.'
            );
        }

        $secret = $this->credentials->secretKey();

        if (!$secret) {
            throw new DomainException(
                'Payment credentials are unavailable.'
            );
        }

        $this->credentials->validateSecretKey(
            $secret,
            'live'
        );

        $webhook = config('domain-payments.webhook_secret');

        if (
            !is_string($webhook) ||
            !str_starts_with($webhook, 'whsec_')
        ) {
            throw new DomainException(
                'Payment webhook configuration is incomplete.'
            );
        }
    }

    public function client(): StripeClient
    {
        $this->assertReady();

        $client = new StripeClient(
            $this->credentials->secretKey()
        );

        $account = $client->accounts->retrieve();

        if (
            $account->id !== config(
                'domain-payments.stripe_account_id'
            ) ||
            !$account->charges_enabled
        ) {
            throw new DomainException(
                'The configured Stripe account cannot accept domain payments.'
            );
        }

        return $client;
    }
}
