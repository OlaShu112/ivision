<?php

namespace Database\Seeders;

use App\Models\Currency;
use App\Services\Currency\GlobalCurrencyDataService;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use RuntimeException;

class CurrencySeeder extends Seeder
{
    public function run(): void
    {
        $service = app(
            GlobalCurrencyDataService::class
        );

        $definitions = $service->getCurrencies();

        $defaultCurrency = strtoupper(
            config('currencies.default', 'GBP')
        );

        if (!isset($definitions[$defaultCurrency])) {
            throw new RuntimeException(
                'The default platform currency is invalid.'
            );
        }

        $existingDefinitions = config(
            'currencies.supported',
            []
        );

        DB::transaction(function () use (
            $definitions,
            $defaultCurrency,
            $existingDefinitions
        ) {
            $sortOrder = 0;

            foreach ($definitions as $code => $definition) {
                $sortOrder++;

                $existing = $existingDefinitions[$code] ?? [];

                Currency::firstOrCreate(
                    [
                        'code' => $code,
                    ],
                    [
                        'name' => $definition['name'],

                        'symbol' =>
                            $existing['symbol']
                            ?? $definition['symbol'],

                        'decimal_places' =>
                            $definition['decimals'],

                        'locale' =>
                            $existing['locale'] ?? null,

                        'is_active' => true,

                        'payments_enabled' => false,

                        'automatic_conversion_enabled' =>
                            false,

                        'sort_order' => $sortOrder,
                    ]
                );
            }
        });

        $this->command?->info(
            'Global currency definitions registered successfully.'
        );

        $this->command?->info(
            'Total currencies: ' . Currency::count()
        );
    }
}