<?php

namespace App\Services\Finance;

use DomainException;

class CommercePricingService
{
    public function __construct(
        private CommerceTaxPolicyService $tax,
        private CommerceProfitabilityService $profitability
    ) {
    }

    public function quote(
        string $product,
        string $billingCountry,
        string $buyerType,
        int $unitPriceMinor,
        int $quantity,
        int $discountMinor,
        int $directCostMinor
    ): array {
        $tax = $this->tax->calculate(
            $product,
            $billingCountry,
            $buyerType,
            $unitPriceMinor,
            $quantity,
            $discountMinor
        );

        $profitability = $this->profitability->evaluate(
            $tax,
            $directCostMinor
        );

        return [
            'product' => $product,
            'currency' => 'GBP',
            'tax' => $tax,
            'profitability' => $profitability,
            'approved' => $profitability['approved'],
            'calculated_at' => now()->toIso8601String(),
        ];
    }

    public function approvedQuote(
        string $product,
        string $billingCountry,
        string $buyerType,
        int $unitPriceMinor,
        int $quantity,
        int $discountMinor,
        int $directCostMinor
    ): array {
        $quote = $this->quote(
            $product,
            $billingCountry,
            $buyerType,
            $unitPriceMinor,
            $quantity,
            $discountMinor,
            $directCostMinor
        );

        if (!$quote['approved']) {
            throw new DomainException(
                'The price does not satisfy the configured profitability policy.'
            );
        }

        return $quote;
    }
}
