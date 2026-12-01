<?php

namespace App\Services\Currency;

use App\Models\Currency;

class CurrencyResolverService
{
    public function __construct(
        private readonly CurrencyService $currencies
    ) {
    }

    /*
    |--------------------------------------------------------------------------
    | Resolve Customer Currency
    |--------------------------------------------------------------------------
    */

    public function resolve(
        ?string $selectedCurrency = null,
        ?string $businessCountry = null,
        ?string $detectedCountry = null,
        ?string $browserLocale = null
    ): array {
        /*
        |--------------------------------------------------------------------------
        | Explicit Currency Selection
        |--------------------------------------------------------------------------
        */

        if (
            $selectedCurrency
            && config(
                'currencies.resolution.allow_manual_selection',
                true
            )
        ) {
            $currency = $this->currencies
                ->findActive($selectedCurrency);

            if ($currency) {
                return $this->result(
                    $currency,
                    'manual_selection'
                );
            }
        }

        /*
        |--------------------------------------------------------------------------
        | Registered Business Country
        |--------------------------------------------------------------------------
        */

        if (
            $businessCountry
            && config(
                'currencies.resolution.use_business_country',
                true
            )
        ) {
            $currency = $this->currencies
                ->getCountryCurrency($businessCountry);

            if ($currency) {
                return $this->result(
                    $currency,
                    'business_country',
                    $businessCountry
                );
            }
        }

        /*
        |--------------------------------------------------------------------------
        | Geographical Location
        |--------------------------------------------------------------------------
        */

        if (
            $detectedCountry
            && config(
                'currencies.resolution.use_ip_geolocation',
                false
            )
        ) {
            $currency = $this->currencies
                ->getCountryCurrency($detectedCountry);

            if ($currency) {
                return $this->result(
                    $currency,
                    'geographical_location',
                    $detectedCountry
                );
            }
        }

        /*
        |--------------------------------------------------------------------------
        | Browser Locale
        |--------------------------------------------------------------------------
        */

        if (
            $browserLocale
            && config(
                'currencies.resolution.use_browser_locale',
                true
            )
        ) {
            $countryCode = $this->extractCountryCode(
                $browserLocale
            );

            if ($countryCode) {
                $currency = $this->currencies
                    ->getCountryCurrency($countryCode);

                if ($currency) {
                    return $this->result(
                        $currency,
                        'browser_locale',
                        $countryCode
                    );
                }
            }
        }

        /*
        |--------------------------------------------------------------------------
        | Fallback Currency
        |--------------------------------------------------------------------------
        */

        $fallbackCode = config(
            'currencies.resolution.fallback_currency',
            'GBP'
        );

        $currency = $this->currencies
            ->findActive($fallbackCode)
            ?? $this->currencies->getDefaultCurrency();

        return $this->result(
            $currency,
            'fallback'
        );
    }

    /*
    |--------------------------------------------------------------------------
    | Extract Country from Locale
    |--------------------------------------------------------------------------
    */

    private function extractCountryCode(
        string $locale
    ): ?string {
        $locale = str_replace('_', '-', trim($locale));

        if (
            preg_match(
                '/^[a-z]{2,3}(?:-[a-z]{4})?-([a-z]{2})(?:-|$)/i',
                $locale,
                $matches
            )
        ) {
            return strtoupper($matches[1]);
        }

        return null;
    }

    /*
    |--------------------------------------------------------------------------
    | Currency Resolution Response
    |--------------------------------------------------------------------------
    */

    private function result(
        Currency $currency,
        string $source,
        ?string $countryCode = null
    ): array {
        return [
            'currency' => $this->currencies
                ->describe($currency),

            'source' => $source,

            'country_code' => $countryCode
                ? strtoupper($countryCode)
                : null,

            'is_fallback' => $source === 'fallback',
        ];
    }
}