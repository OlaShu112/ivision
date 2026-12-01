<?php

namespace Tests\Feature\International;

use App\Models\User;
use App\Services\Currency\InternationalPermissionService;

class InternationalPermissionTest extends InternationalTestCase
{
    public function test_guest_cannot_access_international_overview(): void
    {
        $this->getJson(
            self::BASE_URL . '/overview'
        )->assertUnauthorized();
    }

    public function test_customer_cannot_access_international_overview(): void
    {
        $customer = User::factory()->create([
            'role' => 'customer',
        ]);

        $this->authenticate($customer);

        $this->getJson(
            self::BASE_URL . '/overview'
        )->assertForbidden();
    }

    public function test_administrator_without_permission_is_denied(): void
    {
        $administrator = $this->administrator();

        $this->authenticate($administrator);

        $this->getJson(
            self::BASE_URL . '/overview'
        )->assertForbidden();
    }

    public function test_authorised_administrator_can_view_overview(): void
    {
        $administrator = $this->administrator([
            'international.overview.view',
        ]);

        $this->authenticate($administrator);

        $this->getJson(
            self::BASE_URL . '/overview'
        )
            ->assertOk()
            ->assertJsonStructure([
                'data' => [
                    'currencies',
                    'countries',
                    'exchange_rates',
                    'regional_pricing',
                    'settings',
                ],
            ]);
    }

    public function test_currency_view_permission_does_not_allow_updates(): void
    {
        $administrator = $this->administrator([
            'international.currencies.view',
        ]);

        $currency = $this->currency('USD');

        $this->authenticate($administrator);

        $this->getJson(
            self::BASE_URL . '/currencies'
        )->assertOk();

        $this->patchJson(
            self::BASE_URL
                . '/currencies/'
                . $currency->id,
            [
                'symbol' => '$',

                'reason' =>
                    'Test unauthorised currency update.',
            ]
        )->assertForbidden();
    }

    public function test_expired_permission_is_denied(): void
    {
        $administrator = $this->administrator();

        $this->grantPermission(
            $administrator,
            'international.overview.view',
            [
                'granted_at' => now()->subDays(2),

                'expires_at' => now()->subDay(),
            ]
        );

        $this->authenticate($administrator);

        $this->getJson(
            self::BASE_URL . '/overview'
        )->assertForbidden();
    }

    public function test_future_permission_is_denied(): void
    {
        $administrator = $this->administrator();

        $this->grantPermission(
            $administrator,
            'international.overview.view',
            [
                'granted_at' => now()->addDay(),
            ]
        );

        $this->authenticate($administrator);

        $this->getJson(
            self::BASE_URL . '/overview'
        )->assertForbidden();
    }

    public function test_unknown_permission_is_denied(): void
    {
        $administrator = $this->administrator();

        $service = app(
            InternationalPermissionService::class
        );

        $this->assertFalse(
            $service->hasPermission(
                $administrator,
                'international.invalid.permission'
            )
        );
    }

    public function test_currency_permission_does_not_grant_country_access(): void
    {
        $administrator = $this->administrator([
            'international.currencies.view',
        ]);

        $this->authenticate($administrator);

        $this->getJson(
            self::BASE_URL . '/countries'
        )->assertForbidden();
    }

    public function test_currency_permission_does_not_grant_exchange_rate_access(): void
    {
        $administrator = $this->administrator([
            'international.currencies.view',
        ]);

        $this->authenticate($administrator);

        $this->getJson(
            self::BASE_URL . '/exchange-rates'
        )->assertForbidden();
    }
}