<?php

namespace App\Services\Domains\Fulfilment;

use App\Models\DomainOrder;
use App\Models\DomainOrderItem;
use App\Models\DomainPayment;
use App\Models\DomainRefund;
use App\Models\PlatformInvoice;
use App\Models\PlatformInvoiceItem;
use App\Models\PlatformCreditNote;
use App\Models\PlatformTransaction;
use Illuminate\Support\Facades\DB;
use DomainException;

class DomainFinanceSettlementService
{
    /*
    |--------------------------------------------------------------------------
    | Settle verified domain financial records
    |--------------------------------------------------------------------------
    */

    public function settle(int $orderId): array
    {
        return DB::transaction(function () use ($orderId) {

            $order = DomainOrder::query()
                ->lockForUpdate()
                ->findOrFail($orderId);

            $payment = DomainPayment::query()
                ->where('domain_order_id', $order->id)
                ->lockForUpdate()
                ->sole();

            $items = DomainOrderItem::query()
                ->where('domain_order_id', $order->id)
                ->orderBy('id')
                ->lockForUpdate()
                ->get();

            $refunds = DomainRefund::query()
                ->where('domain_payment_id', $payment->id)
                ->where('status', 'succeeded')
                ->lockForUpdate()
                ->get();

            /*
            |--------------------------------------------------------------------------
            | Verify payment evidence
            |--------------------------------------------------------------------------
            */

            $snapshot = $payment->settlement_snapshot;

            if (
                $order->environment !== 'production' ||
                $order->currency !== 'GBP' ||
                !$order->paid_at ||
                !$order->confirmed_at ||
                in_array($order->status, [
                    'pending_payment',
                    'payment_review',
                    'cancelled',
                    'expired',
                ], true) ||
                $payment->stripe_environment !== 'live' ||
                $payment->currency !== 'GBP' ||
                !$payment->settled_at ||
                !$payment->stripe_charge_id ||
                !$payment->stripe_payment_intent_id ||
                !$payment->stripe_account_id ||
                !$payment->stripe_balance_transaction_id ||
                $payment->reconciliation_status !==
                    'reconciled' ||
                !in_array($payment->status, [
                    'paid',
                    'refunded',
                ], true) ||
                $payment->amount_minor !==
                    $order->total_minor ||
                $payment->amount_minor <= 0 ||
                $payment->fee_minor === null ||
                $payment->fee_minor < 0 ||
                $payment->net_minor !==
                    $payment->amount_minor -
                    $payment->fee_minor ||
                !is_array($snapshot) ||
                ($snapshot['state'] ?? null) !== 'paid' ||
                ($snapshot['disputed'] ?? null) !== false ||
                ($snapshot['charge_id'] ?? null) !==
                    $payment->stripe_charge_id ||
                ($snapshot['stripe_payment_intent_id'] ?? null)
                    !== $payment->stripe_payment_intent_id
            ) {
                throw new DomainException(
                    'Verified domain payment evidence is required.'
                );
            }

            /*
            |--------------------------------------------------------------------------
            | Verify invoice totals
            |--------------------------------------------------------------------------
            */

            if (
                $items->isEmpty() ||
                (int) $items->sum('total_minor') !==
                    $order->total_minor ||
                (int) $items->sum('tax_minor') !==
                    $order->tax_minor ||
                (int) $items->sum('discount_minor') !==
                    $order->discount_minor ||
                $order->subtotal_minor -
                    $order->discount_minor +
                    $order->tax_minor !==
                    $order->total_minor
            ) {
                throw new DomainException(
                    'Domain invoice totals do not reconcile.'
                );
            }

            foreach ($items as $item) {
                if (
                    $item->total_minor <= 0 ||
                    $item->net_minor < 0 ||
                    $item->tax_minor < 0 ||
                    $item->discount_minor < 0 ||
                    $item->net_minor + $item->tax_minor !==
                        $item->total_minor
                ) {
                    throw new DomainException(
                        'Invalid domain invoice item.'
                    );
                }
            }

            /*
            |--------------------------------------------------------------------------
            | Verify refund totals
            |--------------------------------------------------------------------------
            */

            if (
                (int) $refunds->sum('amount_minor') !==
                    $payment->refunded_minor ||
                $payment->refunded_minor >
                    $payment->amount_minor
            ) {
                throw new DomainException(
                    'Domain refund totals do not reconcile.'
                );
            }

            /*
            |--------------------------------------------------------------------------
            | Generate original invoice
            |--------------------------------------------------------------------------
            */

            $invoiceNumber = 'DOM-' .
                strtoupper((string) $order->reference);

            $invoice = PlatformInvoice::query()
                ->where('invoice_number', $invoiceNumber)
                ->first();

            if (!$invoice) {

                $invoice = PlatformInvoice::query()->create([
                    'store_id' => null,
                    'store_subscription_id' => null,
                    'invoice_number' => $invoiceNumber,
                    'stripe_invoice_id' => null,
                    'type' => 'service',
                    'status' => 'paid',
                    'currency' => 'gbp',
                    'subtotal_minor' =>
                        $order->subtotal_minor,
                    'discount_minor' =>
                        $order->discount_minor,
                    'tax_minor' => $order->tax_minor,
                    'total_minor' => $order->total_minor,
                    'amount_paid_minor' =>
                        $payment->amount_minor,
                    'amount_due_minor' => 0,
                    'livemode' => true,
                    'billing_details' =>
                        $order->billing_snapshot,
                    'notes' =>
                        'IVISION domain registration order: ' .
                        $order->reference,
                    'issued_at' => now(),
                    'paid_at' => $payment->settled_at,
                ]);

                foreach ($items as $item) {

                    $subtotal = $item->net_minor +
                        $item->discount_minor;

                    PlatformInvoiceItem::query()->create([
                        'platform_invoice_id' =>
                            $invoice->id,
                        'platform_tax_rate_id' =>
                            $item->platform_tax_rate_id,
                        'type' => 'service',
                        'description' =>
                            'Domain registration: ' .
                            $item->domain_name .
                            ' (' .
                            $item->registration_years .
                            ' year(s))',
                        'quantity' => 1,
                        'unit_price_minor' => $subtotal,
                        'subtotal_minor' => $subtotal,
                        'discount_minor' =>
                            $item->discount_minor,
                        'tax_percentage' => number_format(
                            $item->tax_rate_basis_points / 100,
                            2,
                            '.',
                            ''
                        ),
                        'tax_minor' => $item->tax_minor,
                        'total_minor' => $item->total_minor,
                        'metadata' => [
                            'source' => 'domain_registration',
                            'domain_order_id' => $order->id,
                            'domain_order_item_id' => $item->id,
                            'domain_name' => $item->domain_name,
                            'registration_years' =>
                                $item->registration_years,
                        ],
                    ]);
                }
            }

            /*
             * Never overwrite an existing financial document.
             */

            if (
                $invoice->type !== 'service' ||
                $invoice->status !== 'paid' ||
                !$invoice->livemode ||
                $invoice->currency !== 'gbp' ||
                $invoice->total_minor !==
                    $order->total_minor ||
                $invoice->amount_paid_minor !==
                    $payment->amount_minor ||
                $invoice->amount_due_minor !== 0 ||
                $invoice->subtotal_minor !==
                    $order->subtotal_minor ||
                $invoice->discount_minor !==
                    $order->discount_minor ||
                $invoice->tax_minor !== $order->tax_minor ||
                $invoice->store_id !== null ||
                $invoice->store_subscription_id !== null ||
                $invoice->notes !==
                    'IVISION domain registration order: ' .
                    $order->reference ||
                (int) $invoice->items()->sum('total_minor')
                    !== $order->total_minor ||
                $invoice->items()->count() !== $items->count()
            ) {
                throw new DomainException(
                    'Existing domain invoice requires review.'
                );
            }

            /*
            |--------------------------------------------------------------------------
            | Record gross domain payment
            |--------------------------------------------------------------------------
            */

            $revenue = $this->recordTransaction(
                'domain-payment-' . $payment->reference,
                [
                    'type' => 'service_payment',
                    'direction' => 'credit',
                    'amount_minor' => $payment->amount_minor,
                    'source_type' => DomainPayment::class,
                    'source_id' => $payment->id,
                    'provider_reference' =>
                        $payment->stripe_charge_id,
                    'description' =>
                        'Domain registration payment',
                    'occurred_at' => $payment->settled_at,
                    'metadata' => [
                        'domain_order_id' => $order->id,
                        'platform_invoice_id' => $invoice->id,
                        'stripe_account_id' =>
                            $payment->stripe_account_id,
                        'tax_minor' => $order->tax_minor,
                    ],
                ]
            );

            /*
            |--------------------------------------------------------------------------
            | Record verified Stripe processing fee
            |--------------------------------------------------------------------------
            */

            $fee = null;

            if ($payment->fee_minor > 0) {

                $fee = $this->recordTransaction(
                    'domain-fee-' . $payment->reference,
                    [
                        'type' => 'processing_fee',
                        'direction' => 'debit',
                        'amount_minor' => $payment->fee_minor,
                        'source_type' => DomainPayment::class,
                        'source_id' => $payment->id,
                        'provider_reference' =>
                            $payment->stripe_balance_transaction_id,
                        'description' =>
                            'Domain payment processing fee',
                        'occurred_at' => $payment->settled_at,
                        'metadata' => [
                            'domain_order_id' => $order->id,
                            'platform_invoice_id' => $invoice->id,
                            'stripe_account_id' =>
                                $payment->stripe_account_id,
                        ],
                    ]
                );
            }

            /*
            |--------------------------------------------------------------------------
            | Settle verified refunds and credit notes
            |--------------------------------------------------------------------------
            */

            $creditNotes = [];

            foreach ($refunds as $refund) {

                $item = $items->firstWhere(
                    'id',
                    $refund->domain_order_item_id
                );

                if (
                    !$item ||
                    $item->status !== 'refunded' ||
                    $item->domain_id ||
                    $item->registered_at ||
                    !$refund->stripe_refund_id ||
                    !$refund->succeeded_at ||
                    $refund->stripe_environment !== 'live' ||
                    $refund->stripe_account_id !==
                        $payment->stripe_account_id ||
                    $refund->currency !== 'GBP' ||
                    $refund->amount_minor !==
                        $item->total_minor
                ) {
                    throw new DomainException(
                        'Invalid domain refund settlement evidence.'
                    );
                }

                $creditNumber = 'DOM-CN-' .
                    strtoupper((string) $refund->reference);

                $creditNote = PlatformCreditNote::query()
                    ->where(
                        'credit_note_number',
                        $creditNumber
                    )
                    ->first();

                if (!$creditNote) {

                    $creditNote =
                        PlatformCreditNote::query()->create([
                            'platform_invoice_id' =>
                                $invoice->id,
                            'created_by' => null,
                            'credit_note_number' =>
                                $creditNumber,
                            'provider_credit_note_id' => null,
                            'amount_minor' =>
                                $refund->amount_minor,
                            'tax_minor' => $item->tax_minor,
                            'currency' => 'gbp',
                            'status' => 'issued',
                            'reason' =>
                                'Domain registration unavailable: ' .
                                $item->domain_name,
                            'issued_at' => now(),
                        ]);
                }

                if (
                    (int) $creditNote->platform_invoice_id !==
                        (int) $invoice->id ||
                    $creditNote->amount_minor !==
                        $refund->amount_minor ||
                    $creditNote->tax_minor !==
                        $item->tax_minor ||
                    $creditNote->currency !== 'gbp' ||
                    $creditNote->status !== 'issued'
                ) {
                    throw new DomainException(
                        'Existing domain credit note requires review.'
                    );
                }

                $this->recordTransaction(
                    'domain-refund-' . $refund->reference,
                    [
                        'type' => 'adjustment',
                        'direction' => 'debit',
                        'amount_minor' =>
                            $refund->amount_minor,
                        'source_type' => DomainRefund::class,
                        'source_id' => $refund->id,
                        'provider_reference' =>
                            $refund->stripe_refund_id,
                        'description' =>
                            'Domain registration refund',
                        'occurred_at' =>
                            $refund->succeeded_at,
                        'metadata' => [
                            'domain_order_id' => $order->id,
                            'platform_invoice_id' => $invoice->id,
                            'platform_credit_note_id' =>
                                $creditNote->id,
                            'stripe_account_id' =>
                                $payment->stripe_account_id,
                            'tax_minor' => $item->tax_minor,
                        ],
                    ]
                );

                $creditNotes[] = $creditNote->id;
            }

            return [
                'status' => 'settled',
                'domain_order_id' => $order->id,
                'invoice_id' => $invoice->id,
                'invoice_number' => $invoice->invoice_number,
                'revenue_transaction_id' => $revenue->id,
                'fee_transaction_id' => $fee?->id,
                'credit_note_ids' => $creditNotes,
                'gross_payment_minor' => $payment->amount_minor,
                'processing_fee_minor' => $payment->fee_minor,
                'refunded_minor' => $payment->refunded_minor,
                'currency' => 'GBP',
            ];
        });
    }

