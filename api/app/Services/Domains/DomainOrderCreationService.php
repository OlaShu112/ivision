<?php

namespace App\Services\Domains;

use App\Models\DomainCart;
use App\Models\DomainContact;
use App\Models\DomainOrder;
use App\Models\DomainOrderItem;
use App\Models\DomainPrice;
use App\Models\DomainExtension;
use App\Models\User;
use App\Services\Finance\CommerceTaxPolicyService;
use App\Services\Finance\CommerceAccountingService;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Support\Carbon;
use DomainException;

class DomainOrderCreationService
{
    public function __construct(
        private DomainQuotationService $quotations,
        private CommerceTaxPolicyService $tax,
        private CommerceAccountingService $accounting
    ) {
    }

    private function fingerprint($items): string
    {
        return hash('sha256', json_encode(
            $items->map(fn ($item) => [
                $item->id,
                $item->domain_name,
                $item->registration_years,
                $item->promotion_code,
                $item->domain_price_id,
                $item->quote_snapshot,
                $item->updated_at?->toIso8601String(),
            ])->values()->all(),
            JSON_THROW_ON_ERROR
        ));
    }

    private function present(DomainOrder $order): array
    {
        return [
            'reference' => $order->reference,
            'status' => $order->status,
            'currency' => $order->currency,
            'subtotal_minor' => $order->subtotal_minor,
            'discount_minor' => $order->discount_minor,
            'tax_minor' => $order->tax_minor,
            'total_minor' => $order->total_minor,
            'quote_expires_at' => $order->quote_expires_at,
            'payment_enabled' => false,
        ];
    }

