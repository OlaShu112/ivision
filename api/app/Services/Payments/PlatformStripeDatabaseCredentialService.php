<?php

namespace App\Services\Payments;

use App\Models\PlatformPaymentSetting;
use RuntimeException;

class PlatformStripeDatabaseCredentialService
{
    public function setting(
        string $environment
    ): PlatformPaymentSetting {

        if (!in_array($environment, ['test', 'live'], true)) {

            throw new RuntimeException(
                'Invalid Stripe environment.'
            );
        }

        $setting = PlatformPaymentSetting::query()
            ->where('provider', 'stripe')
            ->where('environment', $environment)
            ->first();

        if (!$setting) {

            throw new RuntimeException(
                'Stripe configuration is unavailable.'
            );
        }

        return $setting;
    }

    public function credentials(
        string $environment
    ): array {

        $setting = $this->setting($environment);

        $secret = trim((string) $setting->secret_key);

        $publishable = trim(
            (string) $setting->publishable_key
        );

        $webhook = trim(
            (string) $setting->webhook_secret
        );

        if (
            !$setting->verified_at
            || !$setting->stripe_account_id
            || $setting->credential_version < 1
        ) {

            throw new RuntimeException(
                'Stripe credentials have not been verified.'
            );
        }

        app(PlatformStripeCredentialService::class)
            ->validateSecretKey($secret, $environment);

        if (
            !str_starts_with(
                $publishable,
                'pk_' . $environment . '_'
            )
        ) {

            throw new RuntimeException(
                'Stripe publishable key environment mismatch.'
            );
        }

        if (!str_starts_with($webhook, 'whsec_')) {

            throw new RuntimeException(
                'Stripe webhook signing secret is not configured.'
            );
        }

        return [

            'environment' => $environment,

            'livemode' => $environment === 'live',

            'secret_key' => $secret,

            'publishable_key' => $publishable,

            'webhook_secret' => $webhook,

            'account_id' => $setting->stripe_account_id,

            'currency' => strtoupper($setting->currency),

            'credential_version' =>
                $setting->credential_version,
        ];
    }

    public function status(
        string $environment
    ): array {

        $setting = $this->setting($environment);

        $credentialsAvailable = false;

        try {

            $this->credentials($environment);

            $credentialsAvailable = true;

        } catch (RuntimeException $exception) {

            $credentialsAvailable = false;
        }

        return [

            'provider' => 'stripe',

            'environment' => $environment,

            'livemode' => $environment === 'live',

            'status' => $setting->status,

            'active' => $setting->is_active,

            'account_id' => $setting->stripe_account_id,

            'currency' => strtoupper($setting->currency),

            'credential_version' =>
                $setting->credential_version,

            'secret_configured' =>
                !empty($setting->secret_key),

            'publishable_configured' =>
                !empty($setting->publishable_key),

            'webhook_configured' =>
                !empty($setting->webhook_secret),

            'verified' =>
                $setting->verified_at !== null,

            'credentials_available' =>
                $credentialsAvailable,

            'credential_source' => 'database',

            'activation_available' => false,
        ];
    }
}
