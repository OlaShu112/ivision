<?php

namespace App\Services\Domains;

use App\Models\DomainPrice;
use App\Models\DomainPromotion;
use InvalidArgumentException;

class DomainPromotionEligibilityService
{
    public function __construct(
        private DomainDiscountCalculationService $discounts
    ) {
    }

    public function resolve(
        DomainPrice $price,
        ?string $code = null
    ): ?array {
        if (
            !$price->is_active ||
            $price->operation !== 'register' ||
            $price->currency !== 'GBP' ||
            !$price->starts_at ||
            $price->starts_at->isFuture() ||
            ($price->ends_at && $price->ends_at->lte(now()))
        ) {
            return null;
        }

        $code = $code === null
            ? null
            : strtoupper(trim($code));

        $promotions = DomainPromotion::query()
            ->where(
                'domain_extension_id',
                $price->domain_extension_id
            )
            ->where('environment', $price->environment)
            ->where('currency', $price->currency)
            ->where('is_active', true)
            ->where('starts_at', '<=', now())
            ->where('ends_at', '>', now())
            ->where(function ($query) use ($code) {
                $query->whereNull('code')
                    ->orWhere('code', '');

                if ($code !== null && $code !== '') {
                    $query->orWhereRaw(
                        'UPPER(code) = ?',
                        [$code]
                    );
                }
            })
            ->limit(2)
            ->get();

        if ($promotions->count() !== 1) {
            return null;
        }

        $promotion = $promotions->first();

        try {
            $result = $this->discounts->calculate(
                $price->retail_price_minor,
                $promotion->discount_type,
                $promotion->discount_value
            );
        } catch (InvalidArgumentException) {
            return null;
        }

        $costMinor = $price->cost_currency === 'GBP'
            ? $price->registrar_cost_minor
            : $price->converted_cost_minor;

        if (
            $costMinor === null ||
            $result['discounted_price_minor'] <= $costMinor
        ) {
            return null;
        }

        try {
            app(
                \App\Services\Finance\CommercePricingService::class
            )->approvedQuote(
                'domain_registration',
                'GB',
                'individual',
                $price->retail_price_minor,
                1,
                $result['discount_minor'],
                $costMinor
            );
        } catch (\DomainException $exception) {
            return null;
        }

        return array_merge($result, [
            'promotion_id' => $promotion->id,
            'promotion_name' => $promotion->name,
            'starts_at' => $promotion->starts_at->toIso8601String(),
            'ends_at' => $promotion->ends_at->toIso8601String(),
        ]);
    }
}
