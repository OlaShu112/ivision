<?php

namespace App\Services\Domains;

use InvalidArgumentException;

class DomainDiscountCalculationService
{
    public function calculate(
        int $priceMinor,
        string $discountType,
        int $discountValue
    ): array {
        if ($priceMinor <= 0 || $priceMinor > 100000000) {
            throw new InvalidArgumentException(
                'Invalid retail price.'
            );
        }

        if ($discountValue <= 0) {
            throw new InvalidArgumentException(
                'Discount must be greater than zero.'
            );
        }

        if ($discountType === 'percentage') {
            if ($discountValue >= 10000) {
                throw new InvalidArgumentException(
                    'Percentage discount must be below 100%.'
                );
            }

            $discountMinor = intdiv(
                $priceMinor * $discountValue,
                10000
            );
        } elseif ($discountType === 'fixed') {
            $discountMinor = $discountValue;
        } else {
            throw new InvalidArgumentException(
                'Unsupported discount type.'
            );
        }

        if ($discountMinor >= $priceMinor) {
            throw new InvalidArgumentException(
                'Discount cannot eliminate the entire retail price.'
            );
        }

        return [
            'original_price_minor' => $priceMinor,
            'discount_type' => $discountType,
            'discount_value' => $discountValue,
            'discount_minor' => $discountMinor,
            'discounted_price_minor' =>
                $priceMinor - $discountMinor,
            'currency' => 'GBP',
        ];
    }
}
