<?php

namespace Database\Seeders;

use App\Models\Country;
use App\Models\Currency;
use App\Services\Currency\GlobalCurrencyDataService;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use RuntimeException;

class CountrySeeder extends Seeder
{
    public function run(): void
    {
        $service = app(
            GlobalCurrencyDataService::class
        );

        $definitions = $service->getCountries();

        $unmapped = [];

        DB::transaction(function () use (
            $definitions,
            &$unmapped
        ) {
            foreach ($definitions as $code => $definition) {
                $currencyCode = $definition['currency'];

                if ($currencyCode === null) {
                    $unmapped[] = $code;

                    continue;
                }

                $currency = Currency::query()
                    ->where('code', $currencyCode)
                    ->first();

                if (!$currency) {
                    throw new RuntimeException(
                        "Currency not registered: {$currencyCode}"
                    );
                }

                Country::firstOrCreate(
                    [
                        'code' => $code,
                    ],
                    [
                        'name' => $definition['name'],

                        'currency_id' => $currency->id,

                        'region' => null,

                        'locale' => null,

                        'is_active' => true,

                        'registration_enabled' => false,

                        'payments_enabled' => false,
                    ]
                );
            }
        });

        $this->command?->info(
            'Global country definitions registered successfully.'
        );

        $this->command?->info(
            'Total countries: ' . Country::count()
        );

        if (!empty($unmapped)) {
            $this->command?->warn(
                'Countries requiring currency mapping review: '
                . implode(', ', $unmapped)
            );
        }
    }
}