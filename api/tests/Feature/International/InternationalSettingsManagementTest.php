<?php

namespace Tests\Feature\International;

use App\Models\AuditLog;
use App\Models\PlatformSetting;
use App\Services\AuditService;
use App\Services\Currency\InternationalSettingsService;
use RuntimeException;

class InternationalSettingsManagementTest
    extends InternationalTestCase
{
    /*
    |--------------------------------------------------------------------------
    | Authentication
    |--------------------------------------------------------------------------
    */

    public function test_guest_cannot_update_settings(): void
    {
        $this->patchJson(
            self::BASE_URL . '/settings',
            [
                'use_browser_locale' => false,

                'reason' => $this->uniqueReason(),
            ]
        )->assertUnauthorized();
    }

    public function test_administrator_without_permission_cannot_update_settings(): void
    {
        $administrator = $this->administrator();

        $this->authenticate($administrator);

        $this->patchJson(
            self::BASE_URL . '/settings',
            [
                'use_browser_locale' => false,

                'reason' => $this->uniqueReason(),
            ]
        )->assertForbidden();
    }

    public function test_read_permission_does_not_allow_settings_updates(): void
    {
        $administrator = $this->administrator([
            'international.settings.view',
        ]);

        $this->authenticate($administrator);

        $this->patchJson(
            self::BASE_URL . '/settings',
            [
                'use_browser_locale' => false,

                'reason' => $this->uniqueReason(),
            ]
        )->assertForbidden();
    }

    /*
    |--------------------------------------------------------------------------
    | Persistent Settings
    |--------------------------------------------------------------------------
    */

    public function test_authorised_administrator_can_update_settings(): void
    {
        $administrator = $this->administrator([
            'international.settings.manage',
        ]);

        $this->authenticate($administrator);

        $this->patchJson(
            self::BASE_URL . '/settings',
            [
                'use_browser_locale' => false,

                'reason' => $this->uniqueReason(),
            ]
        )
            ->assertOk()
            ->assertJsonPath(
                'data.use_browser_locale',
                false
            );

        $record = PlatformSetting::query()
            ->where('group', 'international')
            ->where(
                'key',
                'international.use_browser_locale'
            )
            ->firstOrFail();

        $this->assertFalse(
            $record->value['value']
        );

        $this->assertEquals(
            $administrator->id,
            $record->updated_by
        );
    }

    public function test_settings_persist_across_requests(): void
    {
        $administrator = $this->administrator([
            'international.settings.view',

            'international.settings.manage',
        ]);

        $this->authenticate($administrator);

        $this->patchJson(
            self::BASE_URL . '/settings',
            [
                'use_browser_locale' => false,

                'reason' => $this->uniqueReason(),
            ]
        )->assertOk();

        $this->getJson(
            self::BASE_URL . '/settings'
        )
            ->assertOk()
            ->assertJsonPath(
                'data.resolution.use_browser_locale',
                false
            );
    }

    public function test_multiple_settings_can_be_updated(): void
    {
        $administrator = $this->administrator([
            'international.settings.manage',
        ]);

        $this->authenticate($administrator);

        $this->patchJson(
            self::BASE_URL . '/settings',
            [
                'allow_manual_selection' => false,

                'use_browser_locale' => false,

                'use_business_country' => true,

                'reason' => $this->uniqueReason(),
            ]
        )
            ->assertOk()
            ->assertJsonPath(
                'data.allow_manual_selection',
                false
            )
            ->assertJsonPath(
                'data.use_browser_locale',
                false
            )
            ->assertJsonPath(
                'data.use_business_country',
                true
            );
    }

    /*
    |--------------------------------------------------------------------------
    | Validation
    |--------------------------------------------------------------------------
    */

    public function test_settings_update_requires_reason(): void
    {
        $administrator = $this->administrator([
            'international.settings.manage',
        ]);

        $this->authenticate($administrator);

        $this->patchJson(
            self::BASE_URL . '/settings',
            [
                'use_browser_locale' => false,
            ]
        )
            ->assertUnprocessable()
            ->assertJsonValidationErrors('reason');
    }

    public function test_whitespace_reason_is_rejected(): void
    {
        $administrator = $this->administrator([
            'international.settings.manage',
        ]);

        $this->authenticate($administrator);

        $this->patchJson(
            self::BASE_URL . '/settings',
            [
                'use_browser_locale' => false,

                'reason' => '          ',
            ]
        )
            ->assertUnprocessable()
            ->assertJsonValidationErrors('reason');
    }

    public function test_invalid_boolean_value_is_rejected(): void
    {
        $administrator = $this->administrator([
            'international.settings.manage',
        ]);

        $this->authenticate($administrator);

        $this->patchJson(
            self::BASE_URL . '/settings',
            [
                'use_browser_locale' => 'invalid',

                'reason' => $this->uniqueReason(),
            ]
        )
            ->assertUnprocessable()
            ->assertJsonValidationErrors(
                'use_browser_locale'
            );
    }

    public function test_empty_settings_update_is_rejected(): void
    {
        $administrator = $this->administrator([
            'international.settings.manage',
        ]);

        $this->authenticate($administrator);

        $this->patchJson(
            self::BASE_URL . '/settings',
            [
                'reason' => $this->uniqueReason(),
            ]
        )
            ->assertUnprocessable()
            ->assertJsonValidationErrors('settings');
    }

    /*
    |--------------------------------------------------------------------------
    | Protected Configuration
    |--------------------------------------------------------------------------
    */

    public function test_protected_settings_cannot_be_modified(): void
    {
        $administrator = $this->administrator([
            'international.settings.manage',
        ]);

        $this->authenticate($administrator);

        $protected = [
            'default_currency' => 'USD',

            'reporting_currency' => 'EUR',

            'fallback_currency' => 'USD',

            'allow_payment_activation' => true,

            'allow_registration_activation' => true,

            'allow_automatic_conversion' => true,

            'use_ip_geolocation' => true,

            'preserve_existing_agreements' => false,
        ];

        foreach ($protected as $key => $value) {
            $this->patchJson(
                self::BASE_URL . '/settings',
                [
                    $key => $value,

                    'reason' => $this->uniqueReason(),
                ]
            )
                ->assertUnprocessable()
                ->assertJsonValidationErrors(
                    'settings'
                );
        }
    }

    /*
    |--------------------------------------------------------------------------
    | Audit History
    |--------------------------------------------------------------------------
    */

    public function test_settings_update_creates_history_and_audit_record(): void
    {
        $administrator = $this->administrator([
            'international.settings.manage',

            'international.audit.view',
        ]);

        $this->authenticate($administrator);

        $current = app(
            InternationalSettingsService::class
        )->all()['use_browser_locale'];

        $reason = $this->uniqueReason();

        $this->patchJson(
            self::BASE_URL . '/settings',
            [
                'use_browser_locale' => !$current,

                'reason' => $reason,
            ]
        )->assertOk();

        $this->assertDatabaseHas(
            'platform_setting_histories',
            [
                'user_id' => $administrator->id,

                'section' => 'international',

                'setting_key' =>
                    'international.use_browser_locale',

                'action' => 'setting.updated',
            ]
        );

        $audit = AuditLog::query()
            ->where(
                'action',
                'international.settings.updated'
            )
            ->where(
                'user_id',
                $administrator->id
            )
            ->latest('id')
            ->firstOrFail();

        $this->assertSame(
            $reason,
            $audit->metadata['reason']
        );

        $this->assertSame(
            $current,
            $audit->metadata['before']['use_browser_locale']
        );

        $this->assertSame(
            !$current,
            $audit->metadata['after']['use_browser_locale']
        );

        $this->getJson(
            self::BASE_URL
                . '/audit-logs/'
                . $audit->id
        )
            ->assertOk()
            ->assertJsonPath(
                'data.reason',
                $reason
            );
    }

    /*
    |--------------------------------------------------------------------------
    | Transaction Integrity
    |--------------------------------------------------------------------------
    */

    public function test_settings_update_rolls_back_when_audit_fails(): void
    {
        $administrator = $this->administrator([
            'international.settings.manage',
        ]);

        $this->authenticate($administrator);

        $current = app(
            InternationalSettingsService::class
        )->all()['use_browser_locale'];

        $this->partialMock(
            AuditService::class,
            function ($mock) {
                $mock->shouldReceive('record')
                    ->once()
                    ->andThrow(
                        new RuntimeException(
                            'Simulated audit failure.'
                        )
                    );
            }
        );

        $this->patchJson(
            self::BASE_URL . '/settings',
            [
                'use_browser_locale' => !$current,

                'reason' => $this->uniqueReason(),
            ]
        )->assertStatus(500);

        $this->assertSame(
            $current,
            app(
                InternationalSettingsService::class
            )->all()['use_browser_locale']
        );

        $this->assertDatabaseMissing(
            'platform_setting_histories',
            [
                'user_id' => $administrator->id,

                'section' => 'international',

                'setting_key' =>
                    'international.use_browser_locale',
            ]
        );
    }

    public function test_unchanged_settings_do_not_create_duplicate_audit_records(): void
    {
        $administrator = $this->administrator([
            'international.settings.manage',
        ]);

        $this->authenticate($administrator);

        $current = app(
            InternationalSettingsService::class
        )->all()['use_browser_locale'];

        $this->patchJson(
            self::BASE_URL . '/settings',
            [
                'use_browser_locale' => $current,

                'reason' => $this->uniqueReason(),
            ]
        )->assertOk();

        $this->assertDatabaseMissing(
            'audit_logs',
            [
                'user_id' => $administrator->id,

                'action' =>
                    'international.settings.updated',
            ]
        );
    }
}