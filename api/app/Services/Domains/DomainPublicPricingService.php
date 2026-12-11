<?php

namespace App\Services\Domains;

use App\Models\DomainPrice;
use App\Services\Finance\CommercePricingService;
use DomainException;

class DomainPublicPricingService
{
    public function __construct(
        private DomainPromotionEligibilityService $promotions,
        private CommercePricingService $pricing
    ) {
    }

    public function forExtension(
        int $extensionId,
        int $years = 1
    ): ?array {
        $price = $this->activePrice(
            $extensionId,
            'register',
            $years
        );

        $renewal = $this->activePrice(
            $extensionId,
            'renew',
            1
        );

        if (!$price || !$renewal) {
            return null;
        }

        if (
            !$price->cost_verified_at ||
            $price->cost_verified_at->isFuture() ||
            $price->cost_verified_at->lt(now()->subHours(24))
        ) {
            return null;
        }

        $cost = $price->cost_currency === 'GBP'
            ? $price->registrar_cost_minor
            : $price->converted_cost_minor;

        if ($cost === null) {
            return null;
        }

        if (
            $price->cost_currency !== 'GBP' &&
            (
                !$price->exchange_rate_verified_at ||
                $price->exchange_rate_verified_at->isFuture() ||
                $price->exchange_rate_verified_at->lt(
                    now()->subHours(24)
                )
            )
        ) {
            return null;
        }

        $promotion = $this->promotions->resolve($price);

        $discount = $promotion['discount_minor'] ?? 0;

        try {
            $quote = $this->pricing->approvedQuote(
                'domain_registration',
                'GB',
                'individual',
                $price->retail_price_minor,
                1,
                $discount,
                $cost
            );
        } catch (DomainException) {
            return null;
        }

        return [
            'currency' => 'GBP',

            'registration_years' => $years,

            'registration_price_minor' =>
                $price->retail_price_minor,

            'renewal_price_minor' =>
                $renewal->retail_price_minor,

            'discount_minor' => $discount,

            'promotional_price_minor' =>
                $discount > 0
                    ? $quote['tax']['total_minor']
                    : null,

            'total_minor' =>
                $quote['tax']['total_minor'],

            'tax_minor' =>
                $quote['tax']['tax_minor'],

            'tax_treatment' =>
                $quote['tax']['tax_treatment'],

            'promotion_name' =>
                $promotion['promotion_name'] ?? null,

            'promotion_ends_at' =>
                $promotion['ends_at'] ?? null,

            'quotation_available' => true,
            'payment_enabled' => false,
        ];
    }

    private function activePrice(
        int $extensionId,
        string $operation,
        int $years
    ): ?DomainPrice {
        $prices = DomainPrice::query()
            ->where('domain_extension_id', $extensionId)
            ->where('environment', 'production')
            ->where('operation', $operation)
            ->where('registration_years', $years)
            ->where('currency', 'GBP')
            ->where('is_active', true)
            ->where('starts_at', '<=', now())
            ->where(function ($query) {
                $query->whereNull('ends_at')
                    ->orWhere('ends_at', '>', now());
            })
            ->limit(2)
            ->get();

        return $prices->count() === 1
            ? $prices->first()
            : null;
    }
}
