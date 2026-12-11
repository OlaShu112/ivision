<?php

namespace App\Services\Finance;

use InvalidArgumentException;

class PlatformCurrencyConversionService
{
    public function convert(
        int $amountMinor,
        string $sourceCurrency,
        string $targetCurrency,
        string $exchangeRate
    ): array {
        $sourceCurrency = strtoupper($sourceCurrency);
        $targetCurrency = strtoupper($targetCurrency);

        $supported = ['GBP', 'USD', 'EUR'];

        if (
            !in_array($sourceCurrency, $supported, true) ||
            !in_array($targetCurrency, $supported, true)
        ) {
            throw new InvalidArgumentException(
                'Unsupported currency.'
            );
        }

        if ($amountMinor < 0 || $amountMinor > 100000000) {
            throw new InvalidArgumentException(
                'Invalid monetary amount.'
            );
        }

        if (!preg_match(
            '/^\d{1,2}(?:\.\d{1,8})?$/D',
            $exchangeRate
        )) {
            throw new InvalidArgumentException(
                'Invalid exchange rate.'
            );
        }

        $parts = explode('.', $exchangeRate, 2);

        $scaledRate =
            ((int) $parts[0] * 100000000)
            + (int) str_pad(
                $parts[1] ?? '',
                8,
                '0'
            );

        if ($scaledRate <= 0 || $scaledRate > 10000000000) {
            throw new InvalidArgumentException(
                'Exchange rate is outside the supported range.'
            );
        }

        if (
            $sourceCurrency === $targetCurrency &&
            $scaledRate !== 100000000
        ) {
            throw new InvalidArgumentException(
                'Identical currencies require an exchange rate of 1.'
            );
        }

        // Round converted costs upwards to the nearest minor unit.
        $converted = intdiv(
            ($amountMinor * $scaledRate) + 99999999,
            100000000
        );

        return [
            'source_currency' => $sourceCurrency,
            'target_currency' => $targetCurrency,
            'source_amount_minor' => $amountMinor,
            'exchange_rate' => $exchangeRate,
            'converted_amount_minor' => $converted,
            'rounding' => 'ceiling',
        ];
    }
}