    public function create(User $user, array $data): array
    {
        $requestFingerprint = hash(
            'sha256',
            json_encode($data, JSON_THROW_ON_ERROR)
        );

        $existing = DomainOrder::query()
            ->where('user_id', $user->id)
            ->where('idempotency_key', $data['idempotency_key'])
            ->first();

        if ($existing) {
            if (
                $existing->checkout_fingerprint !==
                $requestFingerprint
            ) {
                throw new DomainException(
                    'This checkout reference has already been used.'
                );
            }

            return $this->present($existing);
        }

        $contact = DomainContact::query()
            ->where('user_id', $user->id)
            ->findOrFail($data['contact_id']);

        $cart = DomainCart::query()
            ->where('user_id', $user->id)
            ->where('reference', $data['basket_reference'])
            ->where('environment', 'production')
            ->where('status', 'open')
            ->firstOrFail();

        if (!$cart->expires_at || $cart->expires_at->lte(now())) {
            throw new DomainException('Your basket has expired.');
        }

        $items = $cart->items()->orderBy('id')->get();

        if ($items->isEmpty() || $items->count() > 10) {
            throw new DomainException('Invalid basket contents.');
        }

        $basketFingerprint = $this->fingerprint($items);

        $contactFingerprint = hash(
            'sha256',
            json_encode(
                $contact->getRawOriginal(),
                JSON_THROW_ON_ERROR
            )
        );

        $records = [];

        $totals = [
            'subtotal_minor' => 0,
            'discount_minor' => 0,
            'net_minor' => 0,
            'tax_minor' => 0,
            'total_minor' => 0,
        ];

        $expiresAt = now()->addMinutes(10);

        foreach ($items as $item) {
            $quote = $this->quotations->quote(
                $item->domain_name,
                $item->registration_years,
                $item->promotion_code,
                $data['billing_country'],
                $data['buyer_type']
            );

            $originalTax = $this->tax->calculate(
                'domain_registration',
                $data['billing_country'],
                $data['buyer_type'],
                $quote['registration_price_minor'],
                1,
                0
            );

            $accounting = $this->accounting->reconcile(
                $originalTax,
                $quote['tax']
            );

            foreach ($totals as $key => $value) {
                $totals[$key] += $accounting[$key];
            }

            $deadline = Carbon::parse(
                $quote['quote_expires_at']
            );

            if ($deadline->lt($expiresAt)) {
                $expiresAt = $deadline;
            }

            $records[] = [
                'quote' => $quote,
                'accounting' => $accounting,
            ];
        }

        if (
            $totals['total_minor'] !==
            (int) $data['accepted_total_minor']
        ) {
            throw new DomainException(
                'The checkout total has changed. Review your basket again.'
            );
        }

        return DB::transaction(function () use (
            $user,
            $data,
            $cart,
            $contact,
            $records,
            $totals,
            $expiresAt,
            $basketFingerprint,
            $contactFingerprint,
            $requestFingerprint
        ) {
            User::query()
                ->lockForUpdate()
                ->findOrFail($user->id);

            $existing = DomainOrder::query()
                ->where('user_id', $user->id)
                ->where(
                    'idempotency_key',
                    $data['idempotency_key']
                )
                ->first();

            if ($existing) {
                if (
                    $existing->checkout_fingerprint !==
                    $requestFingerprint
                ) {
                    throw new DomainException(
                        'Checkout reference conflict.'
                    );
                }

                return $this->present($existing);
            }

            $lockedCart = DomainCart::query()
                ->where('user_id', $user->id)
                ->lockForUpdate()
                ->findOrFail($cart->id);

            if (
                $lockedCart->status !== 'open' ||
                !$lockedCart->expires_at ||
                $lockedCart->expires_at->lte(now()) ||
                $expiresAt->lte(now())
            ) {
                throw new DomainException(
                    'The checkout session has expired.'
                );
            }

            $currentItems = $lockedCart->items()
                ->orderBy('id')
                ->lockForUpdate()
                ->get();

            if (
                $this->fingerprint($currentItems) !==
                $basketFingerprint
            ) {
                throw new DomainException(
                    'Your basket changed during checkout.'
                );
            }

            $lockedContact = DomainContact::query()
                ->where('user_id', $user->id)
                ->lockForUpdate()
                ->findOrFail($contact->id);

            if (
                hash(
                    'sha256',
                    json_encode(
                        $lockedContact->getRawOriginal(),
                        JSON_THROW_ON_ERROR
                    )
                ) !== $contactFingerprint
            ) {
                throw new DomainException(
                    'Registrant information changed during checkout.'
                );
            }

            $registrant = [];

            foreach ([
                'first_name',
                'last_name',
                'organisation',
                'email',
                'telephone',
                'address_line_one',
                'address_line_two',
                'city',
                'region',
                'postal_code',
                'country_code',
            ] as $field) {
                $registrant[$field] = $lockedContact->{$field};
            }

            $extensionIds = collect($records)
                ->pluck('quote.domain_extension_id')
                ->unique()
                ->sort()
                ->values();

            $extensions = DomainExtension::query()
                ->whereIn('id', $extensionIds)
                ->orderBy('id')
                ->lockForUpdate()
                ->get()
                ->keyBy('id');

            $order = new DomainOrder();

            $order->forceFill([
                'reference' => (string) Str::uuid(),
                'user_id' => $user->id,
                'domain_cart_id' => $lockedCart->id,
                'domain_contact_id' => $lockedContact->id,
                'environment' => 'production',
                'currency' => 'GBP',

                'subtotal_minor' => $totals['subtotal_minor'],
                'discount_minor' => $totals['discount_minor'],
                'tax_minor' => $totals['tax_minor'],
                'total_minor' => $totals['total_minor'],

                'billing_country' => $data['billing_country'],
                'buyer_type' => $data['buyer_type'],

                'tax_treatment' =>
                    $records[0]['quote']['tax']['tax_treatment'],

                'tax_snapshot' => [
                    'totals' => $totals,
                    'items' => array_map(
                        fn ($record) => $record['quote']['tax'],
                        $records
                    ),
                ],

                'tax_calculated_at' => now(),

                'billing_snapshot' => $data['billing'],

                'registrant_snapshot' => $registrant,

                'pricing_snapshot' => [
                    'items' => $records,
                    'totals' => $totals,
                ],

                'idempotency_key' => $data['idempotency_key'],

                'checkout_fingerprint' => $requestFingerprint,

                'quote_expires_at' => $expiresAt,

                'confirmed_at' => now(),

                'status' => 'pending_payment',
            ])->save();

            foreach ($records as $record) {
                $quote = $record['quote'];
                $accounting = $record['accounting'];

                $extension = $extensions->get(
                    $quote['domain_extension_id']
                );

                if (
                    !$extension ||
                    !$extension->is_active ||
                    !$extension->registration_enabled
                ) {
                    throw new DomainException(
                        'A domain extension is no longer available.'
                    );
                }

                $price = DomainPrice::query()
                    ->lockForUpdate()
                    ->findOrFail($quote['domain_price_id']);

                if (
                    !$price->is_active ||
                    $price->environment !== 'production' ||
                    $price->operation !== 'register' ||
                    $price->currency !== 'GBP' ||
                    $price->retail_price_minor !==
                        $quote['registration_price_minor'] ||
                    !$price->starts_at ||
                    $price->starts_at->isFuture() ||
                    ($price->ends_at && $price->ends_at->lte(now()))
                ) {
                    throw new DomainException(
                        'A registration price has changed.'
                    );
                }

                $item = new DomainOrderItem();

                $item->forceFill([
                    'domain_order_id' => $order->id,

                    'domain_extension_id' =>
                        $quote['domain_extension_id'],

                    'domain_price_id' =>
                        $quote['domain_price_id'],

                    'domain_name' => $quote['domain'],

                    'registration_years' =>
                        $quote['registration_years'],

                    'retail_price_minor' =>
                        $quote['registration_price_minor'],

                    'renewal_price_minor' =>
                        $quote['renewal_price_minor'],

                    'cost_currency' => $price->cost_currency,

                    'registrar_cost_minor' =>
                        $price->registrar_cost_minor,

                    'domain_promotion_id' =>
                        $quote['promotion']['promotion_id'] ?? null,

                    'platform_tax_rate_id' =>
                        $quote['tax']['tax_rate_id'] ?? null,

                    'tax_rate_basis_points' =>
                        $quote['tax']['tax_rate_basis_points'],

                    'tax_inclusive' =>
                        $quote['tax']['tax_inclusive'],

                    'net_minor' => $accounting['net_minor'],

                    'discount_minor' =>
                        $accounting['discount_minor'],

                    'tax_minor' => $accounting['tax_minor'],

                    'total_minor' => $accounting['total_minor'],

                    'tax_snapshot' => $quote['tax'],

                    'pricing_snapshot' => $record,

                    'registration_reference' =>
                        (string) Str::uuid(),

                    'status' => 'pending_payment',
                ])->save();
            }

            $lockedCart->forceFill([
                'status' => 'converted',
            ])->save();

            return $this->present($order);
        }, 3);
    }
}
