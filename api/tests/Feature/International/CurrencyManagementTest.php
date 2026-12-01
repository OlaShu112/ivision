<?php

namespace Tests\Feature\International;

use App\Models\AuditLog;
use App\Services\Currency\InternationalAuditService;
use RuntimeException;

class CurrencyManagementTest extends InternationalTestCase
{
    public function test_administrator_can_update_currency(): void
    {
        $administrator = $this->administrator([
            'international.currencies.manage',
        ]);

        $currency = $this->currency('NGN');

        $this->authenticate($administrator);

        $this->patchJson(
            self::BASE_URL
                . '/currencies/'
                . $currency->id,
            [
                'name' => 'Nigerian Naira',

                'symbol' => '₦',

                'locale' => 'en-NG',

                'reason' => $this->uniqueReason(),
            ]
        )
            ->assertOk()
            ->assertJsonPath('data.code', 'NGN')
            ->assertJsonPath('data.symbol', '₦');

        $this->assertDatabaseHas('currencies', [
            'id' => $currency->id,

            'name' => 'Nigerian Naira',

            'symbol' => '₦',
        ]);
    }

    public function test_currency_update_requires_reason(): void
    {
        $administrator = $this->administrator([
            'international.currencies.manage',
        ]);

        $currency = $this->currency('USD');

        $this->authenticate($administrator);

        $this->patchJson(
            self::BASE_URL
                . '/currencies/'
                . $currency->id,
            [
                'symbol' => '$',
            ]
        )
            ->assertUnprocessable()
            ->assertJsonValidationErrors('reason');
    }

    public function test_default_currency_cannot_be_deactivated(): void
    {
        $administrator = $this->administrator([
            'international.currencies.manage',
        ]);

        $currency = $this->currency('GBP');

        $this->authenticate($administrator);

        $this->patchJson(
            self::BASE_URL
                . '/currencies/'
                . $currency->id,
            [
                'is_active' => false,

                'reason' => $this->uniqueReason(),
            ]
        )
            ->assertUnprocessable()
            ->assertJsonValidationErrors('is_active');

        $this->assertTrue(
            $currency->fresh()->is_active
        );
    }

    public function test_currency_with_active_country_cannot_be_deactivated(): void
    {
        $administrator = $this->administrator([
            'international.currencies.manage',
        ]);

        $currency = $this->currency('NGN');

        $this->country('NG', $currency);

        $this->authenticate($administrator);

        $this->patchJson(
            self::BASE_URL
                . '/currencies/'
                . $currency->id,
            [
                'is_active' => false,

                'reason' => $this->uniqueReason(),
            ]
        )
            ->assertUnprocessable()
            ->assertJsonValidationErrors('is_active');
    }

    public function test_unapproved_currency_payments_cannot_be_enabled(): void
    {
        $administrator = $this->administrator([
            'international.currencies.manage',
        ]);

        $currency = $this->currency('NGN');

        $this->authenticate($administrator);

        $this->patchJson(
            self::BASE_URL
                . '/currencies/'
                . $currency->id,
            [
                'payments_enabled' => true,

                'reason' => $this->uniqueReason(),
            ]
        )
            ->assertUnprocessable()
            ->assertJsonValidationErrors(
                'payments_enabled'
            );

        $this->assertFalse(
            $currency->fresh()->payments_enabled
        );
    }

    public function test_automatic_conversion_requires_enabled_exchange_service(): void
    {
        $administrator = $this->administrator([
            'international.currencies.manage',
        ]);

        $currency = $this->currency('USD');

        $this->authenticate($administrator);

        $this->patchJson(
            self::BASE_URL
                . '/currencies/'
                . $currency->id,
            [
                'automatic_conversion_enabled' =>
                    true,

                'reason' => $this->uniqueReason(),
            ]
        )
            ->assertUnprocessable()
            ->assertJsonValidationErrors(
                'automatic_conversion_enabled'
            );
    }

    public function test_currency_code_and_precision_cannot_be_modified(): void
    {
        $administrator = $this->administrator([
            'international.currencies.manage',
        ]);

        $currency = $this->currency('USD');

        $this->authenticate($administrator);

        $this->patchJson(
            self::BASE_URL
                . '/currencies/'
                . $currency->id,
            [
                'code' => 'EUR',

                'decimal_places' => 0,

                'reason' => $this->uniqueReason(),
            ]
        )->assertOk();

        $currency->refresh();

        $this->assertSame(
            'USD',
            $currency->code
        );

        $this->assertSame(
            2,
            $currency->decimal_places
        );
    }

    public function test_currency_update_creates_audit_record(): void
    {
        $administrator = $this->administrator([
            'international.currencies.manage',
        ]);

        $currency = $this->currency('NGN');

        $reason = $this->uniqueReason();

        $this->authenticate($administrator);

        $this->patchJson(
            self::BASE_URL
                . '/currencies/'
                . $currency->id,
            [
                'symbol' => '₦',

                'reason' => $reason,
            ]
        )->assertOk();

        $audit = AuditLog::query()
            ->where(
                'action',
                'international.currency.updated'
            )
            ->where(
                'user_id',
                $administrator->id
            )
            ->where(
                'entity_id',
                $currency->id
            )
            ->latest('id')
            ->first();

        $this->assertNotNull($audit);

        $this->assertSame(
            $reason,
            data_get($audit->metadata, 'reason')
        );

        $this->assertSame(
            'NGN',
            data_get(
                $audit->metadata,
                'before.symbol'
            )
        );

        $this->assertSame(
            '₦',
            data_get(
                $audit->metadata,
                'after.symbol'
            )
        );
    }

    public function test_currency_update_rolls_back_when_audit_fails(): void
    {
        $administrator = $this->administrator([
            'international.currencies.manage',
        ]);

        $currency = $this->currency('NGN');

        $this->authenticate($administrator);

        $this->partialMock(
            InternationalAuditService::class,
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
            self::BASE_URL
                . '/currencies/'
                . $currency->id,
            [
                'symbol' => '₦',

                'reason' => $this->uniqueReason(),
            ]
        )->assertStatus(500);

        $this->assertSame(
            'NGN',
            $currency->fresh()->symbol
        );
    }
}