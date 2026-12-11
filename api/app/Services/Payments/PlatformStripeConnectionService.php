<?php

namespace App\Services\Payments;

use App\Models\PlatformPaymentSetting;
use Stripe\StripeClient;
use Stripe\Exception\ApiErrorException;
use RuntimeException;

class PlatformStripeConnectionService
{
    public function client(
        string $secretKey,
        string $environment = 'test'
    ): StripeClient {

        $secretKey = trim($secretKey);

        if (!in_array($environment, ['test', 'live'], true)) {

            throw new RuntimeException(
                'Invalid Stripe environment.'
            );
        }

        $prefix = $environment === 'live'
            ? 'sk_live_'
            : 'sk_test_';

        if (!str_starts_with($secretKey, $prefix)) {

            throw new RuntimeException(
                'Stripe credential environment mismatch.'
            );
        }

        return new StripeClient($secretKey);
    }

    public function verify(
        string $secretKey,
        string $environment = 'test'
    ): array {

        try {

            $client = $this->client(
                $secretKey,
                $environment
            );

            $account = $client->accounts->retrieve();

            if (empty($account->id)) {

                throw new RuntimeException(
                    'Stripe account identity unavailable.'
                );
            }

            return [

                'connected' => true,

                'provider' => 'stripe',

                'environment' => $environment,

                'account_id' => $account->id,

                'country' => $account->country ?? null,

                'default_currency' => strtoupper(
                    $account->default_currency ?? 'GBP'
                ),

                'charges_enabled' => (bool) (
                    $account->charges_enabled ?? false
                ),

                'payouts_enabled' => (bool) (
                    $account->payouts_enabled ?? false
                ),

                'verified_at' => now()->toIso8601String(),
            ];

        } catch (ApiErrorException $exception) {

            throw new RuntimeException(
                'Stripe connection verification failed.'
            );
        }
    }

    public function verifyReplacement(
        PlatformPaymentSetting $setting,
        string $secretKey
    ): array {

        if ($setting->provider !== 'stripe') {

            throw new RuntimeException(
                'Unsupported payment provider.'
            );
        }

        $environment = $setting->environment;

        $verified = $this->verify(
            $secretKey,
            $environment
        );

        $expectedAccount = $setting->stripe_account_id;

        if (!$expectedAccount) {

            $currentSecret = trim(
                (string) config('stripe.secret', '')
            );

            $prefix = $environment === 'live'
                ? 'sk_live_'
                : 'sk_test_';

            if (str_starts_with($currentSecret, $prefix)) {

                $current = $this->verify(
                    $currentSecret,
                    $environment
                );

                $expectedAccount = $current['account_id'];
            }
        }

        if (
            $expectedAccount
            && $expectedAccount !== $verified['account_id']
        ) {

            throw new RuntimeException(
                'Stripe account replacement is not permitted.'
            );
        }

        return $verified;
    }
}
