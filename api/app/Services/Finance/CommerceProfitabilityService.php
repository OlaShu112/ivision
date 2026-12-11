<?php

namespace App\Services\Finance;

use InvalidArgumentException;
use DomainException;

class CommerceProfitabilityService
{
    public function calculate(
        int $totalMinor,
        int $taxMinor,
        int $costMinor,
        int $paymentFeeBasisPoints,
        int $paymentFixedFeeMinor,
        int $minimumMarginBasisPoints,
        int $costBufferBasisPoints = 0
    ): array {
        foreach ([
            $totalMinor,
            $taxMinor,
            $costMinor,
            $paymentFixedFeeMinor,
        ] as $amount) {
            if ($amount < 0 || $amount > 100000000000) {
                throw new InvalidArgumentException(
                    'Invalid financial amount.'
                );
            }
        }

        foreach ([
            $paymentFeeBasisPoints,
            $minimumMarginBasisPoints,
            $costBufferBasisPoints,
        ] as $rate) {
            if ($rate < 0 || $rate > 10000) {
                throw new InvalidArgumentException(
                    'Invalid financial rate.'
                );
            }
        }

        if ($totalMinor <= 0 || $taxMinor > $totalMinor) {
            throw new InvalidArgumentException(
                'Invalid tax or payment total.'
            );
        }

        $netRevenue = $totalMinor - $taxMinor;

        $percentageFee = intdiv(
            ($totalMinor * $paymentFeeBasisPoints) + 9999,
            10000
        );

        $paymentFee =
            $percentageFee + $paymentFixedFeeMinor;

        $costBuffer = intdiv(
            ($costMinor * $costBufferBasisPoints) + 9999,
            10000
        );

        $totalCost =
            $costMinor + $paymentFee + $costBuffer;

        $contribution =
            $netRevenue - $totalCost;

        $minimumContribution = intdiv(
            ($netRevenue * $minimumMarginBasisPoints) + 9999,
            10000
        );

        $margin = $netRevenue > 0
            ? intdiv(
                $contribution * 10000,
                $netRevenue
            )
            : 0;

        return [
            'currency' => 'GBP',
            'customer_payment_minor' => $totalMinor,
            'tax_minor' => $taxMinor,
            'net_revenue_minor' => $netRevenue,
            'direct_cost_minor' => $costMinor,
            'estimated_payment_fee_minor' => $paymentFee,
            'cost_buffer_minor' => $costBuffer,
            'total_estimated_cost_minor' => $totalCost,
            'contribution_minor' => $contribution,
            'contribution_margin_basis_points' => $margin,
            'minimum_margin_basis_points' =>
                $minimumMarginBasisPoints,
            'minimum_contribution_minor' =>
                $minimumContribution,
            'approved' =>
                $netRevenue > 0 &&
                $contribution >= $minimumContribution,
        ];
    }

    public function evaluate(
        array $tax,
        int $costMinor
    ): array {
        if (
            config('commerce-tax.profitability.configured')
            !== true
        ) {
            throw new DomainException(
                'Commerce profitability policy is incomplete.'
            );
        }

        return $this->calculate(
            $tax['total_minor'],
            $tax['tax_minor'],
            $costMinor,
            config(
                'commerce-tax.profitability.payment_fee_basis_points'
            ),
            config(
                'commerce-tax.profitability.payment_fixed_fee_minor'
            ),
            config(
                'commerce-tax.profitability.minimum_margin_basis_points'
            ),
            config(
                'commerce-tax.profitability.cost_buffer_basis_points'
            )
        );
    }
}
