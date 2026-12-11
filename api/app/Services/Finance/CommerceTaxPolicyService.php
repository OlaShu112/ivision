<?php

namespace App\Services\Finance;

use App\Models\PlatformTaxRate;
use DomainException;

class CommerceTaxPolicyService
{
    public function __construct(
        private PlatformTaxCalculationService $calculator
    ) {
    }

    public function calculate(
        string $product,
        string $billingCountry,
        string $buyerType,
        int $unitPriceMinor,
        int $quantity = 1,
        int $discountMinor = 0
    ): array {
        $billingCountry = strtoupper(trim($billingCountry));

        if (config('commerce-tax.configured') !== true) {
            throw new DomainException(
                'Commerce tax configuration is incomplete.'
            );
        }

        $products = config('commerce-tax.products', []);

        if (!array_key_exists($product, $products)) {
            throw new DomainException(
                'Unsupported commerce product.'
            );
        }

        if (!in_array(
            $buyerType,
            ['individual', 'business'],
            true
        )) {
            throw new DomainException(
                'Invalid buyer classification.'
            );
        }

        if (!in_array(
            $billingCountry,
            config(
                'commerce-tax.supported_billing_countries',
                []
            ),
            true
        )) {
            throw new DomainException(
                'Tax treatment for this billing country is not configured.'
            );
        }

        if (
            $billingCountry !== 'GB' ||
            config('commerce-tax.registration_country') !== 'GB'
        ) {
            throw new DomainException(
                'International tax treatment requires further configuration.'
            );
        }

        $registered = config(
            'commerce-tax.vat_registered'
        );

        if (!is_bool($registered)) {
            throw new DomainException(
                'VAT registration status is invalid.'
            );
        }

        if (!$registered) {
            $calculation = $this->calculator->calculate(
                $unitPriceMinor,
                $quantity,
                $discountMinor,
                0,
                false
            );

            return array_merge($calculation, [
                'product' => $product,
                'billing_country' => $billingCountry,
                'buyer_type' => $buyerType,
                'tax_treatment' => 'not_vat_registered',
                'tax_rate_id' => null,
                'vat_registered' => false,
                'calculated_at' => now()->toIso8601String(),
            ]);
        }

        $vatNumber = config('commerce-tax.vat_number');

        if (!is_string($vatNumber) || trim($vatNumber) === '') {
            throw new DomainException(
                'VAT registration details are incomplete.'
            );
        }

        $rateId = $products[$product]['tax_rate_id'] ?? null;

        if (!$rateId) {
            throw new DomainException(
                'No tax rate is configured for this product.'
            );
        }

        $rate = PlatformTaxRate::query()
            ->active()
            ->forCountry($billingCountry)
            ->find($rateId);

        if (!$rate) {
            throw new DomainException(
                'The configured tax rate is unavailable.'
            );
        }

        // Consumer-facing prices must include applicable VAT.
        if (!$rate->is_inclusive) {
            throw new DomainException(
                'Commerce requires a VAT-inclusive retail tax rate.'
            );
        }

        $calculation = $this->calculator->calculateUsingRate(
            $unitPriceMinor,
            $quantity,
            $discountMinor,
            $rate
        );

        return array_merge($calculation, [
            'product' => $product,
            'billing_country' => $billingCountry,
            'buyer_type' => $buyerType,
            'tax_treatment' => 'domestic_vat',
            'tax_rate_id' => $rate->id,
            'vat_registered' => true,
            'vat_number' => $vatNumber,
            'calculated_at' => now()->toIso8601String(),
        ]);
    }
}