    /*
    |--------------------------------------------------------------------------
    | Idempotent finance transaction
    |--------------------------------------------------------------------------
    */

    private function recordTransaction(
        string $key,
        array $attributes
    ): PlatformTransaction {

        $transaction = PlatformTransaction::query()
            ->where('idempotency_key', $key)
            ->first();

        if (!$transaction) {

            $transaction =
                PlatformTransaction::query()->create([
                    ...$attributes,
                    'store_id' => null,
                    'created_by' => null,
                    'reference' => strtoupper($key),
                    'idempotency_key' => $key,
                    'currency' => 'gbp',
                    'status' => 'completed',
                    'provider' => 'stripe',
                    'livemode' => true,
                    'reconciled_at' => now(),
                ]);
        }

        if (
            $transaction->type !== $attributes['type'] ||
            $transaction->direction !==
                $attributes['direction'] ||
            $transaction->amount_minor !==
                $attributes['amount_minor'] ||
            $transaction->source_type !==
                $attributes['source_type'] ||
            (string) $transaction->source_id !==
                (string) $attributes['source_id'] ||
            $transaction->provider_reference !==
                $attributes['provider_reference'] ||
            $transaction->provider !== 'stripe' ||
            $transaction->currency !== 'gbp' ||
            $transaction->status !== 'completed' ||
            !$transaction->livemode ||
            $transaction->store_id !== null ||
            ($transaction->metadata['stripe_account_id'] ?? null)
                !== $attributes['metadata']['stripe_account_id']
        ) {
            throw new DomainException(
                'Existing domain financial transaction requires review.'
            );
        }

        return $transaction;
    }
}
