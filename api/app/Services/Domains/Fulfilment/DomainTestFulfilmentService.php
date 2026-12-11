<?php

namespace App\Services\Domains\Fulfilment;

use App\Models\DomainOrder;
use App\Models\DomainPayment;
use App\Services\Domains\Payments\DomainPaymentModeService;
use DomainException;

class DomainTestFulfilmentService
{
    public function __construct(
        private readonly DomainPaymentModeService $mode
    ) {
    }

    public function simulate(int $orderId): array
    {
        $this->mode->assertEnabled();

        if ($this->mode->environment() !== 'test') {
            throw new DomainException(
                'Simulation requires Stripe test mode.'
            );
        }

        $order = DomainOrder::query()
            ->with('items')
            ->findOrFail($orderId);

        $payment = DomainPayment::query()
            ->where('domain_order_id', $order->id)
            ->sole();

        if (
            $payment->stripe_environment !== 'test' ||
            $payment->status !== 'paid' ||
            !$payment->settled_at ||
            !$order->paid_at ||
            $order->status !== 'paid' ||
            $payment->currency !== $order->currency ||
            $payment->amount_minor !== $order->total_minor ||
            $payment->refunded_minor !== 0 ||
            $order->items->isEmpty() ||
            (int) $order->items->sum('total_minor')
                !== $order->total_minor
        ) {
            throw new DomainException(
                'Order is not eligible for test fulfilment.'
            );
        }

        $snapshot = $payment->settlement_snapshot;

        if (
            !is_array($snapshot) ||
            ($snapshot['state'] ?? null) !== 'paid' ||
            ($snapshot['disputed'] ?? null) !== false ||
            ($snapshot['charge_id'] ?? null)
                !== $payment->stripe_charge_id ||
            ($snapshot['stripe_payment_intent_id'] ?? null)
                !== $payment->stripe_payment_intent_id ||
            empty($payment->stripe_charge_id) ||
            empty($payment->stripe_payment_intent_id)
        ) {
            throw new DomainException(
                'Verified test payment evidence is required.'
            );
        }

        foreach ($order->items as $item) {
            if (
                $item->status !== 'paid' ||
                $item->domain_id ||
                $item->registered_at
            ) {
                throw new DomainException(
                    'Unexpected domain item state.'
                );
            }
        }

        return [
            'environment' => 'test',
            'simulation' => true,
            'order_reference' => $order->reference,
            'payment_reference' => $payment->reference,
            'currency' => $payment->currency,
            'amount_minor' => $payment->amount_minor,
            'fee_minor' => $payment->fee_minor,
            'net_minor' => $payment->net_minor,
            'status' => 'simulation_successful',

            'items' => $order->items->map(
                fn ($item) => [
                    'domain_name' => $item->domain_name,
                    'registration_years' =>
                        $item->registration_years,
                    'amount_minor' => $item->total_minor,
                    'status' => 'simulated_registration',
                ]
            )->values()->all(),

            'real_registration_performed' => false,
            'production_invoice_created' => false,
            'production_ledger_updated' => false,
        ];
    }
}
