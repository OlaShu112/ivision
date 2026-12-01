<?php

return [

    /*
    |--------------------------------------------------------------------------
    | IVISION Default Currency
    |--------------------------------------------------------------------------
    */

    'default' => env('IVISION_DEFAULT_CURRENCY', 'GBP'),

    'reporting_currency' => 'GBP',
	
	/*
|--------------------------------------------------------------------------
| Global Currency Coverage
|--------------------------------------------------------------------------
*/

'global' => [

    'enabled' => true,

    'dataset' => 'unicode-cldr',

    'recognise_all_countries' => true,

    'recognise_all_currencies' => true,

    'allow_multiple_country_currencies' => true,

    'allow_localised_display' => true,

    'enable_payments_automatically' => false,

    'enable_registration_automatically' => false,

],

    /*
    |--------------------------------------------------------------------------
    | Supported Currency Definitions
    |--------------------------------------------------------------------------
    |
    | These are currency definitions, not confirmation that
    | international payment processing is enabled.
    |
    */

    'supported' => [

        'GBP' => [
            'name' => 'British Pound',
            'symbol' => '£',
            'decimals' => 2,
            'locale' => 'en-GB',
        ],

        'USD' => [
            'name' => 'US Dollar',
            'symbol' => '$',
            'decimals' => 2,
            'locale' => 'en-US',
        ],

        'EUR' => [
            'name' => 'Euro',
            'symbol' => '€',
            'decimals' => 2,
            'locale' => 'en-IE',
        ],

        'NGN' => [
            'name' => 'Nigerian Naira',
            'symbol' => '₦',
            'decimals' => 2,
            'locale' => 'en-NG',
        ],

        'CAD' => [
            'name' => 'Canadian Dollar',
            'symbol' => 'C$',
            'decimals' => 2,
            'locale' => 'en-CA',
        ],

        'AUD' => [
            'name' => 'Australian Dollar',
            'symbol' => 'A$',
            'decimals' => 2,
            'locale' => 'en-AU',
        ],

        'GHS' => [
            'name' => 'Ghanaian Cedi',
            'symbol' => 'GH₵',
            'decimals' => 2,
            'locale' => 'en-GH',
        ],

        'ZAR' => [
            'name' => 'South African Rand',
            'symbol' => 'R',
            'decimals' => 2,
            'locale' => 'en-ZA',
        ],

        'KES' => [
            'name' => 'Kenyan Shilling',
            'symbol' => 'KSh',
            'decimals' => 2,
            'locale' => 'en-KE',
        ],

        'INR' => [
            'name' => 'Indian Rupee',
            'symbol' => '₹',
            'decimals' => 2,
            'locale' => 'en-IN',
        ],

        'AED' => [
            'name' => 'UAE Dirham',
            'symbol' => 'د.إ',
            'decimals' => 2,
            'locale' => 'en-AE',
        ],

        'SAR' => [
            'name' => 'Saudi Riyal',
            'symbol' => '﷼',
            'decimals' => 2,
            'locale' => 'ar-SA',
        ],

        'CHF' => [
            'name' => 'Swiss Franc',
            'symbol' => 'CHF',
            'decimals' => 2,
            'locale' => 'de-CH',
        ],

        'JPY' => [
            'name' => 'Japanese Yen',
            'symbol' => '¥',
            'decimals' => 0,
            'locale' => 'ja-JP',
        ],

        'CNY' => [
            'name' => 'Chinese Yuan',
            'symbol' => '¥',
            'decimals' => 2,
            'locale' => 'zh-CN',
        ],

        'BRL' => [
            'name' => 'Brazilian Real',
            'symbol' => 'R$',
            'decimals' => 2,
            'locale' => 'pt-BR',
        ],

        'NZD' => [
            'name' => 'New Zealand Dollar',
            'symbol' => 'NZ$',
            'decimals' => 2,
            'locale' => 'en-NZ',
        ],

        'SEK' => [
            'name' => 'Swedish Krona',
            'symbol' => 'kr',
            'decimals' => 2,
            'locale' => 'sv-SE',
        ],

        'NOK' => [
            'name' => 'Norwegian Krone',
            'symbol' => 'kr',
            'decimals' => 2,
            'locale' => 'nb-NO',
        ],

        'DKK' => [
            'name' => 'Danish Krone',
            'symbol' => 'kr',
            'decimals' => 2,
            'locale' => 'da-DK',
        ],

        'PLN' => [
            'name' => 'Polish Zloty',
            'symbol' => 'zł',
            'decimals' => 2,
            'locale' => 'pl-PL',
        ],

    ],

    /*
    |--------------------------------------------------------------------------
    | Country to Currency Mapping
    |--------------------------------------------------------------------------
    */

    'countries' => [

        // United Kingdom and North America

        'GB' => 'GBP',
        'US' => 'USD',
        'CA' => 'CAD',

        // Eurozone

        'AT' => 'EUR',
        'BE' => 'EUR',
        'BG' => 'EUR',
        'HR' => 'EUR',
        'CY' => 'EUR',
        'EE' => 'EUR',
        'FI' => 'EUR',
        'FR' => 'EUR',
        'DE' => 'EUR',
        'GR' => 'EUR',
        'IE' => 'EUR',
        'IT' => 'EUR',
        'LV' => 'EUR',
        'LT' => 'EUR',
        'LU' => 'EUR',
        'MT' => 'EUR',
        'NL' => 'EUR',
        'PT' => 'EUR',
        'SK' => 'EUR',
        'SI' => 'EUR',
        'ES' => 'EUR',

        // Other European markets

        'CH' => 'CHF',
        'SE' => 'SEK',
        'NO' => 'NOK',
        'DK' => 'DKK',
        'PL' => 'PLN',

        // Africa

        'NG' => 'NGN',
        'GH' => 'GHS',
        'ZA' => 'ZAR',
        'KE' => 'KES',

        // Asia and Middle East

        'IN' => 'INR',
        'AE' => 'AED',
        'SA' => 'SAR',
        'JP' => 'JPY',
        'CN' => 'CNY',

        // Oceania

        'AU' => 'AUD',
        'NZ' => 'NZD',

        // South America

        'BR' => 'BRL',

    ],

    /*
    |--------------------------------------------------------------------------
    | Currency Resolution Settings
    |--------------------------------------------------------------------------
    */

    'resolution' => [

        'allow_manual_selection' => true,

        'use_business_country' => true,

        'use_ip_geolocation' => false,

        'use_browser_locale' => true,

        'fallback_currency' => 'GBP',

    ],

    /*
    |--------------------------------------------------------------------------
    | Exchange Rate Settings
    |--------------------------------------------------------------------------
    */

    'exchange_rates' => [

        'enabled' => false,

        'provider' => env(
            'IVISION_EXCHANGE_RATE_PROVIDER',
            'manual'
        ),

        'cache_minutes' => 60,

        'maximum_age_hours' => 24,

    ],

    /*
    |--------------------------------------------------------------------------
    | Regional Pricing Settings
    |--------------------------------------------------------------------------
    */

    'pricing' => [

        'allow_regional_overrides' => true,

        'allow_automatic_conversion' => false,

        'quote_expiry_minutes' => 30,

        'preserve_existing_agreements' => true,

    ],

    /*
    |--------------------------------------------------------------------------
    | Payment Currency Availability
    |--------------------------------------------------------------------------
    |
    | Enable additional payment currencies only after
    | verifying the payment provider and financial services.
    |
    */

    'payment_currencies' => [
        'GBP',
    ],

];