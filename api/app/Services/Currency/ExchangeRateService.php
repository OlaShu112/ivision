<?php

namespace App\Services\Currency;

use App\Models\Currency;
use App\Models\ExchangeRate;
use Illuminate\Validation\ValidationException;
use Brick\Math\BigDecimal;

class ExchangeRateService
{
    public function __construct(
        private readonly CurrencyService $currencies,
        private readonly MoneyService $money
    ) {
    }

    /*
    |--------------------------------------------------------------------------
    | Retrieve Latest Valid Exchange Rate
    |--------------------------------------------------------------------------
    */

    public function getLatestRate(
        Currency $baseCurrency,
        Currency $targetCurrency
    ): ?ExchangeRate {
        if ($baseCurrency->id === $targetCurrency->id) {
            return null;
        }

        return ExchangeRate::query()
            ->forPair(
                $baseCurrency->id,
                $targetCurrency->id
            )
            ->current()
            ->latestEffective()
            ->first();
    }

    /*
    |--------------------------------------------------------------------------
    | Require Valid Exchange Rate
    |--------------------------------------------------------------------------
    */

    public function requireRate(
        Currency $baseCurrency,
        Currency $targetCurrency
    ): ExchangeRate {
        $rate = $this->getLatestRate(
            $baseCurrency,
            $targetCurrency
        );

        if (!$rate || !$rate->isUsable()) {
            throw ValidationException::withMessages([
                'currency' =>
                    'A valid exchange rate is unavailable.',
            ]);
        }

        return $rate;
    }

    /*
    |--------------------------------------------------------------------------
    | Convert Currency
    |--------------------------------------------------------------------------
    */

    public function convert(
        int $amountMinor,
        string $baseCode,
        string $targetCode
    ): array {
        $baseCurrency = $this->currencies
            ->requireActiveCurrency($baseCode);

        $targetCurrency = $this->currencies
            ->requireActiveCurrency($targetCode);

        if ($baseCurrency->id === $targetCurrency->id) {
            return [
                'base_currency' => $baseCurrency->code,

                'target_currency' => $targetCurrency->code,

                'original_amount_minor' => $amountMinor,

                'converted_amount_minor' => $amountMinor,

                'exchange_rate' => '1',

                'exchange_rate_id' => null,

                'provider' => null,
            ];
        }

        if (
            !config('currencies.exchange_rates.enabled', false)
            || !$targetCurrency->supportsAutomaticConversion()
        ) {
            throw ValidationException::withMessages([
                'currency' =>
                    'Currency conversion is currently disabled.',
            ]);
        }

        $rate = $this->requireRate(
            $baseCurrency,
            $targetCurrency
        );

        $convertedAmount = $this->money->convertMinor(
            $amountMinor,
            $baseCurrency,
            $targetCurrency,
            (string) $rate->rate
        );

        return [
            'base_currency' => $baseCurrency->code,

            'target_currency' => $targetCurrency->code,

            'original_amount_minor' => $amountMinor,

            'converted_amount_minor' => $convertedAmount,

            'exchange_rate' => (string) $rate->rate,

            'exchange_rate_id' => $rate->id,

            'provider' => $rate->provider,

            'effective_at' =>
                $rate->effective_at?->toIso8601String(),

            'expires_at' =>
                $rate->expires_at?->toIso8601String(),
        ];
    }

    /*
    |--------------------------------------------------------------------------
    | Validate Exchange Rate
    |--------------------------------------------------------------------------
    */

    public function validateRate(
        string $rate
    ): void {
        if (
            !preg_match(
                '/^\d{1,12}(?:\.\d{1,12})?$/',
                $rate
            )
            || BigDecimal::of($rate)->isLessThanOrEqualTo(0)
        ) {
            throw ValidationException::withMessages([
                'rate' =>
                    'The exchange rate must be a valid positive decimal.',
            ]);
        }
    }

    /*
    |--------------------------------------------------------------------------
    | Exchange Rate Information
    |--------------------------------------------------------------------------
    */

    public function describe(
        ExchangeRate $rate
    ): array {
        $rate->loadMissing([
            'baseCurrency',
            'targetCurrency',
        ]);

        return [
            'id' => $rate->id,

            'base_currency' =>
                $rate->baseCurrency?->code,

            'target_currency' =>
                $rate->targetCurrency?->code,

            'rate' => (string) $rate->rate,

            'provider' => $rate->provider,

            'is_manual' => $rate->is_manual,

            'is_usable' => $rate->isUsable(),

            'effective_at' =>
                $rate->effective_at?->toIso8601String(),

            'expires_at' =>
                $rate->expires_at?->toIso8601String(),
        ];
    }
}