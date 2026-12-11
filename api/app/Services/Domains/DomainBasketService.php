<?php

namespace App\Services\Domains;

use App\Models\DomainCart;
use App\Models\DomainCartItem;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use DomainException;

class DomainBasketService
{
    public function __construct(
        private DomainQuotationService $quotations
    ) {
    }

    private function current(User $user): DomainCart
    {
        $cart = DomainCart::query()
            ->where('user_id', $user->id)
            ->where('environment', 'production')
            ->where('status', 'open')
            ->first();

        if ($cart) {
            return $cart;
        }

        $cart = new DomainCart();

        $cart->forceFill([
            'reference' => (string) Str::uuid(),
            'user_id' => $user->id,
            'environment' => 'production',
            'currency' => 'GBP',
            'status' => 'open',
            'expires_at' => now()->addDays(7),
        ])->save();

        return $cart;
    }

    public function show(User $user): array
    {
        return DB::transaction(function () use ($user) {
            User::query()
                ->lockForUpdate()
                ->findOrFail($user->id);

            return $this->summary(
                $this->current($user)
            );
        }, 3);
    }

    public function add(
        User $user,
        string $domain,
        int $years,
        ?string $code,
        string $country,
        string $buyerType
    ): array {
        // Perform external registrar checks outside the transaction.
        $quote = $this->quotations->quote(
            $domain,
            $years,
            $code,
            $country,
            $buyerType
        );

        return DB::transaction(function () use (
            $user,
            $quote,
            $code,
            $country,
            $buyerType
        ) {
            User::query()
                ->lockForUpdate()
                ->findOrFail($user->id);

            $cart = $this->current($user);

            $cart = DomainCart::query()
                ->lockForUpdate()
                ->findOrFail($cart->id);

            $existing = $cart->items()
                ->where('domain_name', $quote['domain'])
                ->first();

            if (
                !$existing &&
                $cart->items()->count() >= 10
            ) {
                throw new DomainException(
                    'A basket can contain a maximum of 10 domains.'
                );
            }

            $item = $existing ?? new DomainCartItem();

            $item->forceFill([
                'domain_cart_id' => $cart->id,
                'domain_extension_id' =>
                    $quote['domain_extension_id'],

                'domain_price_id' =>
                    $quote['domain_price_id'],

                'domain_name' => $quote['domain'],

                'registration_years' =>
                    $quote['registration_years'],

                'quoted_price_minor' =>
                    $quote['registration_price_minor'],

                'renewal_price_minor' =>
                    $quote['renewal_price_minor'],

                'promotion_code' => $code,

                'domain_promotion_id' =>
                    $quote['promotion']['promotion_id'] ?? null,

                'billing_country' => strtoupper($country),
                'buyer_type' => $buyerType,

                'discount_minor' =>
                    $quote['discount_minor'],

                'tax_minor' =>
                    $quote['tax']['tax_minor'],

                'total_minor' =>
                    $quote['total_minor'],

                'quote_snapshot' => $quote,

                'availability_checked_at' =>
                    $quote['availability_checked_at'],

                'quote_expires_at' =>
                    $quote['quote_expires_at'],
            ])->save();

            $cart->forceFill([
                'expires_at' => now()->addDays(7),
            ])->save();

            return $this->summary($cart);
        }, 3);
    }

    public function remove(
        User $user,
        int $itemId
    ): array {
        return DB::transaction(function () use (
            $user,
            $itemId
        ) {
            User::query()
                ->lockForUpdate()
                ->findOrFail($user->id);

            $cart = $this->current($user);

            $item = $cart->items()
                ->whereKey($itemId)
                ->firstOrFail();

            $item->delete();

            return $this->summary($cart);
        }, 3);
    }

    private function summary(DomainCart $cart): array
    {
        $items = $cart->items()
            ->orderBy('id')
            ->get();

        $records = $items->map(function ($item) use ($cart) {
            $expired =
                ($cart->expires_at && $cart->expires_at->lte(now())) ||
                !$item->quote_expires_at ||
                $item->quote_expires_at->lte(now()) ||
                !$item->quote_snapshot ||
                $item->total_minor === null;

            return [
                'id' => $item->id,
                'domain' => $item->domain_name,
                'registration_years' => $item->registration_years,
                'registration_price_minor' => $item->quoted_price_minor,
                'renewal_price_minor' => $item->renewal_price_minor,
                'discount_minor' => $item->discount_minor,
                'tax_minor' => $item->tax_minor,
                'total_minor' => $item->total_minor,
                'quote_expires_at' => $item->quote_expires_at,
                'quote_expired' => $expired,
                'promotion_code' => $item->promotion_code,
                'billing_country' => $item->billing_country,
                'buyer_type' => $item->buyer_type,
            ];
        });

        return [
            'reference' => $cart->reference,
            'currency' => 'GBP',
            'items' => $records->values(),
            'item_count' => $records->count(),

            'subtotal_minor' =>
                $records->sum('registration_price_minor'),

            'discount_minor' =>
                $records->sum('discount_minor'),

            'tax_minor' =>
                $records->sum('tax_minor'),

            'total_minor' =>
                $records->sum('total_minor'),

            'requires_refresh' =>
                $records->contains('quote_expired', true),

            'checkout_enabled' => false,
        ];
    }
}
