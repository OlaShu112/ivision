<?php

namespace App\Console\Commands;

use App\Models\DomainOrder;
use App\Models\DomainOrderItem;
use App\Models\DomainPayment;
use App\Models\DomainRefund;
use App\Models\DomainRegistrationAttempt;
use App\Services\Domains\Fulfilment\DomainRegistrationService;
use App\Services\Domains\Fulfilment\DomainRefundService;
use App\Services\Domains\Fulfilment\DomainOrderLifecycleService;
use App\Services\Domains\Fulfilment\DomainFinanceSettlementService;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;
use Throwable;

class ProcessDomainFulfilment extends Command
{
    protected $signature = 'domains:process-fulfilment
        {--limit=10 : Maximum records per processing stage}
        {--dry-run : Inspect outstanding work without making changes}';

    protected $description =
        'Coordinate verified domain registration, refunds and financial settlement';

    private int $failures = 0;

    public function handle(
        DomainRegistrationService $registration,
        DomainRefundService $refunds,
        DomainOrderLifecycleService $lifecycle,
        DomainFinanceSettlementService $finance,
        \App\Services\Domains\Fulfilment\DomainOwnershipConfirmationService $ownership,
        \App\Services\Domains\Fulfilment\DomainRegistrationRecoveryService $recovery,
        \App\Services\Domains\Fulfilment\DomainRefundRecoveryService $refundRecovery
    ): int {

        $this->failures = 0;

        $limit = filter_var(
            $this->option('limit'),
            FILTER_VALIDATE_INT
        );

        if ($limit === false || $limit < 1 || $limit > 100) {
            $this->error('Limit must be between 1 and 100.');

            return self::FAILURE;
        }

        $registrationEnabled =
            config('domains.enabled') === true &&
            config('domains.registration_enabled') === true &&
            config('domain-fulfilment.automatic_registration') === true;

        $refundsEnabled =
            config('domain-fulfilment.automatic_refunds') === true;

        $this->info('IVISION DOMAIN FULFILMENT');

        $this->table(
            ['Configuration', 'Status'],
            [
                [
                    'Automatic registration',
                    $registrationEnabled ? 'ENABLED' : 'DISABLED',
                ],
                [
                    'Automatic refunds',
                    $refundsEnabled ? 'ENABLED' : 'DISABLED',
                ],
                [
                    'Execution mode',
                    $this->option('dry-run')
                        ? 'READ ONLY'
                        : 'PROCESSING',
                ],
            ]
        );

        if ($this->option('dry-run')) {

            $this->table(
                ['Outstanding work', 'Records'],
                [
                    [
                        'Paid registration items',
                        DomainOrderItem::query()
                            ->where('status', 'paid')
                            ->count(),
                    ],
                    [
                        'Failed registration items',
                        DomainOrderItem::query()
                            ->where('status', 'registration_failed')
                            ->count(),
                    ],
                    [
                        'Pending refunds',
                        DomainRefund::query()
                            ->where('status', 'pending')
                            ->count(),
                    ],
                    [
                        'Processing refunds',
                        DomainRefund::query()
                            ->where('status', 'processing')
                            ->count(),
                    ],
                    [
                        'Registration reviews',
                        DomainRegistrationAttempt::query()
                            ->where('status', 'requires_review')
                            ->count(),
                    ],
                    [
                        'Refund reviews',
                        DomainRefund::query()
                            ->where('status', 'requires_review')
                            ->count(),
                    ],
                    [
                        'Settled payments',
                        DomainPayment::query()
                            ->whereNotNull('settled_at')
                            ->count(),
                    ],
                ]
            );

            $this->info(
                'Dry run completed. No external requests or database writes.'
            );

            return self::SUCCESS;
        }

        /*
        |--------------------------------------------------------------------------
        | Prevent overlapping fulfilment executions
        |--------------------------------------------------------------------------
        */

        if (
            config('domain-fulfilment.scheduler_enabled') !== true
        ) {
            $this->warn(
                'Domain fulfilment processing is disabled.'
            );

            return self::FAILURE;
        }

        $lock = Cache::lock(
            'ivision:domains:fulfilment',
            3600
        );

        if (!$lock->get()) {
            $this->warn(
                'Another fulfilment process is already running.'
            );

            return self::SUCCESS;
        }

        try {

            /*
            |--------------------------------------------------------------------------
            | Stage 1: Register eligible paid domains
            |--------------------------------------------------------------------------
            */

            if ($registrationEnabled) {

                $items = DomainOrderItem::query()
                    ->where('status', 'paid')
                    ->whereNull('domain_id')
                    ->whereIn(
                        'domain_order_id',
                        DomainOrder::query()
                            ->select('id')
                            ->where('environment', 'production')
                            ->whereNotNull('paid_at')
                            ->whereIn('status', [
                                'paid',
                                'processing',
                            ])
                    )
                    ->whereNotIn(
                        'id',
                        DomainRegistrationAttempt::query()
                            ->select('domain_order_item_id')
                    )
                    ->orderBy('id')
                    ->limit($limit)
                    ->get();

                foreach ($items as $item) {

                    $this->executeStage(
                        'registration',
                        $item->id,
                        function () use (
                            $registration,
                            $lifecycle,
                            $ownership,
                            $item
                        ) {

                            $currentOrder = DomainOrder::query()
                                ->findOrFail($item->domain_order_id);

                            if (!in_array(
                                $currentOrder->status,
                                ['paid', 'processing'],
                                true
                            )) {
                                return;
                            }

                            $result = $registration->process(
                                $item->id
                            );

                            if (
                                ($result['status'] ?? null)
                                    === 'requires_review' &&
                                !empty($result['attempt_id']) &&
                                !empty($result['domain_id'])
                            ) {
                                $ownership->confirm(
                                    $result['attempt_id']
                                );
                            }

                            $lifecycle->refresh(
                                $item->domain_order_id
                            );
                        }
                    );
                }

            } else {
                $this->line('Registration stage skipped.');
            }


            /*
            |--------------------------------------------------------------------------
            | Confirm successful registrar registrations
            |--------------------------------------------------------------------------
            */


            /*
            |--------------------------------------------------------------------------
            | Recover interrupted domain registrations
            |--------------------------------------------------------------------------
            */

            $recoveryAttempts = DomainRegistrationAttempt::query()
                ->where('environment', 'production')
                ->where('status', 'requires_review')
                ->whereNotNull('submitted_at')
                ->whereNotNull('registrar_domain_id')
                ->whereNotNull('registrar_order_id')
                ->whereNotNull('registrar_transaction_id')
                ->where(function ($query) {
                    $query->whereNull('failure_code')
                        ->orWhere(
                            'failure_code',
                            '!=',
                            'ownership_confirmation_required'
                        );
                })
                ->orderBy('updated_at')
                ->orderBy('id')
                ->limit($limit)
                ->get();

            foreach ($recoveryAttempts as $attempt) {

                $this->executeStage(
                    'registration_recovery',
                    $attempt->id,
                    function () use ($recovery, $attempt) {

                        $result = $recovery->recover(
                            $attempt->id
                        );

                        if (
                            ($result['status'] ?? null) ===
                            'manual_review_required'
                        ) {
                            throw new \DomainException(
                                'Manual registration investigation required.'
                            );
                        }
                    }
                );
            }

            $confirmationAttempts = DomainRegistrationAttempt::query()
                ->where('environment', 'production')
                ->where('status', 'requires_review')
                ->where(
                    'failure_code',
                    'ownership_confirmation_required'
                )
                ->whereNotNull('registrar_domain_id')
                ->orderBy('updated_at')
                ->orderBy('id')
                ->limit($limit)
                ->get();

            foreach ($confirmationAttempts as $attempt) {

                $this->executeStage(
                    'ownership_confirmation',
                    $attempt->id,
                    fn () => $ownership->confirm($attempt->id)
                );
            }

            /*
            |--------------------------------------------------------------------------
            | Stage 2: Prepare eligible refunds
            |--------------------------------------------------------------------------
            */

            if ($refundsEnabled) {

                $failedItems = DomainOrderItem::query()
                    ->where('status', 'registration_failed')
                    ->whereNull('domain_id')
                    ->whereNotExists(function ($query) {

                        $query->selectRaw('1')
                            ->from('domain_order_items as outstanding')
                            ->whereColumn(
                                'outstanding.domain_order_id',
                                'domain_order_items.domain_order_id'
                            )
                            ->whereNotIn('outstanding.status', [
                                'registered',
                                'registration_failed',
                                'refunded',
                            ]);
                    })
                    ->whereIn(
                        'domain_order_id',
                        DomainOrder::query()
                            ->select('id')
                            ->where('environment', 'production')
                            ->whereNotNull('paid_at')
                            ->whereIn('status', [
                                'paid',
                                'processing',
                                'refund_pending',
                            ])
                    )
                    ->whereNotIn(
                        'id',
                        DomainRefund::query()
                            ->select('domain_order_item_id')
                    )
                    ->orderBy('id')
                    ->limit($limit)
                    ->get();

                foreach ($failedItems as $item) {

                    $this->executeStage(
                        'refund_preparation',
                        $item->id,
                        fn () => $refunds->prepare($item->id)
                    );
                }

                /*
                |--------------------------------------------------------------------------
                | Stage 3: Submit prepared refunds
                |--------------------------------------------------------------------------
                */

                $pendingRefunds = DomainRefund::query()
                    ->where('status', 'pending')
                    ->orderBy('id')
                    ->limit($limit)
                    ->get();

                foreach ($pendingRefunds as $refund) {

                    $this->executeStage(
                        'refund_submission',
                        $refund->id,
                        function () use (
                            $refunds,
                            $lifecycle,
                            $refund
                        ) {

                            $payment = DomainPayment::query()
                                ->findOrFail(
                                    $refund->domain_payment_id
                                );

                            /*
                             * Prepare every failed item before
                             * submitting the first refund.
                             */

                            $outstandingRegistration =
                                DomainOrderItem::query()
                                    ->where(
                                        'domain_order_id',
                                        $payment->domain_order_id
                                    )
                                    ->whereNotIn('status', [
                                        'registered',
                                        'registration_failed',
                                        'refunded',
                                    ])
                                    ->exists();

                            if ($outstandingRegistration) {
                                return;
                            }

                            $unprepared = DomainOrderItem::query()
                                ->where(
                                    'domain_order_id',
                                    $payment->domain_order_id
                                )
                                ->where(
                                    'status',
                                    'registration_failed'
                                )
                                ->whereNotIn(
                                    'id',
                                    DomainRefund::query()
                                        ->select(
                                            'domain_order_item_id'
                                        )
                                )
                                ->exists();

                            if ($unprepared) {
                                return;
                            }

                            $refunds->process($refund->id);

                            $lifecycle->refresh(
                                $payment->domain_order_id
                            );
                        }
                    );
                }

            } else {
                $this->line('New refund submissions skipped.');
            }

            /*
            |--------------------------------------------------------------------------
            | Stage 4: Reconcile previously submitted refunds
            |--------------------------------------------------------------------------
            |
            | Existing refunds may still require reconciliation
            | after new refund submissions have been disabled.
            |
            */


            /*
            |--------------------------------------------------------------------------
            | Recover interrupted Stripe refunds
            |--------------------------------------------------------------------------
            */

            $interruptedRefunds = DomainRefund::query()
                ->where('stripe_environment', 'live')
                ->where('status', 'requires_review')
                ->whereNotNull('submitted_at')
                ->where(function ($query) {
                    $query->whereNull('reconciled_at')
                        ->orWhere(
                            'reconciled_at',
                            '<=',
                            now()->subMinutes(30)
                        );
                })
                ->orderByRaw(
                    'reconciled_at ASC NULLS FIRST'
                )
                ->orderBy('id')
                ->limit($limit)
                ->get();

            foreach ($interruptedRefunds as $refund) {

                $this->executeStage(
                    'refund_recovery',
                    $refund->id,
                    function () use (
                        $refundRecovery,
                        $refund
                    ) {

                        try {
                            $result = $refundRecovery->recover(
                                $refund->id
                            );

                            if (
                                ($result['status'] ?? null) ===
                                'manual_review_required'
                            ) {
                                throw new \DomainException(
                                    'Manual refund investigation required.'
                                );
                            }

                        } finally {

                            DomainRefund::query()
                                ->whereKey($refund->id)
                                ->where(
                                    'status',
                                    'requires_review'
                                )
                                ->update([
                                    'reconciled_at' => now(),
                                ]);
                        }
                    }
                );
            }

            $processingRefunds = DomainRefund::query()
                ->where('status', 'processing')
                ->whereNotNull('stripe_refund_id')
                ->orderByRaw('reconciled_at ASC NULLS FIRST')
                ->orderBy('id')
                ->limit($limit)
                ->get();

            foreach ($processingRefunds as $refund) {

                $this->executeStage(
                    'refund_reconciliation',
                    $refund->id,
                    function () use (
                        $refunds,
                        $lifecycle,
                        $refund
                    ) {

                        $payment = DomainPayment::query()
                            ->findOrFail(
                                $refund->domain_payment_id
                            );

                        $refunds->reconcile($refund->id);

                        $lifecycle->refresh(
                            $payment->domain_order_id
                        );
                    }
                );
            }

            /*
            |--------------------------------------------------------------------------
            | Stage 5: Refresh outstanding order lifecycles
            |--------------------------------------------------------------------------
            */

            $orders = DomainOrder::query()
                ->where('environment', 'production')
                ->whereNotNull('paid_at')
                ->whereIn('status', [
                    'paid',
                    'processing',
                    'refund_pending',
                    'registration_review',
                    'refund_review',
                ])
                ->orderBy('updated_at')
                ->orderBy('id')
                ->limit($limit)
                ->get();

            foreach ($orders as $order) {

                $this->executeStage(
                    'order_lifecycle',
                    $order->id,
                    fn () => $lifecycle->refresh($order->id)
                );
            }

            /*
            |--------------------------------------------------------------------------
            | Stage 6: Financial settlement
            |--------------------------------------------------------------------------
            |
            | Select orders with missing invoices, missing ledger
            | records or missing refund credit notes.
            |
            */

            $payments = DomainPayment::query()
                ->where('stripe_environment', 'live')
                ->where('currency', 'GBP')
                ->whereNotNull('settled_at')
                ->where('reconciliation_status', 'reconciled')
                ->whereIn('status', ['paid', 'refunded'])
                ->whereIn(
                    'domain_order_id',
                    DomainOrder::query()
                        ->select('id')
                        ->where('environment', 'production')
                        ->whereNotNull('paid_at')
                        ->whereNotIn('status', [
                            'payment_review',
                            'pending_payment',
                            'cancelled',
                            'expired',
                        ])
                )
                ->where(function ($query) {

                    $query->whereNotExists(function ($subquery) {

                        $subquery->selectRaw('1')
                            ->from('platform_transactions')
                            ->whereRaw(
                                "platform_transactions.idempotency_key =
                                'domain-payment-' ||
                                domain_payments.reference::text"
                            );

                    })->orWhere(function ($feeQuery) {

                        $feeQuery->where('fee_minor', '>', 0)
                            ->whereNotExists(function ($subquery) {

                                $subquery->selectRaw('1')
                                    ->from('platform_transactions')
                                    ->whereRaw(
                                        "platform_transactions.idempotency_key =
                                        'domain-fee-' ||
                                        domain_payments.reference::text"
                                    );
                            });

                    })->orWhereExists(function ($refundQuery) {

                        $refundQuery->selectRaw('1')
                            ->from('domain_refunds')
                            ->whereColumn(
                                'domain_refunds.domain_payment_id',
                                'domain_payments.id'
                            )
                            ->where(
                                'domain_refunds.status',
                                'succeeded'
                            )
                            ->whereNotExists(function ($subquery) {

                                $subquery->selectRaw('1')
                                    ->from('platform_credit_notes')
                                    ->whereRaw(
                                        "platform_credit_notes.credit_note_number =
                                        'DOM-CN-' ||
                                        upper(domain_refunds.reference::text)"
                                    );
                            });

                    })->orWhereExists(function ($refundLedgerQuery) {

                        $refundLedgerQuery->selectRaw('1')
                            ->from('domain_refunds')
                            ->whereColumn(
                                'domain_refunds.domain_payment_id',
                                'domain_payments.id'
                            )
                            ->where(
                                'domain_refunds.status',
                                'succeeded'
                            )
                            ->whereNotExists(function ($subquery) {

                                $subquery->selectRaw('1')
                                    ->from('platform_transactions')
                                    ->whereRaw(
                                        "platform_transactions.idempotency_key =
                                        'domain-refund-' ||
                                        domain_refunds.reference::text"
                                    );
                            });

                    })->orWhereNotExists(function ($invoiceQuery) {

                        $invoiceQuery->selectRaw('1')
                            ->from('domain_orders')
                            ->join(
                                'platform_invoices',
                                function ($join) {

                                    $join->whereRaw(
                                        "platform_invoices.invoice_number =
                                        'DOM-' ||
                                        upper(domain_orders.reference::text)"
                                    );
                                }
                            )
                            ->whereColumn(
                                'domain_orders.id',
                                'domain_payments.domain_order_id'
                            );
                    });
                })
                ->orderBy('id')
                ->limit($limit)
                ->get();

            foreach ($payments as $payment) {

                $this->executeStage(
                    'finance_settlement',
                    $payment->domain_order_id,
                    fn () => $finance->settle(
                        $payment->domain_order_id
                    )
                );
            }

        } finally {
            $lock->release();
        }

        $this->table(
            ['Result', 'Value'],
            [
                ['Failed operations', $this->failures],
                [
                    'Execution status',
                    $this->failures === 0
                        ? 'COMPLETED'
                        : 'REQUIRES REVIEW',
                ],
            ]
        );

        return $this->failures === 0
            ? self::SUCCESS
            : self::FAILURE;
    }

    /*
    |--------------------------------------------------------------------------
    | Isolate individual processing failures
    |--------------------------------------------------------------------------
    */

    private function executeStage(
        string $stage,
        int $recordId,
        callable $operation
    ): void {

        try {

            $operation();

            $this->line(
                "{$stage}: record {$recordId} processed."
            );

        } catch (Throwable $exception) {

            $this->failures++;

            Log::warning(
                'IVISION domain fulfilment operation failed.',
                [
                    'stage' => $stage,
                    'record_id' => $recordId,
                    'exception_type' => get_class($exception),
                ]
            );

            $this->warn(
                "{$stage}: record {$recordId} requires attention."
            );
        }
    }
}
