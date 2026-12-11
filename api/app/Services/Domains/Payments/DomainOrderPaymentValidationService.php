<?php

namespace App\Services\Domains\Payments;

use App\Models\DomainOrder;
use App\Services\Domains\DomainQuotationService;
use DomainException;

class DomainOrderPaymentValidationService
{
    public function __construct(
        private DomainQuotationService $quotations
    ) {
    }

    public function validate(DomainOrder $order): void
    {
        if (
            $order->status !== 'pending_payment' ||
            $order->environment !== 'production' ||
            $order->currency !== 'GBP' ||
            $order->paid_at ||
            !$order->confirmed_at ||
            !$order->quote_expires_at ||
            $order->quote_expires_at->lte(now())
        ) {
            throw new DomainException(
                'This order is no longer available for payment.'
            );
        }

        $items = $order->items()->get();

        if ($items->isEmpty() || $items->count() > 10) {
            throw new DomainException(
                'Invalid domain order contents.'
            );
        }

        $total = 0;

        foreach ($items as $item) {
            $original = $item->pricing_snapshot['quote'] ?? null;

            if (!$original) {
                throw new DomainException(
                    'The original quotation is unavailable.'
                );
            }

            $cartItem = $order->cart->items()
                ->where('domain_name', $item->domain_name)
                ->firstOrFail();

            $current = $this->quotations->quote(
                $item->domain_name,
                $item->registration_years,
                $cartItem->promotion_code,
                $order->billing_country,
                $order->buyer_type
            );

            foreach ([
                'domain_price_id',
                'registration_price_minor',
                'renewal_price_minor',
                'discount_minor',
                'total_minor',
            ] as $field) {
                if (
                    ($current[$field] ?? null) !==
                    ($original[$field] ?? null)
                ) {
                    throw new DomainException(
                        'Domain pricing has changed. A new order is required.'
                    );
                }
            }

            foreach ([
                'tax_rate_id',
                'tax_rate_basis_points',
                'tax_inclusive',
                'tax_treatment',
                'net_minor',
                'tax_minor',
                'total_minor',
            ] as $field) {
                if (
                    ($current['tax'][$field] ?? null) !==
                    ($original['tax'][$field] ?? null)
                ) {
                    throw new DomainException(
                        'Tax treatment has changed. A new order is required.'
                    );
                }
            }

            if (
                ($current['promotion']['promotion_id'] ?? null) !==
                ($original['promotion']['promotion_id'] ?? null)
            ) {
                throw new DomainException(
                    'The original promotion is no longer applicable.'
                );
            }

            if (
                $item->total_minor !== $current['total_minor'] ||
                $item->tax_minor !== $current['tax']['tax_minor']
            ) {
                throw new DomainException(
                    'Order item totals could not be reconciled.'
                );
            }

            $total += $item->total_minor;
        }

        if (
            $total !== $order->total_minor ||
            $total <= 0
        ) {
            throw new DomainException(
                'The order payment total is invalid.'
            );
        }

        if ($order->quote_expires_at->lte(now())) {
            throw new DomainException(
                'The order expired during payment verification.'
            );
        }
    }
}
