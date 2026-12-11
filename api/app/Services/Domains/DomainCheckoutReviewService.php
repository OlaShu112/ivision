<?php

namespace App\Services\Domains;

use App\Models\DomainCart;
use App\Models\DomainContact;
use App\Models\User;
use DomainException;

class DomainCheckoutReviewService
{
    public function __construct(
        private DomainQuotationService $quotations
    ) {
    }

    public function review(
        User $user,
        int $contactId,
        string $billingCountry,
        string $buyerType
    ): array {
        $contact = DomainContact::query()
            ->where('user_id', $user->id)
            ->findOrFail($contactId);

        $cart = DomainCart::query()
            ->where('user_id', $user->id)
            ->where('environment', 'production')
            ->where('status', 'open')
            ->first();

        if (!$cart) {
            throw new DomainException(
                'Your domain basket is empty.'
            );
        }

        if (
            !$cart->expires_at ||
            $cart->expires_at->lte(now())
        ) {
            throw new DomainException(
                'Your basket has expired. Refresh your quotations.'
            );
        }

        $items = $cart->items()
            ->orderBy('id')
            ->get();

        if ($items->isEmpty() || $items->count() > 10) {
            throw new DomainException(
                'Your basket does not contain a valid number of domains.'
            );
        }

        $records = [];
        $subtotal = 0;
        $discount = 0;
        $net = 0;
        $tax = 0;
        $total = 0;
        $changed = false;

        foreach ($items as $item) {
            $quote = $this->quotations->quote(
                $item->domain_name,
                $item->registration_years,
                $item->promotion_code,
                $billingCountry,
                $buyerType
            );

            $financial = $quote['tax'];

            $priceChanged =
                $item->total_minor !== $quote['total_minor']
                || $item->quoted_price_minor !==
                    $quote['registration_price_minor']
                || $item->renewal_price_minor !==
                    $quote['renewal_price_minor']
                || $item->discount_minor !==
                    $quote['discount_minor']
                || $item->tax_minor !==
                    $financial['tax_minor'];

            $changed = $changed || $priceChanged;

            $subtotal += $quote['registration_price_minor'];
            $discount += $quote['discount_minor'];
            $net += $financial['net_minor'];
            $tax += $financial['tax_minor'];
            $total += $financial['total_minor'];

            $records[] = [
                'basket_item_id' => $item->id,
                'domain' => $quote['domain'],
                'registration_years' =>
                    $quote['registration_years'],
                'registration_price_minor' =>
                    $quote['registration_price_minor'],
                'renewal_price_minor' =>
                    $quote['renewal_price_minor'],
                'discount_minor' =>
                    $quote['discount_minor'],
                'net_minor' => $financial['net_minor'],
                'tax_minor' => $financial['tax_minor'],
                'total_minor' => $financial['total_minor'],
                'tax_treatment' => $financial['tax_treatment'],
                'price_changed' => $priceChanged,
                'quote_expires_at' =>
                    $quote['quote_expires_at'],
            ];
        }

        if ($total !== $net + $tax) {
            throw new DomainException(
                'Checkout totals could not be reconciled.'
            );
        }

        foreach ($records as $record) {
            if (
                \Illuminate\Support\Carbon::parse(
                    $record['quote_expires_at']
                )->lte(now())
            ) {
                throw new DomainException(
                    'A quotation expired during review. Please try again.'
                );
            }
        }

        return [
            'basket_reference' => $cart->reference,
            'currency' => 'GBP',
            'registrant' => [
                'id' => $contact->id,
                'first_name' => $contact->first_name,
                'last_name' => $contact->last_name,
                'organisation' => $contact->organisation,
                'country_code' => $contact->country_code,
            ],
            'billing_country' => $billingCountry,
            'buyer_type' => $buyerType,
            'items' => $records,
            'subtotal_minor' => $subtotal,
            'discount_minor' => $discount,
            'net_minor' => $net,
            'tax_minor' => $tax,
            'total_minor' => $total,
            'prices_changed' => $changed,
            'reviewed_at' => now()->toIso8601String(),
            'payment_enabled' => false,
            'registration_enabled' => false,
        ];
    }
}
