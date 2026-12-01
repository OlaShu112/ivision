<?php

namespace App\Services\Currency;

use App\Models\Country;
use App\Models\Currency;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Validation\ValidationException;
use RuntimeException;

class CurrencyService
{
    /*
    |--------------------------------------------------------------------------
    | Retrieve Currency
    |--------------------------------------------------------------------------
    */

    public function find(string $code): ?Currency
    {
        return Currency::query()
            ->where('code', strtoupper(trim($code)))
            ->first();
    }

    public function findActive(string $code): ?Currency
    {
        return Currency::query()
            ->active()
            ->where('code', strtoupper(trim($code)))
            ->first();
    }

    /*
    |--------------------------------------------------------------------------
    | Default Platform Currency
    |--------------------------------------------------------------------------
    */

    public function getDefaultCurrency(): Currency
    {
        $code = config('currencies.default', 'GBP');

        $currency = $this->findActive($code);

        if (!$currency) {
            throw new RuntimeException(
                'The default IVISION currency is unavailable.'
            );
        }

        return $currency;
    }

    /*
    |--------------------------------------------------------------------------
    | Reporting Currency
    |--------------------------------------------------------------------------
    */

    public function getReportingCurrency(): Currency
    {
        $code = config(
            'currencies.reporting_currency',
            'GBP'
        );

        $currency = $this->find($code);

        if (!$currency) {
            throw new RuntimeException(
                'The reporting currency is unavailable.'
            );
        }

        return $currency;
    }

    /*
    |--------------------------------------------------------------------------
    | Available Currencies
    |--------------------------------------------------------------------------
    */

    public function getActiveCurrencies(): Collection
    {
        return Currency::query()
            ->active()
            ->ordered()
            ->get();
    }

    public function getPaymentCurrencies(): Collection
    {
        return Currency::query()
            ->paymentEnabled()
            ->ordered()
            ->get();
    }

    public function getConversionCurrencies(): Collection
    {
        return Currency::query()
            ->conversionEnabled()
            ->ordered()
            ->get();
    }

    /*
    |--------------------------------------------------------------------------
    | Country Currency
    |--------------------------------------------------------------------------
    */

    public function getCountryCurrency(
        string $countryCode
    ): ?Currency {
        $country = Country::query()
            ->with('currency')
            ->where(
                'code',
                strtoupper(trim($countryCode))
            )
            ->first();

        if (!$country || !$country->currency) {
            return null;
        }

        return $country->currency->is_active
            ? $country->currency
            : null;
    }

    /*
    |--------------------------------------------------------------------------
    | Country Availability
    |--------------------------------------------------------------------------
    */

    public function getCountry(
        string $countryCode
    ): ?Country {
        return Country::query()
            ->with('currency')
            ->where(
                'code',
                strtoupper(trim($countryCode))
            )
            ->first();
    }

    /*
    |--------------------------------------------------------------------------
    | Validate Display Currency
    |--------------------------------------------------------------------------
    */

    public function requireActiveCurrency(
        string $code
    ): Currency {
        $currency = $this->findActive($code);

        if (!$currency) {
            throw ValidationException::withMessages([
                'currency' =>
                    'The selected currency is unavailable.',
            ]);
        }

        return $currency;
    }

    /*
    |--------------------------------------------------------------------------
    | Validate Payment Currency
    |--------------------------------------------------------------------------
    */

    public function requirePaymentCurrency(
        string $code
    ): Currency {
        $currency = $this->requireActiveCurrency($code);

        if (!$currency->supportsPayments()) {
            throw ValidationException::withMessages([
                'currency' =>
                    'Payments are not enabled for this currency.',
            ]);
        }

        return $currency;
    }

    /*
    |--------------------------------------------------------------------------
    | Validate Country Payment Availability
    |--------------------------------------------------------------------------
    */

    public function requirePaymentCountry(
        string $countryCode
    ): Country {
        $country = $this->getCountry($countryCode);

        if (!$country || !$country->supportsPayments()) {
            throw ValidationException::withMessages([
                'country' =>
                    'Payments are unavailable for this country.',
            ]);
        }

        return $country;
    }

    /*
    |--------------------------------------------------------------------------
    | Currency Information
    |--------------------------------------------------------------------------
    */

    public function describe(Currency $currency): array
    {
        return [
            'id' => $currency->id,

            'code' => $currency->code,

            'name' => $currency->name,

            'symbol' => $currency->symbol,

            'decimal_places' =>
                $currency->decimal_places,

            'locale' => $currency->locale,

            'is_active' => $currency->is_active,

            'payments_enabled' =>
                $currency->supportsPayments(),

            'automatic_conversion_enabled' =>
                $currency->supportsAutomaticConversion(),

            'is_default' =>
                $currency->isDefaultCurrency(),
        ];
    }
}