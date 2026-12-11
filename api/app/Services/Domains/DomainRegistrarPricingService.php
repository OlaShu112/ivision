<?php

namespace App\Services\Domains;

use App\Services\Domains\Registrars\ActiveRegistrarService;
use App\Services\Domains\Registrars\NamecheapApiService;
use RuntimeException;

class DomainRegistrarPricingService
{
    public function __construct(
        private ActiveRegistrarService $registrars,
        private NamecheapApiService $api
    ) {}

    public function retrieve(string $extension): array
    {
        $credential = $this->registrars->resolve();

        $extension = strtolower(
            ltrim(trim($extension), '.')
        );

        abort_unless(
            preg_match(
                '/^[a-z0-9]+(?:[.-][a-z0-9]+)*$/',
                $extension
            ),
            422,
            'Invalid domain extension.'
        );

        $prices = [];

        foreach ([
            'REGISTER' => 'register',
            'RENEW' => 'renew',
        ] as $action => $operation) {
            $xml = $this->api->request(
                $credential,
                'namecheap.users.getPricing',
                [
                    'ProductType' => 'DOMAIN',
                    'ProductCategory' => 'DOMAINS',
                    'ActionName' => $action,
                    'ProductName' => $extension,
                ]
            );

            $products = $xml->xpath(
                '//*[local-name()="Product"]'
            ) ?: [];

            foreach ($products as $product) {
                $productAttributes = $product->attributes();

                if (
                    strtolower(
                        (string) $productAttributes['Name']
                    ) !== $extension
                ) {
                    continue;
                }

                $nodes = $product->xpath(
                    './*[local-name()="Price"]'
                ) ?: [];

                foreach ($nodes as $node) {
                    $attributes = $node->attributes();

                    $currency = strtoupper(
                        (string) $attributes['Currency']
                    );

                    $duration = (int)
                        $attributes['Duration'];

                    $durationType = strtoupper(
                        (string) $attributes['DurationType']
                    );

                    $cost = (string) $attributes['Price'];

                    $additionalCost = (string)
                        $attributes['AdditionalCost'];

                    if (
                        !in_array(
                            $durationType,
                            ['YEAR', 'YEARS'],
                            true
                        )
                        || $duration < 1
                        || $duration > 100
                        || !in_array(
                            $currency,
                            ['USD', 'GBP', 'EUR'],
                            true
                        )
                    ) {
                        continue;
                    }

                    $costMinor = $this->minorUnits($cost);

                    $additionalMinor = $additionalCost === ''
                        ? null
                        : $this->minorUnits($additionalCost);

                    $prices[] = [
                        'extension' => $extension,
                        'operation' => $operation,
                        'registration_years' => $duration,
                        'cost_currency' => $currency,
                        'registrar_cost_minor' => $costMinor,
                        'additional_cost_minor' =>
                            $additionalMinor,
                        'retail_currency' => 'GBP',
                        'retail_price_minor' => null,
                        'is_active' => false,
                    ];
                }
            }
        }

        if (!$prices) {
            throw new RuntimeException(
                'No valid registrar prices were returned.'
            );
        }

        return [
            'environment' => $credential->environment,
            'extension' => $extension,
            'prices' => $prices,
            'retrieved_at' => now()->toIso8601String(),
        ];
    }

    private function minorUnits(string $amount): int
    {
        if (!preg_match(
            '/^\d{1,9}(?:\.\d{1,2})?$/',
            $amount
        )) {
            throw new RuntimeException(
                'Unsupported registrar price format.'
            );
        }

        $parts = explode('.', $amount, 2);

        return ((int) $parts[0] * 100)
            + (int) str_pad(
                $parts[1] ?? '',
                2,
                '0'
            );
    }
}
