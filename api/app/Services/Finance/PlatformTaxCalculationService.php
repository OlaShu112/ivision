<?php

namespace App\Services\Finance;

use App\Models\PlatformTaxRate;
use InvalidArgumentException;

class PlatformTaxCalculationService
{
    public function calculate(
        int $unitPriceMinor,
        int $quantity,
        int $discountMinor,
        int $rateBasisPoints,
        bool $inclusive
    ): array {
        if (
            $unitPriceMinor < 0 ||
            $unitPriceMinor > 100000000 ||
            $quantity < 1 ||
            $quantity > 1000 ||
            $discountMinor < 0 ||
            $rateBasisPoints < 0 ||
            $rateBasisPoints > 10000
        ) {
            throw new InvalidArgumentException(
                'Invalid tax calculation parameters.'
            );
        }

        $originalSubtotal =
            $unitPriceMinor * $quantity;

        if ($discountMinor > $originalSubtotal) {
            throw new InvalidArgumentException(
                'Discount exceeds the purchase amount.'
            );
        }

        $discountedSubtotal =
            $originalSubtotal - $discountMinor;

        if ($inclusive) {
            $taxMinor = $this->roundDivision(
                $discountedSubtotal * $rateBasisPoints,
                10000 + $rateBasisPoints
            );

            $netMinor =
                $discountedSubtotal - $taxMinor;

            $totalMinor = $discountedSubtotal;
        } else {
            $netMinor = $discountedSubtotal;

            $taxMinor = $this->roundDivision(
                $netMinor * $rateBasisPoints,
                10000
            );

            $totalMinor = $netMinor + $taxMinor;
        }

        return [
            'unit_price_minor' => $unitPriceMinor,
            'quantity' => $quantity,
            'original_subtotal_minor' => $originalSubtotal,
            'discount_minor' => $discountMinor,
            'net_minor' => $netMinor,
            'tax_minor' => $taxMinor,
            'total_minor' => $totalMinor,
            'tax_rate_basis_points' => $rateBasisPoints,
            'tax_inclusive' => $inclusive,
        ];
    }

    public function calculateUsingRate(
        int $unitPriceMinor,
        int $quantity,
        int $discountMinor,
        PlatformTaxRate $rate
    ): array {
        $activeRate = PlatformTaxRate::query()
            ->active()
            ->findOrFail($rate->id);

        $percentage = (string) $activeRate->percentage;

        if (!preg_match(
            '/^\d{1,3}(?:\.\d{1,2})?$/',
            $percentage
        )) {
            throw new InvalidArgumentException(
                'Invalid configured tax percentage.'
            );
        }

        $parts = explode('.', $percentage, 2);

        $basisPoints =
            ((int) $parts[0] * 100)
            + (int) str_pad(
                $parts[1] ?? '',
                2,
                '0'
            );

        return [
            ...$this->calculate(
                $unitPriceMinor,
                $quantity,
                $discountMinor,
                $basisPoints,
                $activeRate->is_inclusive
            ),

            'tax_rate_id' => $activeRate->id,
            'tax_name' => $activeRate->name,
            'tax_country' => $activeRate->country,
            'calculated_at' => now()->toIso8601String(),
        ];
    }

    private function roundDivision(
        int $numerator,
        int $denominator
    ): int {
        return intdiv(
            $numerator + intdiv($denominator, 2),
            $denominator
        );
    }
}
