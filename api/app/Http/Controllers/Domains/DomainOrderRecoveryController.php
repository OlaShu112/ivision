<?php

namespace App\Http\Controllers\Domains;

use App\Http\Controllers\Controller;
use App\Models\DomainCart;
use App\Models\DomainCartItem;
use App\Models\DomainOrder;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class DomainOrderRecoveryController extends Controller
{
    public function recover(
        Request $request,
        string $reference
    ) {
        $request->validate([
            'confirmed' => ['required', 'accepted'],
        ]);

        $result = DB::transaction(function () use (
            $request,
            $reference
        ) {
            $userId = $request->user()->id;

            User::query()
                ->lockForUpdate()
                ->findOrFail($userId);

            $order = DomainOrder::query()
                ->where('user_id', $userId)
                ->where('reference', $reference)
                ->where('environment', 'production')
                ->lockForUpdate()
                ->firstOrFail();

            abort_unless(
                $order->status === 'pending_payment' &&
                !$order->paid_at,
                409,
                'This order cannot be recovered.'
            );

            $payments = $order->payments()
                ->lockForUpdate()
                ->get();

            foreach ($payments as $payment) {
                abort_unless(
                    $payment->status === 'expired' &&
                    $payment->reconciliation_status === 'reconciled' &&
                    !$payment->settled_at &&
                    !$payment->stripe_payment_intent_id &&
                    !$payment->stripe_charge_id &&
                    $payment->reconciled_at,
                    409,
                    'An existing payment attempt requires reconciliation.'
                );
            }

            $original = $order->cart;

            $basket = DomainCart::query()
                ->where('user_id', $userId)
                ->where('environment', 'production')
                ->where('status', 'open')
                ->lockForUpdate()
                ->first();

            if (!$basket) {
                $basket = new DomainCart();

                $basket->forceFill([
                    'reference' => (string) Str::uuid(),
                    'user_id' => $userId,
                    'environment' => 'production',
                    'currency' => 'GBP',
                    'status' => 'open',
                    'expires_at' => now()->addDays(7),
                ])->save();
            }

            $items = $original->items()->get();

            $existingNames = $basket->items()
                ->pluck('domain_name');

            $newItems = $items->reject(
                fn ($item) => $existingNames->contains(
                    $item->domain_name
                )
            );

            abort_if(
                $existingNames->count() + $newItems->count() > 10,
                422,
                'Remove some domains from your current basket first.'
            );

            foreach ($newItems as $item) {
                $copy = new DomainCartItem();

                $copy->forceFill([
                    'domain_cart_id' => $basket->id,
                    'domain_extension_id' => $item->domain_extension_id,
                    'domain_price_id' => $item->domain_price_id,
                    'domain_name' => $item->domain_name,
                    'registration_years' => $item->registration_years,
                    'quoted_price_minor' => $item->quoted_price_minor,
                    'renewal_price_minor' => $item->renewal_price_minor,
                    'promotion_code' => $item->promotion_code,
                    'billing_country' => $item->billing_country,
                    'buyer_type' => $item->buyer_type,
                    'discount_minor' => 0,
                    'tax_minor' => 0,
                    'total_minor' => null,
                    'quote_snapshot' => null,
                    'availability_checked_at' => now()->subMinutes(2),
                    'quote_expires_at' => now()->subMinute(),
                ])->save();
            }

            $basket->forceFill([
                'expires_at' => now()->addDays(7),
            ])->save();

            $order->forceFill([
                'status' => 'cancelled',
            ])->save();

            return [
                'basket_reference' => $basket->reference,
                'order_reference' => $order->reference,
                'requires_refresh' => true,
            ];
        }, 3);

        return response()->json([
            'message' => 'Domains restored to your basket. Refresh all recovered quotations.',
            'data' => $result,
        ])->header('Cache-Control', 'private, no-store');
    }
}
