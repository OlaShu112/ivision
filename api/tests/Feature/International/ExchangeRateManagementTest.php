<?php

namespace Tests\Feature\International;

use App\Models\ExchangeRate;

class ExchangeRateManagementTest extends InternationalTestCase
{
    protected function ratePayload(
        array $overrides = []
    ): array {
        $base = $this->currency('GBP');

        $target = $this->currency('USD');

        return [
            'base_currency_id' => $base->id,

            'target_currency_id' => $target->id,

            'rate' => '1.250000000000',

            'source_reference' =>
                'Automated test fixture',

            'effective_at' =>
                now()->subMinute()->toDateTimeString(),

            'expires_at' =>
                now()->addHour()->toDateTimeString(),

            'reason' => $this->uniqueReason(),

            ...$overrides,
        ];
    }

    public function test_authorised_administrator_can_create_manual_exchange_rate(): void
    {
        $administrator = $this->administrator([
            'international.exchange_rates.manage',
        ]);

        $this->authenticate($administrator);

        $payload = $this->ratePayload();

        $response = $this->postJson(
            self::BASE_URL . '/exchange-rates',
            $payload
        )
            ->assertCreated()
            ->assertJsonPath(
                'data.provider',
                'manual'
            )
            ->assertJsonPath(
                'data.is_manual',
                true
            );

        $this->assertDatabaseHas(
            'exchange_rates',
            [
                'id' => $response->json('data.id'),

                'base_currency_id' =>
                    $payload['base_currency_id'],

                'target_currency_id' =>
                    $payload['target_currency_id'],

                'provider' => 'manual',

                'created_by' => $administrator->id,
            ]
        );
    }

    public function test_exchange_rate_must_be_positive(): void
    {
        $administrator = $this->administrator([
            'international.exchange_rates.manage',
        ]);

        $this->authenticate($administrator);

        foreach ([
            '0',
            '-1.25',
            'invalid',
        ] as $invalidRate) {
            $this->postJson(
                self::BASE_URL . '/exchange-rates',
                $this->ratePayload([
                    'rate' => $invalidRate,
                ])
            )
                ->assertUnprocessable()
                ->assertJsonValidationErrors('rate');
        }
    }

    public function test_exchange_rate_requires_documented_source(): void
    {
        $administrator = $this->administrator([
            'international.exchange_rates.manage',
        ]);

        $this->authenticate($administrator);

        $payload = $this->ratePayload();

        unset($payload['source_reference']);

        $this->postJson(
            self::BASE_URL . '/exchange-rates',
            $payload
        )
            ->assertUnprocessable()
            ->assertJsonValidationErrors(
                'source_reference'
            );
    }

    public function test_exchange_rate_currencies_must_be_different(): void
    {
        $administrator = $this->administrator([
            'international.exchange_rates.manage',
        ]);

        $this->authenticate($administrator);

        $payload = $this->ratePayload();

        $payload['target_currency_id'] =
            $payload['base_currency_id'];

        $this->postJson(
            self::BASE_URL . '/exchange-rates',
            $payload
        )
            ->assertUnprocessable()
            ->assertJsonValidationErrors(
                'target_currency_id'
            );
    }

    public function test_future_exchange_rate_is_rejected(): void
    {
        $administrator = $this->administrator([
            'international.exchange_rates.manage',
        ]);

        $this->authenticate($administrator);

        $this->postJson(
            self::BASE_URL . '/exchange-rates',
            $this->ratePayload([
                'effective_at' =>
                    now()->addDay()->toDateTimeString(),
            ])
        )
            ->assertUnprocessable()
            ->assertJsonValidationErrors(
                'effective_at'
            );
    }

    public function test_expired_exchange_rate_is_rejected(): void
    {
        $administrator = $this->administrator([
            'international.exchange_rates.manage',
        ]);

        $this->authenticate($administrator);

        $this->postJson(
            self::BASE_URL . '/exchange-rates',
            $this->ratePayload([
                'effective_at' =>
                    now()->subDays(2)
                        ->toDateTimeString(),

                'expires_at' =>
                    now()->subDay()
                        ->toDateTimeString(),
            ])
        )
            ->assertUnprocessable()
            ->assertJsonValidationErrors(
                'expires_at'
            );
    }

    public function test_duplicate_exchange_rate_is_rejected(): void
    {
        $administrator = $this->administrator([
            'international.exchange_rates.manage',
        ]);

        $this->authenticate($administrator);

        $payload = $this->ratePayload();

        $this->postJson(
            self::BASE_URL . '/exchange-rates',
            $payload
        )->assertCreated();

        $this->postJson(
            self::BASE_URL . '/exchange-rates',
            $payload
        )
            ->assertUnprocessable()
            ->assertJsonValidationErrors(
                'effective_at'
            );
    }

    public function test_new_rate_preserves_previous_exchange_rate(): void
    {
        $administrator = $this->administrator([
            'international.exchange_rates.manage',
        ]);

        $this->authenticate($administrator);

        $payload = $this->ratePayload([
            'effective_at' =>
                now()->subMinutes(10)
                    ->toDateTimeString(),
        ]);

        $first = $this->postJson(
            self::BASE_URL . '/exchange-rates',
            $payload
        )->assertCreated();

        $firstId = $first->json('data.id');

        $this->postJson(
            self::BASE_URL . '/exchange-rates',
            [
                ...$payload,

                'rate' => '1.300000000000',

                'effective_at' =>
                    now()->subMinute()
                        ->toDateTimeString(),
            ]
        )->assertCreated();

        $previousRate = ExchangeRate::findOrFail(
            $firstId
        );

        $this->assertSame(
            '1.250000000000',
            $previousRate->rate
        );
    }

    public function test_exchange_rate_creation_is_audited(): void
    {
        $administrator = $this->administrator([
            'international.exchange_rates.manage',
        ]);

        $this->authenticate($administrator);

        $response = $this->postJson(
            self::BASE_URL . '/exchange-rates',
            $this->ratePayload()
        )->assertCreated();

        $this->assertDatabaseHas('audit_logs', [
            'action' =>
                'international.exchange_rate.created',

            'user_id' => $administrator->id,

            'entity_id' =>
                $response->json('data.id'),
        ]);
    }

    public function test_exchange_rate_creation_does_not_enable_conversion(): void
    {
        $administrator = $this->administrator([
            'international.exchange_rates.manage',
        ]);

        $this->authenticate($administrator);

        $this->postJson(
            self::BASE_URL . '/exchange-rates',
            $this->ratePayload()
        )->assertCreated();

        $this->assertFalse(
            config(
                'currencies.exchange_rates.enabled'
            )
        );

        $this->assertFalse(
            config(
                'currencies.pricing.allow_automatic_conversion'
            )
        );
    }

    public function test_historical_exchange_rate_cannot_be_deleted_through_api(): void
    {
        $administrator = $this->administrator([
            'international.exchange_rates.manage',
        ]);

        $this->authenticate($administrator);

        $response = $this->postJson(
            self::BASE_URL . '/exchange-rates',
            $this->ratePayload()
        )->assertCreated();

        $rateId = $response->json('data.id');

        $this->deleteJson(
            self::BASE_URL
                . '/exchange-rates/'
                . $rateId
        )->assertStatus(405);

        $this->assertDatabaseHas(
            'exchange_rates',
            [
                'id' => $rateId,
            ]
        );
    }
}