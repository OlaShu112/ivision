<?php

namespace App\Services\Currency;

use App\Models\Currency;
use Brick\Math\BigDecimal;
use Brick\Math\RoundingMode;
use InvalidArgumentException;

class MoneyService
{
    /*
    |--------------------------------------------------------------------------
    | Major Units to Minor Units
    |--------------------------------------------------------------------------
    */

    public function toMinor(
        string $amount,
        Currency $currency
    ): int {
        $this->validateAmount($amount);

        $factor = $currency->getMinorUnitFactor();

        return BigDecimal::of($amount)
            ->multipliedBy($factor)
            ->toScale(0, RoundingMode::HalfUp)
            ->toBigInteger()
            ->toInt();
    }

    /*
    |--------------------------------------------------------------------------
    | Minor Units to Major Units
    |--------------------------------------------------------------------------
    */

    public function toMajor(
        int $amountMinor,
        Currency $currency
    ): string {
        if ($amountMinor < 0) {
            throw new InvalidArgumentException(
                'The monetary amount cannot be negative.'
            );
        }

        return (string) BigDecimal::of($amountMinor)
            ->dividedBy(
                $currency->getMinorUnitFactor(),
                $currency->decimal_places,
                RoundingMode::Unnecessary
            );
    }

    /*
    |--------------------------------------------------------------------------
    | Currency Conversion
    |--------------------------------------------------------------------------
    */

    public function convertMinor(
        int $amountMinor,
        Currency $baseCurrency,
        Currency $targetCurrency,
        string $rate
    ): int {
        if ($amountMinor < 0) {
            throw new InvalidArgumentException(
                'The monetary amount cannot be negative.'
            );
        }

        if (
            !preg_match('/^\d+(\.\d+)?$/', $rate)
            || BigDecimal::of($rate)->isLessThanOrEqualTo(0)
        ) {
            throw new InvalidArgumentException(
                'The exchange rate must be positive.'
            );
        }

        if ($baseCurrency->id === $targetCurrency->id) {
            return $amountMinor;
        }

        return BigDecimal::of($amountMinor)
            ->multipliedBy($rate)
            ->multipliedBy(
                $targetCurrency->getMinorUnitFactor()
            )
            ->dividedBy(
                $baseCurrency->getMinorUnitFactor(),
                0,
                RoundingMode::HalfUp
            )
            ->toBigInteger()
            ->toInt();
    }

    /*
    |--------------------------------------------------------------------------
    | Percentage Discount
    |--------------------------------------------------------------------------
    */

    public function percentageDiscount(
        int $amountMinor,
        string $percentage
    ): int {
        if ($amountMinor < 0) {
            throw new InvalidArgumentException(
                'The monetary amount cannot be negative.'
            );
        }

        $this->validateAmount($percentage);

        $discount = BigDecimal::of($percentage);

        if ($discount->isGreaterThan(100)) {
            throw new InvalidArgumentException(
                'Discount must be between 0 and 100.'
            );
        }

        return BigDecimal::of($amountMinor)
            ->multipliedBy($discount)
            ->dividedBy(
                100,
                0,
                RoundingMode::HalfUp
            )
            ->toBigInteger()
            ->toInt();
    }

    /*
    |--------------------------------------------------------------------------
    | Format Monetary Amount
    |--------------------------------------------------------------------------
    */

    public function format(
        int $amountMinor,
        Currency $currency
    ): string {
        $amount = $this->toMajor(
            $amountMinor,
            $currency
        );

        $parts = explode('.', $amount, 2);

        $whole = preg_replace(
            '/\B(?=(\d{3})+(?!\d))/',
            ',',
            $parts[0]
        );

        $formatted = $whole;

        if (isset($parts[1])) {
            $formatted .= '.' . $parts[1];
        }

        return $currency->symbol . $formatted;
    }

    /*
    |--------------------------------------------------------------------------
    | Monetary Response
    |--------------------------------------------------------------------------
    */

    public function describe(
        int $amountMinor,
        Currency $currency
    ): array {
        return [
            'amount_minor' => $amountMinor,

            'amount' => $this->toMajor(
                $amountMinor,
                $currency
            ),

            'currency' => $currency->code,

            'symbol' => $currency->symbol,

            'decimal_places' =>
                $currency->decimal_places,

            'formatted' => $this->format(
                $amountMinor,
                $currency
            ),
        ];
    }

    /*
    |--------------------------------------------------------------------------
    | Validate Monetary Input
    |--------------------------------------------------------------------------
    */

    private function validateAmount(
        string $amount
    ): void {
        if (
            !preg_match(
                '/^\d+(\.\d+)?$/',
                $amount
            )
        ) {
            throw new InvalidArgumentException(
                'Invalid monetary amount.'
            );
        }
    }
}