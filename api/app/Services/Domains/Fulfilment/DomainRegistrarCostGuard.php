<?php

namespace App\Services\Domains\Fulfilment;

use App\Models\DomainExtension;
use App\Models\DomainOrderItem;
use App\Models\DomainRegistrarCredential;
use App\Services\Domains\Registrars\NamecheapApiService;
use DomainException;

class DomainRegistrarCostGuard
{
    public function __construct(
        private readonly NamecheapApiService $api
    ) {}

    /*
    |--------------------------------------------------------------------------
    | Verify registrar cost and available funds
    |--------------------------------------------------------------------------
    */

    public function assertAffordable(
        DomainRegistrarCredential $credential,
        DomainOrderItem $item
    ): array {

        if (
            $credential->environment !== 'production' ||
            !$credential->is_active ||
            $credential->status !== 'verified' ||
            !$credential->verified_at
        ) {
            throw new DomainException(
                'An active verified production registrar is required.'
            );
        }

        $extension = DomainExtension::query()
            ->findOrFail($item->domain_extension_id);

        if (
            !$extension->is_active ||
            !$extension->registration_enabled ||
            (int) $extension->domain_registrar_id !==
                (int) $credential->domain_registrar_id
        ) {
            throw new DomainException(
                'Domain extension is not authorised for registration.'
            );
        }

        $years = (int) $item->registration_years;

        if (
            $years < $extension->minimum_years ||
            $years > $extension->maximum_years ||
            $years < 1 ||
            $years > 10
        ) {
            throw new DomainException(
                'Invalid domain registration period.'
            );
        }

        $extensionName = strtolower(
            ltrim($extension->extension, '.')
        );

        $domainName = strtolower($item->domain_name);

        if (
            $extensionName === '' ||
            !str_ends_with(
                $domainName,
                '.' . $extensionName
            )
        ) {
            throw new DomainException(
                'Domain extension does not match the order.'
            );
        }

        $expectedCurrency = strtoupper(
            (string) $item->cost_currency
        );

        $expectedCost = (int) $item->registrar_cost_minor;

        if (
            !in_array($expectedCurrency, [
                'GBP',
                'USD',
                'EUR',
            ], true) ||
            $expectedCost <= 0
        ) {
            throw new DomainException(
                'Original registrar cost is unavailable.'
            );
        }

        /*
        |--------------------------------------------------------------------------
        | Retrieve current registrar pricing
        |--------------------------------------------------------------------------
        */

        $xml = $this->api->request(
            $credential,
            'namecheap.users.getPricing',
            [
                'ProductType' => 'DOMAIN',
                'ProductCategory' => 'DOMAINS',
                'ActionName' => 'REGISTER',
                'ProductName' => $extensionName,
            ]
        );

        $products = $xml->xpath(
            '//*[local-name()="Product"]'
        ) ?: [];

        $matches = [];

        foreach ($products as $product) {

            if (
                strtolower(
                    ltrim((string) $product['Name'], '.')
                ) !== $extensionName
            ) {
                continue;
            }

            $prices = $product->xpath(
                './*[local-name()="Price"]'
            ) ?: [];

            foreach ($prices as $price) {

                if (
                    (string) $price['Duration'] !==
                        (string) $years ||
                    strtoupper(
                        (string) $price['DurationType']
                    ) !== 'YEAR'
                ) {
                    continue;
                }

                $matches[] = $price;
            }
        }

        if (count($matches) !== 1) {
            throw new DomainException(
                'Current registrar pricing could not be established.'
            );
        }

        $price = $matches[0];

        $currentCurrency = strtoupper(
            (string) $price['Currency']
        );

        if ($currentCurrency !== $expectedCurrency) {
            throw new DomainException(
                'Registrar pricing currency has changed.'
            );
        }

        /*
        |--------------------------------------------------------------------------
        | Calculate current registration cost
        |--------------------------------------------------------------------------
        */

        $baseCost = $this->toMinor(
            (string) $price['Price']
        );

        $additionalCost = $this->toMinor(
            (string) $price['AdditionalCost']
        );

        $currentCost = $baseCost + $additionalCost;

        if ($currentCost <= 0) {
            throw new DomainException(
                'Invalid current registrar cost.'
            );
        }

        if ($currentCost > $expectedCost) {
            throw new DomainException(
                'Registrar cost exceeds the approved order cost.'
            );
        }

        /*
        |--------------------------------------------------------------------------
        | Verify registrar account balance
        |--------------------------------------------------------------------------
        */

        $balanceXml = $this->api->request(
            $credential,
            'namecheap.users.getBalances',
            []
        );

        $balances = $balanceXml->xpath(
            '//*[local-name()="UserGetBalancesResult"]'
        ) ?: [];

        if (count($balances) !== 1) {
            throw new DomainException(
                'Registrar balance could not be verified.'
            );
        }

        $balance = $balances[0];

        $balanceCurrency = strtoupper(
            (string) $balance['Currency']
        );

        if ($balanceCurrency !== $currentCurrency) {
            throw new DomainException(
                'Registrar balance currency mismatch.'
            );
        }

        $availableBalance = $this->toMinor(
            (string) $balance['AvailableBalance']
        );

        if ($availableBalance < $currentCost) {
            throw new DomainException(
                'Insufficient registrar account balance.'
            );
        }

        /*
        |--------------------------------------------------------------------------
        | Return verified cost evidence
        |--------------------------------------------------------------------------
        */

        return [
            'domain_name' => $domainName,
            'extension' => $extensionName,
            'registration_years' => $years,
            'currency' => $currentCurrency,
            'approved_cost_minor' => $expectedCost,
            'current_base_cost_minor' => $baseCost,
            'additional_cost_minor' => $additionalCost,
            'current_cost_minor' => $currentCost,
            'available_balance_minor' => $availableBalance,
            'cost_difference_minor' =>
                $expectedCost - $currentCost,
            'credential_version' =>
                $credential->credential_version,
            'verified_at' => now()->toIso8601String(),
            'approved' => true,
        ];
    }

    /*
    |--------------------------------------------------------------------------
    | Convert monetary values without floating-point arithmetic
    |--------------------------------------------------------------------------
    */

    private function toMinor(string $amount): int
    {
        $amount = trim($amount);

        if (
            !preg_match(
                '/^([0-9]{1,10})(?:\.([0-9]{1,2}))?$/D',
                $amount,
                $matches
            )
        ) {
            throw new DomainException(
                'Invalid registrar monetary value.'
            );
        }

        $whole = (int) $matches[1];

        $fraction = (int) str_pad(
            $matches[2] ?? '',
            2,
            '0',
            STR_PAD_RIGHT
        );

        return ($whole * 100) + $fraction;
    }
}
