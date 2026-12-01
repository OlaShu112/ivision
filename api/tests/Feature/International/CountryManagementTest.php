<?php

namespace Tests\Feature\International;

class CountryManagementTest extends InternationalTestCase
{
    public function test_administrator_can_update_country_configuration(): void
    {
        $administrator = $this->administrator([
            'international.countries.manage',
        ]);

        $currency = $this->currency('NGN');

        $country = $this->country(
            'NG',
            $currency
        );

        $this->authenticate($administrator);

        $this->patchJson(
            self::BASE_URL
                . '/countries/'
                . $country->id,
            [
                'name' => 'Nigeria',

                'region' => 'Africa',

                'locale' => 'en-NG',

                'reason' => $this->uniqueReason(),
            ]
        )
            ->assertOk()
            ->assertJsonPath('data.code', 'NG')
            ->assertJsonPath('data.region', 'Africa')
            ->assertJsonPath(
                'data.currency.code',
                'NGN'
            );

        $this->assertDatabaseHas('countries', [
            'id' => $country->id,

            'region' => 'Africa',

            'locale' => 'en-NG',
        ]);
    }

    public function test_country_update_requires_reason(): void
    {
        $administrator = $this->administrator([
            'international.countries.manage',
        ]);

        $currency = $this->currency('NGN');

        $country = $this->country(
            'NG',
            $currency
        );

        $this->authenticate($administrator);

        $this->patchJson(
            self::BASE_URL
                . '/countries/'
                . $country->id,
            [
                'region' => 'Africa',
            ]
        )
            ->assertUnprocessable()
            ->assertJsonValidationErrors('reason');
    }

    public function test_active_country_cannot_use_inactive_currency(): void
    {
        $administrator = $this->administrator([
            'international.countries.manage',
        ]);

        $activeCurrency = $this->currency('NGN');

        $inactiveCurrency = $this->currency(
            'USD',
            [
                'is_active' => false,
            ]
        );

        $country = $this->country(
            'NG',
            $activeCurrency
        );

        $this->authenticate($administrator);

        $this->patchJson(
            self::BASE_URL
                . '/countries/'
                . $country->id,
            [
                'currency_id' =>
                    $inactiveCurrency->id,

                'reason' => $this->uniqueReason(),
            ]
        )
            ->assertUnprocessable()
            ->assertJsonValidationErrors(
                'currency_id'
            );

        $this->assertSame(
            $activeCurrency->id,
            $country->fresh()->currency_id
        );
    }

    public function test_registration_activation_is_restricted(): void
    {
        $administrator = $this->administrator([
            'international.countries.manage',
        ]);

        $currency = $this->currency('NGN');

        $country = $this->country(
            'NG',
            $currency
        );

        $this->authenticate($administrator);

        $this->patchJson(
            self::BASE_URL
                . '/countries/'
                . $country->id,
            [
                'registration_enabled' => true,

                'reason' => $this->uniqueReason(),
            ]
        )
            ->assertUnprocessable()
            ->assertJsonValidationErrors(
                'registration_enabled'
            );
    }

    public function test_country_payments_require_supported_currency(): void
    {
        $administrator = $this->administrator([
            'international.countries.manage',
        ]);

        $currency = $this->currency('NGN');

        $country = $this->country(
            'NG',
            $currency
        );

        $this->authenticate($administrator);

        $this->patchJson(
            self::BASE_URL
                . '/countries/'
                . $country->id,
            [
                'payments_enabled' => true,

                'reason' => $this->uniqueReason(),
            ]
        )
            ->assertUnprocessable()
            ->assertJsonValidationErrors(
                'payments_enabled'
            );
    }

    public function test_payment_enabled_country_cannot_change_currency(): void
    {
        $administrator = $this->administrator([
            'international.countries.manage',
        ]);

        $gbp = $this->currency('GBP', [
            'payments_enabled' => true,
        ]);

        $usd = $this->currency('USD', [
            'payments_enabled' => true,
        ]);

        $country = $this->country(
            'GB',
            $gbp,
            [
                'payments_enabled' => true,
            ]
        );

        $this->authenticate($administrator);

        $this->patchJson(
            self::BASE_URL
                . '/countries/'
                . $country->id,
            [
                'currency_id' => $usd->id,

                'reason' => $this->uniqueReason(),
            ]
        )
            ->assertUnprocessable()
            ->assertJsonValidationErrors(
                'currency_id'
            );
    }

    public function test_country_update_creates_audit_record(): void
    {
        $administrator = $this->administrator([
            'international.countries.manage',
        ]);

        $currency = $this->currency('NGN');

        $country = $this->country(
            'NG',
            $currency
        );

        $this->authenticate($administrator);

        $this->patchJson(
            self::BASE_URL
                . '/countries/'
                . $country->id,
            [
                'region' => 'Africa',

                'reason' => $this->uniqueReason(),
            ]
        )->assertOk();

        $this->assertDatabaseHas('audit_logs', [
            'action' =>
                'international.country.updated',

            'user_id' => $administrator->id,

            'entity_id' => $country->id,
        ]);
    }
}