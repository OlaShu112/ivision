<?php

namespace App\Services\Currency;

use RuntimeException;
use Symfony\Component\Intl\Countries;
use Symfony\Component\Intl\Currencies;

class GlobalCurrencyDataService
{
    private ?array $currencyData = null;

    /*
    |--------------------------------------------------------------------------
    | Load International Reference Data
    |--------------------------------------------------------------------------
    */

    private function loadCurrencyData(): array
    {
        if ($this->currencyData !== null) {
            return $this->currencyData;
        }

        $path = resource_path(
            'data/international/currencyData.json'
        );

        if (!is_readable($path)) {
            throw new RuntimeException(
                'International currency dataset is missing.'
            );
        }

        $data = json_decode(
            file_get_contents($path),
            true,
            512,
            JSON_THROW_ON_ERROR
        );

        $regions = $data['supplemental']
            ['currencyData']['region'] ?? null;

        if (!is_array($regions) || empty($regions)) {
            throw new RuntimeException(
                'International currency dataset is invalid.'
            );
        }

        return $this->currencyData = $regions;
    }

    /*
    |--------------------------------------------------------------------------
    | Resolve Current Legal Tender
    |--------------------------------------------------------------------------
    */

    public function getCountryCurrencies(
        string $countryCode
    ): array {
        $countryCode = strtoupper(trim($countryCode));

        $regions = $this->loadCurrencyData();

        $entries = $regions[$countryCode] ?? [];

        $today = now()->toDateString();

        $currencies = [];

        foreach ($entries as $entry) {
            foreach ($entry as $code => $definition) {
                if (!preg_match('/^[A-Z]{3}$/', $code)) {
                    continue;
                }

                if (
                    ($definition['_tender'] ?? true) === false
                    || ($definition['_tender'] ?? true) === 'false'
                ) {
                    continue;
                }

                $from = $definition['_from'] ?? null;

                $to = $definition['_to'] ?? null;

                if ($from !== null && $from > $today) {
                    continue;
                }

                if ($to !== null && $to < $today) {
                    continue;
                }

                if ($code === 'XXX') {
                    continue;
                }

                if (!Currencies::exists($code)) {
                    continue;
                }

                $currencies[] = $code;
            }
        }

        return array_values(
            array_unique($currencies)
        );
    }

    /*
    |--------------------------------------------------------------------------
    | Default Currency for Country
    |--------------------------------------------------------------------------
    */

    public function getCountryCurrency(
        string $countryCode
    ): ?string {
        $countryCode = strtoupper(trim($countryCode));

        $currencies = $this->getCountryCurrencies(
            $countryCode
        );

        $preferred = config(
            "currencies.countries.{$countryCode}"
        );

        if (
            is_string($preferred)
            && in_array($preferred, $currencies, true)
        ) {
            return $preferred;
        }

        return $currencies[0] ?? null;
    }

    /*
    |--------------------------------------------------------------------------
    | Global Country Definitions
    |--------------------------------------------------------------------------
    */

    public function getCountries(): array
    {
        $countries = [];

        foreach (
            Countries::getNames('en')
            as $code => $name
        ) {
            if (!preg_match('/^[A-Z]{2}$/', $code)) {
                continue;
            }

            $currency = $this->getCountryCurrency($code);

            $countries[$code] = [
                'code' => $code,
                'name' => $name,
                'currency' => $currency,
                'available_currencies' =>
                    $this->getCountryCurrencies($code),
            ];
        }

        return $countries;
    }

    /*
    |--------------------------------------------------------------------------
    | Global Currency Definitions
    |--------------------------------------------------------------------------
    */

    public function getCurrencies(): array
    {
        $currencies = [];

        foreach ($this->getCountries() as $country) {
            foreach (
                $country['available_currencies']
                as $code
            ) {
                if (isset($currencies[$code])) {
                    continue;
                }

                $currencies[$code] = [
                    'code' => $code,

                    'name' => Currencies::getName(
                        $code,
                        'en'
                    ),

                    'symbol' => Currencies::getSymbol(
                        $code,
                        'en'
                    ),

                    'decimals' =>
                        Currencies::getFractionDigits(
                            $code
                        ),
                ];
            }
        }

        ksort($currencies);

        return $currencies;
    }

    /*
    |--------------------------------------------------------------------------
    | Individual Currency Definition
    |--------------------------------------------------------------------------
    */

    public function getCurrency(
        string $code
    ): ?array {
        $code = strtoupper(trim($code));

        return $this->getCurrencies()[$code] ?? null;
    }

    /*
    |--------------------------------------------------------------------------
    | Dataset Statistics
    |--------------------------------------------------------------------------
    */

    public function statistics(): array
    {
        $countries = $this->getCountries();

        $currencies = $this->getCurrencies();

        $unmapped = array_filter(
            $countries,
            fn (array $country): bool =>
                $country['currency'] === null
        );

        return [
            'total_countries' => count($countries),

            'total_currencies' => count($currencies),

            'mapped_countries' =>
                count($countries) - count($unmapped),

            'unmapped_countries' =>
                array_keys($unmapped),
        ];
    }
}