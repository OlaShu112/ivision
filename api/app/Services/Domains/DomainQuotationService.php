<?php

namespace App\Services\Domains;

use App\Models\DomainExtension;
use App\Models\DomainPrice;
use App\Services\Finance\CommercePricingService;
use DomainException;

class DomainQuotationService
{
    public function __construct(
        private DomainAvailabilityService $availability,
        private DomainPromotionEligibilityService $promotions,
        private CommercePricingService $pricing
    ) {
    }

    public function quote(
        string $domain,
        int $years = 1,
        ?string $code = null,
        string $billingCountry = 'GB',
        string $buyerType = 'individual'
    ): array {
        if (
            config('domains.enabled') !== true ||
            config('domains.search_enabled') !== true
        ) {
            throw new DomainException(
                'Domain quotations are currently unavailable.'
            );
        }

        $domain = strtolower(
            rtrim(trim($domain), '.')
        );

        if (
            strlen($domain) > 253 ||
            !preg_match(
                '/^(?:[a-z0-9](?:[a-z0-9-]{0,61}[a-z0-9])?\.)+[a-z]{2,63}$/D',
                $domain
            )
        ) {
            throw new DomainException(
                'Invalid domain name.'
            );
        }

        $extension = DomainExtension::query()
            ->where('is_active', true)
            ->where('registration_enabled', true)
            ->get()
            ->sortByDesc(
                fn ($item) => strlen($item->extension)
            )
            ->first(
                fn ($item) => str_ends_with(
                    $domain,
                    '.' . $item->extension
                )
            );

        if (!$extension) {
            throw new DomainException(
                'This domain extension is unavailable.'
            );
        }

        $label = substr(
            $domain,
            0,
            -strlen('.' . $extension->extension)
        );

        if (str_contains($label, '.')) {
            throw new DomainException(
                'Subdomain registration is not supported.'
            );
        }

        if (
            !$extension->minimum_years ||
            !$extension->maximum_years ||
            $years < $extension->minimum_years ||
            $years > $extension->maximum_years
        ) {
            throw new DomainException(
                'Unsupported registration period.'
            );
        }

        $price = $this->activePrice(
            $extension->id,
            'register',
            $years
        );

        $renewal = $this->activePrice(
            $extension->id,
            'renew',
            1
        );

        $cost = $price->cost_currency === 'GBP'
            ? $price->registrar_cost_minor
            : $price->converted_cost_minor;

        if (
            $cost === null ||
            !$price->cost_verified_at ||
            $price->cost_verified_at->lt(now()->subHours(24))
        ) {
            throw new DomainException(
                'Current registrar pricing requires verification.'
            );
        }

        if (
            $price->cost_currency !== 'GBP' &&
            (
                !$price->exchange_rate_verified_at ||
                $price->exchange_rate_verified_at->lt(
                    now()->subHours(24)
                )
            )
        ) {
            throw new DomainException(
                'Currency conversion requires verification.'
            );
        }

        $promotion = $this->promotions->resolve(
            $price,
            $code
        );

        $discount = $promotion['discount_minor'] ?? 0;

        $financial = $this->pricing->approvedQuote(
            'domain_registration',
            $billingCountry,
            $buyerType,
            $price->retail_price_minor,
            1,
            $discount,
            $cost
        );

        $result = $this->availability->check(
            [$domain],
            'production'
        );

        if (($result['environment'] ?? null) !== 'production') {
            throw new DomainException(
                'Production registrar verification is required.'
            );
        }

        $record = collect($result['results'] ?? [])
            ->firstWhere('domain', $domain);

        if (
            !$record ||
            ($record['availability_verified'] ?? false) !== true ||
            ($record['available'] ?? false) !== true ||
            ($record['is_premium'] ?? null) !== false
        ) {
            throw new DomainException(
                'This domain is unavailable or requires specialist pricing.'
            );
        }

        $checkedAt = now();

        $expiresAt = $checkedAt->copy()->addMinutes(10);

        foreach ([
            $price->ends_at,
            $renewal->ends_at,
            $price->cost_verified_at->copy()->addHours(24),
            $price->cost_currency !== 'GBP'
                ? $price->exchange_rate_verified_at->copy()->addHours(24)
                : null,
            isset($promotion['ends_at'])
                ? \Illuminate\Support\Carbon::parse($promotion['ends_at'])
                : null,
        ] as $deadline) {
            if ($deadline && $deadline->lt($expiresAt)) {
                $expiresAt = $deadline->copy();
            }
        }

        if ($expiresAt->lte($checkedAt)) {
            throw new DomainException(
                'The domain quotation has expired.'
            );
        }

        return [
            'domain' => $domain,
            'domain_extension_id' => $extension->id,
            'domain_price_id' => $price->id,
            'registration_years' => $years,
            'environment' => 'production',
            'currency' => 'GBP',

            'registration_price_minor' =>
                $price->retail_price_minor,

            'renewal_price_minor' =>
                $renewal->retail_price_minor,

            'discount_minor' => $discount,
            'promotion' => $promotion,

            'tax' => $financial['tax'],

            'total_minor' =>
                $financial['tax']['total_minor'],

            'availability_checked_at' =>
                $checkedAt->toIso8601String(),

            'quote_expires_at' =>
                $expiresAt->toIso8601String(),

            'payment_enabled' => false,
        ];
    }

    private function activePrice(
        int $extensionId,
        string $operation,
        int $years
    ): DomainPrice {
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

        if ($prices->count() !== 1) {
            throw new DomainException(
                'Verified registration or renewal pricing is unavailable.'
            );
        }

        return $prices->first();
    }
}
