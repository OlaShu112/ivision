<?php

namespace Tests\Feature\International;

class InternationalSettingsTest extends InternationalTestCase
{
    public function test_guest_cannot_access_settings(): void
    {
        $this->getJson(
            self::BASE_URL . '/settings'
        )->assertUnauthorized();
    }

    public function test_administrator_without_permission_cannot_access_settings(): void
    {
        $administrator = $this->administrator();

        $this->authenticate($administrator);

        $this->getJson(
            self::BASE_URL . '/settings'
        )->assertForbidden();
    }

    public function test_authorised_administrator_can_view_settings(): void
    {
        $administrator = $this->administrator([
            'international.settings.view',
        ]);

        $this->authenticate($administrator);

        $this->getJson(
            self::BASE_URL . '/settings'
        )
            ->assertOk()
            ->assertJsonStructure([
                'data' => [
                    'currencies',
                    'global',
                    'resolution',
                    'exchange_rates',
                    'pricing',
                    'management',
                    'security',
                    'permissions',
                ],

                'meta' => [
                    'configuration_source',
                    'settings_editable',
                    'generated_at',
                ],
            ]);
    }

    public function test_settings_report_current_configuration(): void
    {
        $administrator = $this->administrator([
            'international.settings.view',
        ]);

        $this->authenticate($administrator);

        config([
            'currencies.default' => 'GBP',

            'currencies.reporting_currency' =>
                'GBP',

            'currencies.exchange_rates.enabled' =>
                false,

            'currencies.pricing.allow_automatic_conversion' =>
                false,
        ]);

        $this->getJson(
            self::BASE_URL . '/settings'
        )
            ->assertOk()
            ->assertJsonPath(
                'data.currencies.default_currency',
                'GBP'
            )
            ->assertJsonPath(
                'data.currencies.reporting_currency',
                'GBP'
            )
            ->assertJsonPath(
                'data.exchange_rates.enabled',
                false
            )
            ->assertJsonPath(
                'data.pricing.allow_automatic_conversion',
                false
            );
    }

    public function test_settings_report_administrator_permissions(): void
    {
        $administrator = $this->administrator([
            'international.settings.view',

            'international.currencies.manage',
        ]);

        $this->authenticate($administrator);

        $this->getJson(
            self::BASE_URL . '/settings'
        )
            ->assertOk()
            ->assertJsonPath(
                'data.permissions.can_view_settings',
                true
            )
            ->assertJsonPath(
                'data.permissions.can_manage_currencies',
                true
            )
            ->assertJsonPath(
                'data.permissions.can_manage_countries',
                false
            );
    }

    public function test_settings_cannot_be_modified_through_read_endpoint(): void
    {
        $administrator = $this->administrator([
            'international.settings.view',

            'international.settings.manage',
        ]);

        $this->authenticate($administrator);

        $this->putJson(
            self::BASE_URL . '/settings',
            [
                'default_currency' => 'USD',
            ]
        )->assertStatus(405);

        $this->assertSame(
            'GBP',
            config('currencies.default')
        );
    }
}