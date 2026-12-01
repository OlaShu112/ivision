<?php

namespace App\Services\Finance;

use App\Models\PlatformTransaction;
use App\Models\WebsiteTemplatePurchase;
use App\Models\User;
use Illuminate\Support\Facades\Gate;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class PlatformTransactionService
{
    public const WEBSITE_TEMPLATE_SOURCE =
        'website_template_purchase';

    public const WEBSITE_TEMPLATE_REVENUE_TYPE =
        'service_payment';

    public const WEBSITE_TEMPLATE_FEE_TYPE =
        'processing_fee';

    public const WEBSITE_TEMPLATE_RECONCILE_PERMISSION =
        'website_templates.purchases.reconcile';
    public function record(array $data): PlatformTransaction
    {
        $validated = Validator::make($data, [
            'store_id' => [
                'nullable',
                'integer',
                'exists:stores,id',
            ],

            'created_by' => [
                'nullable',
                'integer',
                'exists:users,id',
            ],

            'idempotency_key' => [
                'required',
                'string',
                'max:191',
            ],

            'type' => [
                'required',
                Rule::in(PlatformTransaction::TYPES),
            ],

            'direction' => [
                'required',
                Rule::in(PlatformTransaction::DIRECTIONS),
            ],

            'amount_minor' => [
                'required',
                'integer',
                'min:1',
                'max:999999999999',
            ],

            'currency' => [
                'required',
                'string',
                'regex:/^[a-zA-Z]{3}$/',
            ],

            'status' => [
                'required',
                Rule::in(PlatformTransaction::STATUSES),
            ],

            'source_type' => [
                'nullable',
                'string',
                'max:100',
            ],

            'source_id' => [
                'nullable',
                'integer',
                'min:1',
            ],

            'provider' => [
                'nullable',
                'string',
                'max:100',
            ],

            'provider_reference' => [
                'nullable',
                'string',
                'max:191',
            ],

            'livemode' => [
                'required',
                'boolean',
            ],

            'description' => [
                'nullable',
                'string',
                'max:5000',
            ],

            'metadata' => [
                'nullable',
                'array',
            ],

            'occurred_at' => [
                'required',
                'date',
            ],
        ])->validate();

        $validated['currency'] = strtolower(
            $validated['currency']
        );

        $this->validateDirection(
            $validated['type'],
            $validated['direction']
        );

        return DB::transaction(function () use ($validated) {

            $transaction = PlatformTransaction::firstOrCreate(
                [
                    'idempotency_key' =>
                        $validated['idempotency_key'],
                ],
                array_merge($validated, [
                    'reference' => $this->generateReference(),
                ])
            );

            if (
                $transaction->type !== $validated['type']
                || $transaction->direction !== $validated['direction']
                || $transaction->amount_minor !==
                    (int) $validated['amount_minor']
                || $transaction->currency !== $validated['currency']
                || $transaction->livemode !==
                    (bool) $validated['livemode']
                || $transaction->store_id !=
                    ($validated['store_id'] ?? null)
                || $transaction->source_type !==
                    ($validated['source_type'] ?? null)
                || $transaction->source_id !=
                    ($validated['source_id'] ?? null)
                || $transaction->provider !==
                    ($validated['provider'] ?? null)
                || $transaction->provider_reference !==
                    ($validated['provider_reference'] ?? null)
                || $transaction->status !== $validated['status']
            ) {
                throw ValidationException::withMessages([
                    'idempotency_key' =>
                        'This key belongs to a different transaction.',
                ]);
            }

            return $transaction;
        }, 3);
    }

    public function paginate(
        array $filters = []
    ): LengthAwarePaginator {

        $query = PlatformTransaction::query();

        if (!empty($filters['type'])) {
            $query->where('type', $filters['type']);
        }

        if (!empty($filters['status'])) {
            $query->where('status', $filters['status']);
        }

        if (!empty($filters['direction'])) {
            $query->where(
                'direction',
                $filters['direction']
            );
        }

        if (!empty($filters['currency'])) {
            $query->where(
                'currency',
                strtolower($filters['currency'])
            );
        }

        if (!empty($filters['store_id'])) {
            $query->where(
                'store_id',
                $filters['store_id']
            );
        }

        $query->where(
            'livemode',
            (bool) ($filters['livemode'] ?? false)
        );

        if (!empty($filters['from'])) {
            $query->whereDate(
                'occurred_at',
                '>=',
                $filters['from']
            );
        }

        if (!empty($filters['to'])) {
            $query->whereDate(
                'occurred_at',
                '<=',
                $filters['to']
            );
        }

        if (isset($filters['reconciled'])) {

            if ($filters['reconciled']) {
                $query->whereNotNull('reconciled_at');
            } else {
                $query->whereNull('reconciled_at');
            }
        }

        if (!empty($filters['q'])) {

            $search = trim($filters['q']);

            $query->where(function ($query) use ($search) {

                $query->where(
                    'reference',
                    'like',
                    "%{$search}%"
                )->orWhere(
                    'description',
                    'like',
                    "%{$search}%"
                );
            });
        }

        $perPage = max(
            1,
            min((int) ($filters['per_page'] ?? 25), 100)
        );

        return $query
            ->latest('occurred_at')
            ->latest('id')
            ->paginate($perPage);
    }

    public function find(int $id): PlatformTransaction
    {
        return PlatformTransaction::findOrFail($id);
    }

    private function validateDirection(
        string $type,
        string $direction
    ): void {

        $creditTypes = [
            'subscription_payment',
            'commission',
            'service_payment',
            'usage_payment',
            'expense_reversal',
            'other_income',
        ];

        $debitTypes = [
            'subscription_refund',
            'commission_reversal',
            'processing_fee',
            'expense',
        ];

        if (
            in_array($type, $creditTypes, true)
            && $direction !== 'credit'
        ) {
            throw ValidationException::withMessages([
                'direction' =>
                    'This transaction type requires a credit.',
            ]);
        }

        if (
            in_array($type, $debitTypes, true)
            && $direction !== 'debit'
        ) {
            throw ValidationException::withMessages([
                'direction' =>
                    'This transaction type requires a debit.',
            ]);
        }
    }

    private function generateReference(): string
    {
        return 'TXN-'
            . now()->format('Ymd')
            . '-'
            . strtoupper((string) Str::ulid());
    }


    /*
    |--------------------------------------------------------------------------
    | Website Template Transaction Validation
    |--------------------------------------------------------------------------
    |
    | Website template purchases generate platform revenue.
    |
    | They must never be recorded as seller order revenue
    | or business subscription payments.
    |
    */

    protected function ensureWebsiteTemplateTransactionIntegrity(
        WebsiteTemplatePurchase $purchase
    ): void {
        if (
            !$purchase->exists
            || !$purchase->usesStripe()
            || !$purchase->hasValidFinancialAmounts()
            || !$purchase->hasConsistentTemplateReferences()
            || !$purchase->hasPricingSnapshot()
            || $purchase->total_minor <= 0
            || $purchase->tax_minor !== 0
            || $purchase->refunded_minor !== 0
        ) {
            throw ValidationException::withMessages([
                'purchase' =>
                    'The website template purchase contains inconsistent financial information.',
            ]);
        }

        if (
            $purchase->livemode !== false
            || config('website_templates.livemode') !== false
        ) {
            throw ValidationException::withMessages([
                'livemode' =>
                    'Website template transaction integration is restricted to test mode.',
            ]);
        }

        if (
            $purchase->currency !== 'gbp'
        ) {
            throw ValidationException::withMessages([
                'currency' =>
                    'The purchase currency is not currently supported.',
            ]);
        }

        if (
            !in_array(
                $purchase->status,
                [
                    WebsiteTemplatePurchase::STATUS_PENDING,
                    WebsiteTemplatePurchase::STATUS_PROCESSING,
                    WebsiteTemplatePurchase::STATUS_PAID,
                ],
                true
            )
        ) {
            throw ValidationException::withMessages([
                'purchase' =>
                    'The purchase requires manual financial reconciliation.',
            ]);
        }

        $snapshot = $purchase->pricing_snapshot ?? [];

        if (
            ($snapshot['website_template_id'] ?? null)
                !== (int) $purchase->website_template_id
            || ($snapshot['website_template_price_id'] ?? null)
                !== (int) $purchase->website_template_price_id
            || ($snapshot['currency'] ?? null)
                !== $purchase->currency
            || ($snapshot['livemode'] ?? null)
                !== false
            || ($snapshot['original_price_minor'] ?? null)
                !== (int) $purchase->subtotal_minor
            || ($snapshot['discount_minor'] ?? null)
                !== (int) $purchase->discount_minor
            || ($snapshot['effective_price_minor'] ?? null)
                !== (int) $purchase->total_minor
        ) {
            throw ValidationException::withMessages([
                'pricing_snapshot' =>
                    'The purchase pricing snapshot is inconsistent.',
            ]);
        }
    }

    /*
    |--------------------------------------------------------------------------
    | Website Template Transaction Idempotency
    |--------------------------------------------------------------------------
    |
    | Each purchase has a deterministic revenue key
    | and a separate processing fee key.
    |
    */

    protected function getWebsiteTemplateTransactionKey(
        WebsiteTemplatePurchase $purchase,
        string $type
    ): string {
        if (
            !in_array(
                $type,
                [
                    self::WEBSITE_TEMPLATE_REVENUE_TYPE,
                    self::WEBSITE_TEMPLATE_FEE_TYPE,
                ],
                true
            )
        ) {
            throw ValidationException::withMessages([
                'type' =>
                    'Unsupported website template transaction type.',
            ]);
        }

        return implode(':', [
            'ivision',
            'website-template',
            $purchase->livemode ? 'live' : 'test',
            (string) $purchase->id,
            $type,
        ]);
    }

    /*
    |--------------------------------------------------------------------------
    | Website Template Payment Evidence Validation
    |--------------------------------------------------------------------------
    |
    | Structural validation is not independent Stripe
    | verification.
    |
    | Evidence must originate from the trusted purchase
    | settlement service, never from frontend input.
    |
    */

    protected function ensureWebsiteTemplatePaymentEvidence(
        WebsiteTemplatePurchase $purchase,
        array $evidence
    ): void {
        $this->ensureWebsiteTemplateTransactionIntegrity(
            $purchase
        );

        if (
            ($evidence['livemode'] ?? null)
                !== false
            || ($evidence['currency'] ?? null)
                !== $purchase->currency
            || ($evidence['amount_paid_minor'] ?? null)
                !== (int) $purchase->total_minor
        ) {
            throw ValidationException::withMessages([
                'payment' =>
                    'Payment evidence does not match the original purchase.',
            ]);
        }

        $references = [
            'stripe_checkout_session_id' => 'cs_test_',
            'stripe_payment_intent_id' => 'pi_',
            'stripe_charge_id' => 'ch_',
        ];

        foreach ($references as $key => $prefix) {
            $value = $evidence[$key] ?? null;

            if (
                !is_string($value)
                || !str_starts_with($value, $prefix)
                || strlen($value) <= strlen($prefix)
                || strlen($value) > 191
                || preg_match('/^[a-zA-Z0-9_]+$/D', $value) !== 1
            ) {
                throw ValidationException::withMessages([
                    $key =>
                        'The Stripe payment reference is invalid.',
                ]);
            }

            $stored = $purchase->{$key};

            if (
                $stored !== null
                && $stored !== $value
            ) {
                throw ValidationException::withMessages([
                    $key =>
                        'The Stripe reference does not match the purchase.',
                ]);
            }
        }

        if (
            $purchase->stripe_checkout_session_id === null
            || $purchase->stripe_checkout_session_id
                !== $evidence['stripe_checkout_session_id']
        ) {
            throw ValidationException::withMessages([
                'checkout_session' =>
                    'The purchase has no matching recorded checkout session.',
            ]);
        }

        if (
            !array_key_exists('fee_minor', $evidence)
        ) {
            throw ValidationException::withMessages([
                'fee_minor' =>
                    'The processing fee evidence is missing.',
            ]);
        }

        $fee = $evidence['fee_minor'];

        if (
            $fee !== null
            && (
                !is_int($fee)
                || $fee < 0
                || $fee > $purchase->total_minor
            )
        ) {
            throw ValidationException::withMessages([
                'fee_minor' =>
                    'The verified processing fee is invalid.',
            ]);
        }

        if (
            $fee !== null
            && ($evidence['fee_reconciliation_required'] ?? null)
                !== false
        ) {
            throw ValidationException::withMessages([
                'fee_minor' =>
                    'The processing fee requires reconciliation.',
            ]);
        }
    }

    /*
    |--------------------------------------------------------------------------
    | Website Template Revenue Data
    |--------------------------------------------------------------------------
    */

    protected function buildWebsiteTemplateRevenueData(
        WebsiteTemplatePurchase $purchase,
        array $evidence,
        \Carbon\CarbonInterface $occurredAt
    ): array {
        $this->ensureWebsiteTemplatePaymentEvidence(
            $purchase,
            $evidence
        );

        return [
            'store_id' =>
                $purchase->store_id,

            'created_by' =>
                null,

            'idempotency_key' =>
                $this->getWebsiteTemplateTransactionKey(
                    $purchase,
                    self::WEBSITE_TEMPLATE_REVENUE_TYPE
                ),

            'type' =>
                self::WEBSITE_TEMPLATE_REVENUE_TYPE,

            'direction' =>
                'credit',

            'amount_minor' =>
                $evidence['amount_paid_minor'],

            'currency' =>
                $purchase->currency,

            'status' =>
                'completed',

            'source_type' =>
                self::WEBSITE_TEMPLATE_SOURCE,

            'source_id' =>
                $purchase->id,

            'provider' =>
                'stripe',

            'provider_reference' =>
                $evidence['stripe_payment_intent_id'],

            'livemode' =>
                false,

            'description' =>
                'IVISION website template purchase: '
                    . $purchase->reference,

            'metadata' => [
                'purchase_reference' =>
                    $purchase->reference,

                'website_template_id' =>
                    $purchase->website_template_id,

                'website_template_version_id' =>
                    $purchase->website_template_version_id,

                'website_template_price_id' =>
                    $purchase->website_template_price_id,

                'platform_invoice_id' =>
                    $purchase->platform_invoice_id,

                'stripe_checkout_session_id' =>
                    $evidence['stripe_checkout_session_id'],

                'stripe_charge_id' =>
                    $evidence['stripe_charge_id'],

                'financial_owner' =>
                    'platform',

                'fee_reconciliation_required' =>
                    $evidence['fee_minor'] === null,
            ],

            'occurred_at' =>
                $occurredAt,
        ];
    }

    /*
    |--------------------------------------------------------------------------
    | Website Template Processing Fee Data
    |--------------------------------------------------------------------------
    |
    | An unknown fee must not be recorded as zero.
    |
    | Zero-value fees do not require a debit transaction.
    |
    */

    protected function buildWebsiteTemplateFeeData(
        WebsiteTemplatePurchase $purchase,
        array $evidence,
        \Carbon\CarbonInterface $occurredAt
    ): ?array {
        $this->ensureWebsiteTemplatePaymentEvidence(
            $purchase,
            $evidence
        );

        $fee = $evidence['fee_minor'];

        if ($fee === null || $fee === 0) {
            return null;
        }

        return [
            'store_id' =>
                $purchase->store_id,

            'created_by' =>
                null,

            'idempotency_key' =>
                $this->getWebsiteTemplateTransactionKey(
                    $purchase,
                    self::WEBSITE_TEMPLATE_FEE_TYPE
                ),

            'type' =>
                self::WEBSITE_TEMPLATE_FEE_TYPE,

            'direction' =>
                'debit',

            'amount_minor' =>
                $fee,

            'currency' =>
                $purchase->currency,

            'status' =>
                'completed',

            'source_type' =>
                self::WEBSITE_TEMPLATE_SOURCE,

            'source_id' =>
                $purchase->id,

            'provider' =>
                'stripe',

            'provider_reference' =>
                $evidence['stripe_charge_id'],

            'livemode' =>
                false,

            'description' =>
                'Stripe processing fee for IVISION template purchase: '
                    . $purchase->reference,

            'metadata' => [
                'purchase_reference' =>
                    $purchase->reference,

                'website_template_id' =>
                    $purchase->website_template_id,

                'platform_invoice_id' =>
                    $purchase->platform_invoice_id,

                'stripe_payment_intent_id' =>
                    $evidence['stripe_payment_intent_id'],

                'financial_owner' =>
                    'platform',
            ],

            'occurred_at' =>
                $occurredAt,
        ];
    }

    /*
    |--------------------------------------------------------------------------
    | Website Template Transaction Association Validation
    |--------------------------------------------------------------------------
    */

    protected function ensureWebsiteTemplateTransactionAssociation(
        WebsiteTemplatePurchase $purchase,
        PlatformTransaction $transaction
    ): void {
        $expectedType = $transaction->type;

        if (
            !in_array(
                $expectedType,
                [
                    self::WEBSITE_TEMPLATE_REVENUE_TYPE,
                    self::WEBSITE_TEMPLATE_FEE_TYPE,
                ],
                true
            )
        ) {
            throw ValidationException::withMessages([
                'transaction' =>
                    'Unexpected website template transaction type.',
            ]);
        }

        $expectedDirection =
            $expectedType === self::WEBSITE_TEMPLATE_REVENUE_TYPE
                ? 'credit'
                : 'debit';

        if (
            $transaction->source_type
                !== self::WEBSITE_TEMPLATE_SOURCE
            || (int) $transaction->source_id
                !== (int) $purchase->id
            || (int) $transaction->store_id
                !== (int) $purchase->store_id
            || $transaction->currency
                !== $purchase->currency
            || $transaction->livemode
                !== $purchase->livemode
            || $transaction->provider !== 'stripe'
            || $transaction->direction !== $expectedDirection
            || $transaction->status !== 'completed'
            || $transaction->idempotency_key
                !== $this->getWebsiteTemplateTransactionKey(
                    $purchase,
                    $expectedType
                )
        ) {
            throw ValidationException::withMessages([
                'transaction' =>
                    'The financial transaction does not match the purchase.',
            ]);
        }

        if (
            $expectedType === self::WEBSITE_TEMPLATE_REVENUE_TYPE
            && (
                $transaction->amount_minor
                    !== $purchase->total_minor
                || $purchase->stripe_payment_intent_id === null
                || $transaction->provider_reference
                    !== $purchase->stripe_payment_intent_id
            )
        ) {
            throw ValidationException::withMessages([
                'revenue' =>
                    'The recorded revenue does not match the purchase payment.',
            ]);
        }

        if (
            $expectedType === self::WEBSITE_TEMPLATE_FEE_TYPE
            && (
                $transaction->amount_minor <= 0
                || $transaction->amount_minor
                    > $purchase->total_minor
                || $purchase->stripe_charge_id === null
                || $transaction->provider_reference
                    !== $purchase->stripe_charge_id
            )
        ) {
            throw ValidationException::withMessages([
                'processing_fee' =>
                    'The recorded processing fee is inconsistent.',
            ]);
        }
    }

    /*
    |--------------------------------------------------------------------------
    | Administrative Transaction Reconciliation Report
    |--------------------------------------------------------------------------
    |
    | Read-only inspection of existing financial records.
    |
    | This method does not independently verify Stripe
    | payments or mark transactions as reconciled.
    |
    */

    public function getWebsiteTemplateTransactionReport(
        int $purchaseId,
        User $administrator
    ): array {
        Gate::forUser($administrator)
            ->authorize(
                self::WEBSITE_TEMPLATE_RECONCILE_PERMISSION
            );

        $purchase = WebsiteTemplatePurchase::query()
            ->where('livemode', false)
            ->findOrFail($purchaseId);

        $this->ensureWebsiteTemplateTransactionIntegrity(
            $purchase
        );

        $transactions = PlatformTransaction::query()
            ->where(
                'source_type',
                self::WEBSITE_TEMPLATE_SOURCE
            )
            ->where(
                'source_id',
                $purchase->id
            )
            ->get();

        $errors = [];

        foreach ($transactions as $transaction) {
            try {
                $this->ensureWebsiteTemplateTransactionAssociation(
                    $purchase,
                    $transaction
                );

            } catch (ValidationException $exception) {
                $errors[] = [
                    'transaction_id' =>
                        $transaction->id,

                    'errors' =>
                        $exception->errors(),
                ];
            }
        }

        $revenue = $transactions
            ->where('type', self::WEBSITE_TEMPLATE_REVENUE_TYPE);

        $fees = $transactions
            ->where('type', self::WEBSITE_TEMPLATE_FEE_TYPE);

        if ($revenue->count() > 1) {
            $errors[] = [
                'revenue' =>
                    'Duplicate revenue transactions detected.',
            ];
        }

        if ($fees->count() > 1) {
            $errors[] = [
                'processing_fee' =>
                    'Duplicate processing fee transactions detected.',
            ];
        }

        $paid =
            $purchase->status
                === WebsiteTemplatePurchase::STATUS_PAID
            && $purchase->amount_paid_minor
                === $purchase->total_minor;

        if ($paid && $revenue->count() !== 1) {
            $errors[] = [
                'revenue' =>
                    'The paid purchase requires exactly one revenue transaction.',
            ];
        }

        if (!$paid && $transactions->isNotEmpty()) {
            $errors[] = [
                'purchase' =>
                    'An unsettled purchase contains financial transactions.',
            ];
        }

        if (
            $paid
            && $purchase->fee_minor > 0
            && (
                $fees->count() !== 1
                || (int) $fees->sum('amount_minor')
                    !== $purchase->fee_minor
            )
        ) {
            $errors[] = [
                'processing_fee' =>
                    'The recorded processing fee does not match the purchase.',
            ];
        }

        if (
            $purchase->fee_minor === 0
            && $fees->isNotEmpty()
        ) {
            $errors[] = [
                'processing_fee' =>
                    'The purchase and fee transaction require reconciliation.',
            ];
        }

        $gross = (int) $revenue->sum('amount_minor');
        $recordedFees = (int) $fees->sum('amount_minor');

        return [
            'purchase_id' =>
                $purchase->id,

            'purchase_reference' =>
                $purchase->reference,

            'store_id' =>
                $purchase->store_id,

            'purchase_status' =>
                $purchase->status,

            'currency' =>
                $purchase->currency,

            'expected_payment_minor' =>
                $purchase->total_minor,

            'recorded_revenue_minor' =>
                $gross,

            'recorded_processing_fees_minor' =>
                $recordedFees,

            'recorded_net_minor' =>
                $gross - $recordedFees,

            'revenue_transaction_count' =>
                $revenue->count(),

            'fee_transaction_count' =>
                $fees->count(),

            'transaction_count' =>
                $transactions->count(),

            'local_purchase_paid' =>
                $paid,

            'local_consistency_checks_passed' =>
                empty($errors),

            'stripe_payment_independently_verified' =>
                false,

            'fee_verification_complete' =>
                false,

            'financial_reconciliation_complete' =>
                false,

            'settlement_authorised' =>
                false,

            'financial_records_modified' =>
                false,

            'errors' =>
                $errors,

            'livemode' =>
                false,
        ];
    }

    /*
    |--------------------------------------------------------------------------
    | Website Template Financial Settlement Safety Gate
    |--------------------------------------------------------------------------
    */

    public function isWebsiteTemplateTransactionSettlementEnabled(): bool
    {
        return false;
    }

    /*
    |--------------------------------------------------------------------------
    | Website Template Transaction Integration Readiness
    |--------------------------------------------------------------------------
    */

    public function getWebsiteTemplateTransactionReadiness(): array
    {
        return [
            'service' =>
                self::class,

            'source_type' =>
                self::WEBSITE_TEMPLATE_SOURCE,

            'revenue_type' =>
                self::WEBSITE_TEMPLATE_REVENUE_TYPE,

            'processing_fee_type' =>
                self::WEBSITE_TEMPLATE_FEE_TYPE,

            'purchase_integrity_validation_implemented' =>
                true,

            'payment_evidence_structure_validation_implemented' =>
                true,

            'revenue_data_preparation_implemented' =>
                true,

            'processing_fee_data_preparation_implemented' =>
                true,

            'deterministic_idempotency_keys_implemented' =>
                true,

            'transaction_association_validation_implemented' =>
                true,

            'administrative_transaction_reporting_implemented' =>
                true,

            'test_mode_isolation_implemented' =>
                true,

            'existing_transaction_recording_service_reused' =>
                true,

            'independent_stripe_verification_connected' =>
                false,

            'verified_fee_reconciliation_complete' =>
                false,

            'atomic_revenue_recording_complete' =>
                false,

            'invoice_settlement_complete' =>
                false,

            'licence_issuance_complete' =>
                false,

            'refund_integration_complete' =>
                false,

            'financial_audit_integration_complete' =>
                false,

            'automated_integration_tests_passed' =>
                false,

            'settlement_enabled' =>
                $this->isWebsiteTemplateTransactionSettlementEnabled(),

            'live_payments_enabled' =>
                false,

            'production_ready' =>
                false,
        ];
    }



    /*
    |--------------------------------------------------------------------------
    | Website Template Settlement Transaction Requirement
    |--------------------------------------------------------------------------
    */

    protected function ensureWebsiteTemplateFinancialTransaction(): void
    {
        if (DB::transactionLevel() < 1) {
            throw new \LogicException(
                'Website template financial recording requires an active database transaction.'
            );
        }
    }

    /*
    |--------------------------------------------------------------------------
    | Website Template Settlement Purchase Validation
    |--------------------------------------------------------------------------
    */

    protected function ensureWebsiteTemplateSettlementPurchase(
        WebsiteTemplatePurchase $purchase,
        array $evidence
    ): void {
        $this->ensureWebsiteTemplatePaymentEvidence(
            $purchase,
            $evidence
        );

        if (
            $purchase->status
                !== WebsiteTemplatePurchase::STATUS_PAID
            || $purchase->amount_paid_minor
                !== $purchase->total_minor
            || $purchase->paid_at === null
            || $purchase->platform_invoice_id === null
            || $purchase->stripe_payment_intent_id
                !== $evidence['stripe_payment_intent_id']
            || $purchase->stripe_charge_id
                !== $evidence['stripe_charge_id']
        ) {
            throw ValidationException::withMessages([
                'purchase' =>
                    'The purchase must contain consistent settled payment information.',
            ]);
        }

        if (
            $evidence['fee_minor'] === null
            && (
                ($evidence['fee_reconciliation_required'] ?? null)
                    !== true
                || $purchase->fee_minor !== 0
            )
        ) {
            throw ValidationException::withMessages([
                'processing_fee' =>
                    'An unknown processing fee must remain pending reconciliation.',
            ]);
        }

        if (
            $evidence['fee_minor'] !== null
            && $purchase->fee_minor
                !== $evidence['fee_minor']
        ) {
            throw ValidationException::withMessages([
                'processing_fee' =>
                    'The recorded purchase fee does not match the verified Stripe fee.',
            ]);
        }
    }

    /*
    |--------------------------------------------------------------------------
    | Website Template Settled Invoice Validation
    |--------------------------------------------------------------------------
    */

    protected function ensureWebsiteTemplateFinancialInvoice(
        WebsiteTemplatePurchase $purchase
    ): void {
        $invoice = \App\Models\PlatformInvoice::query()
            ->lockForUpdate()
            ->findOrFail(
                $purchase->platform_invoice_id
            );

        if (
            (int) $invoice->store_id
                !== (int) $purchase->store_id
            || $invoice->store_subscription_id !== null
            || $invoice->stripe_invoice_id !== null
            || $invoice->type !== 'service'
            || $invoice->status !== 'paid'
            || $invoice->currency !== $purchase->currency
            || $invoice->livemode !== false
            || $invoice->subtotal_minor
                !== $purchase->subtotal_minor
            || $invoice->discount_minor
                !== $purchase->discount_minor
            || $invoice->tax_minor
                !== $purchase->tax_minor
            || $invoice->total_minor
                !== $purchase->total_minor
            || $invoice->amount_paid_minor
                !== $purchase->total_minor
            || $invoice->amount_due_minor !== 0
            || $invoice->issued_at === null
            || $invoice->paid_at === null
            || $invoice->voided_at !== null
            || $invoice->paid_at->getTimestamp()
                !== $purchase->paid_at->getTimestamp()
        ) {
            throw ValidationException::withMessages([
                'invoice' =>
                    'A consistent settled standalone invoice is required before financial recording.',
            ]);
        }

        if (
            $invoice->payments()->exists()
            || $invoice->creditNotes()->exists()
        ) {
            throw ValidationException::withMessages([
                'invoice' =>
                    'The invoice contains conflicting financial records.',
            ]);
        }

        $sharedInvoice = WebsiteTemplatePurchase::query()
            ->where(
                'platform_invoice_id',
                $invoice->id
            )
            ->where(
                'id',
                '!=',
                $purchase->id
            )
            ->exists();

        if ($sharedInvoice) {
            throw ValidationException::withMessages([
                'invoice' =>
                    'The invoice is associated with another purchase.',
            ]);
        }
    }

    /*
    |--------------------------------------------------------------------------
    | Stripe Payment Reference Conflict Detection
    |--------------------------------------------------------------------------
    |
    | These checks supplement existing database uniqueness
    | constraints. They are not a replacement for them.
    |
    */

    protected function ensureWebsiteTemplatePaymentReferencesUnique(
        WebsiteTemplatePurchase $purchase,
        array $evidence
    ): void {
        $conflictingPurchase = WebsiteTemplatePurchase::query()
            ->where(
                'id',
                '!=',
                $purchase->id
            )
            ->where(function ($query) use ($evidence) {
                $query->where(
                    'stripe_checkout_session_id',
                    $evidence['stripe_checkout_session_id']
                )->orWhere(
                    'stripe_payment_intent_id',
                    $evidence['stripe_payment_intent_id']
                )->orWhere(
                    'stripe_charge_id',
                    $evidence['stripe_charge_id']
                );
            })
            ->exists();

        if ($conflictingPurchase) {
            throw ValidationException::withMessages([
                'payment' =>
                    'The Stripe payment is associated with another website template purchase.',
            ]);
        }

        $conflictingTransaction = PlatformTransaction::query()
            ->where('provider', 'stripe')
            ->whereIn('provider_reference', [
                $evidence['stripe_payment_intent_id'],
                $evidence['stripe_charge_id'],
            ])
            ->where(function ($query) use ($purchase) {
                $query->whereNull('source_type')
                    ->orWhereNull('source_id')
                    ->orWhere(
                        'source_type',
                        '!=',
                        self::WEBSITE_TEMPLATE_SOURCE
                    )
                    ->orWhere(
                        'source_id',
                        '!=',
                        $purchase->id
                    );
            })
            ->exists();

        if ($conflictingTransaction) {
            throw ValidationException::withMessages([
                'transaction' =>
                    'The Stripe payment reference is already associated with another financial source.',
            ]);
        }
    }

    /*
    |--------------------------------------------------------------------------
    | Existing Website Template Financial Records
    |--------------------------------------------------------------------------
    */

    protected function getLockedWebsiteTemplateTransactions(
        WebsiteTemplatePurchase $purchase
    ): \Illuminate\Support\Collection {
        $transactions = PlatformTransaction::query()
            ->where(
                'source_type',
                self::WEBSITE_TEMPLATE_SOURCE
            )
            ->where(
                'source_id',
                $purchase->id
            )
            ->orderBy('id')
            ->lockForUpdate()
            ->get();

        foreach ($transactions as $transaction) {
            $this->ensureWebsiteTemplateTransactionAssociation(
                $purchase,
                $transaction
            );
        }

        $revenue = $transactions->where(
            'type',
            self::WEBSITE_TEMPLATE_REVENUE_TYPE
        );

        $fees = $transactions->where(
            'type',
            self::WEBSITE_TEMPLATE_FEE_TYPE
        );

        if (
            $revenue->count() > 1
            || $fees->count() > 1
        ) {
            throw ValidationException::withMessages([
                'transaction' =>
                    'Duplicate financial records require manual reconciliation.',
            ]);
        }

        return $transactions;
    }

    /*
    |--------------------------------------------------------------------------
    | Recorded Transaction Verification
    |--------------------------------------------------------------------------
    */

    protected function ensureRecordedWebsiteTemplateTransaction(
        WebsiteTemplatePurchase $purchase,
        PlatformTransaction $transaction,
        array $expected
    ): void {
        $this->ensureWebsiteTemplateTransactionAssociation(
            $purchase,
            $transaction
        );

        if (
            $transaction->type !== $expected['type']
            || $transaction->direction !== $expected['direction']
            || $transaction->amount_minor
                !== $expected['amount_minor']
            || $transaction->provider_reference
                !== $expected['provider_reference']
            || $transaction->occurred_at === null
            || $transaction->occurred_at->getTimestamp()
                !== $expected['occurred_at']->getTimestamp()
        ) {
            throw ValidationException::withMessages([
                'transaction' =>
                    'The recorded transaction does not match the expected settlement data.',
            ]);
        }

        $metadata = $transaction->metadata ?? [];

        foreach ($expected['metadata'] as $key => $value) {
            if (
                !array_key_exists($key, $metadata)
                || $metadata[$key] !== $value
            ) {
                throw ValidationException::withMessages([
                    'metadata' =>
                        'The financial transaction metadata requires reconciliation.',
                ]);
            }
        }
    }

    /*
    |--------------------------------------------------------------------------
    | Internal Website Template Financial Settlement
    |--------------------------------------------------------------------------
    |
    | Only the future trusted settlement orchestrator
    | may invoke this operation.
    |
    | Payment evidence must originate from independent
    | server-side Stripe verification.
    |
    | Never expose this method directly to frontend input.
    |
    */

    protected function recordWebsiteTemplateSettlement(
        int $purchaseId,
        array $evidence,
        \Carbon\CarbonInterface $occurredAt
    ): array {
        if (
            !$this->isWebsiteTemplateTransactionSettlementEnabled()
        ) {
            throw ValidationException::withMessages([
                'settlement' =>
                    'Website template financial settlement is not enabled.',
            ]);
        }

        $this->ensureWebsiteTemplateFinancialTransaction();

        /*
        |--------------------------------------------------------------------------
        | Consistent Parent Lock Ordering
        |--------------------------------------------------------------------------
        */

        $existing = WebsiteTemplatePurchase::query()
            ->findOrFail($purchaseId);

        \App\Models\WebsiteTemplate::query()
            ->lockForUpdate()
            ->findOrFail(
                $existing->website_template_id
            );

        \App\Models\Store::query()
            ->lockForUpdate()
            ->findOrFail(
                $existing->store_id
            );

        $purchase = WebsiteTemplatePurchase::query()
            ->lockForUpdate()
            ->findOrFail($purchaseId);

        if (
            $purchase->store_id !== $existing->store_id
            || $purchase->website_template_id
                !== $existing->website_template_id
        ) {
            throw ValidationException::withMessages([
                'purchase' =>
                    'The purchase association has changed.',
            ]);
        }

        $this->ensureWebsiteTemplateSettlementPurchase(
            $purchase,
            $evidence
        );

        $this->ensureWebsiteTemplateFinancialInvoice(
            $purchase
        );

        $this->ensureWebsiteTemplatePaymentReferencesUnique(
            $purchase,
            $evidence
        );

        /*
        |--------------------------------------------------------------------------
        | Payment Timestamp Validation
        |--------------------------------------------------------------------------
        */

        if (
            $occurredAt->gt(now())
            || $purchase->created_at === null
            || $occurredAt->lt($purchase->created_at)
            || $purchase->paid_at->getTimestamp()
                !== $occurredAt->getTimestamp()
        ) {
            throw ValidationException::withMessages([
                'occurred_at' =>
                    'The financial transaction timestamp does not match the purchase payment.',
            ]);
        }

        /*
        |--------------------------------------------------------------------------
        | Existing Transaction Inspection
        |--------------------------------------------------------------------------
        */

        $transactions =
            $this->getLockedWebsiteTemplateTransactions(
                $purchase
            );

        $existingRevenue = $transactions->firstWhere(
            'type',
            self::WEBSITE_TEMPLATE_REVENUE_TYPE
        );

        $existingFee = $transactions->firstWhere(
            'type',
            self::WEBSITE_TEMPLATE_FEE_TYPE
        );

        /*
        |--------------------------------------------------------------------------
        | Prepare Financial Records
        |--------------------------------------------------------------------------
        */

        $revenueData =
            $this->buildWebsiteTemplateRevenueData(
                $purchase,
                $evidence,
                $occurredAt
            );

        $feeData =
            $this->buildWebsiteTemplateFeeData(
                $purchase,
                $evidence,
                $occurredAt
            );

        if (
            $existingFee !== null
            && $feeData === null
        ) {
            throw ValidationException::withMessages([
                'processing_fee' =>
                    'An existing processing fee conflicts with the current payment evidence.',
            ]);
        }

        if (
            $existingFee !== null
            && $existingRevenue === null
        ) {
            throw ValidationException::withMessages([
                'transaction' =>
                    'A processing fee exists without its associated revenue record.',
            ]);
        }

        /*
        |--------------------------------------------------------------------------
        | Record Gross Platform Revenue
        |--------------------------------------------------------------------------
        */

        $revenue = $existingRevenue
            ?? $this->record($revenueData);

        $this->ensureRecordedWebsiteTemplateTransaction(
            $purchase,
            $revenue,
            $revenueData
        );

        /*
        |--------------------------------------------------------------------------
        | Record Verified Stripe Processing Fee
        |--------------------------------------------------------------------------
        */

        $fee = null;

        if ($feeData !== null) {
            $fee = $existingFee
                ?? $this->record($feeData);

            $this->ensureRecordedWebsiteTemplateTransaction(
                $purchase,
                $fee,
                $feeData
            );
        }

        /*
        |--------------------------------------------------------------------------
        | Final Financial Consistency Verification
        |--------------------------------------------------------------------------
        */

        $finalTransactions =
            $this->getLockedWebsiteTemplateTransactions(
                $purchase
            );

        $expectedCount =
            $feeData !== null ? 2 : 1;

        if (
            $finalTransactions->count()
                !== $expectedCount
        ) {
            throw ValidationException::withMessages([
                'transaction' =>
                    'The final financial transaction count is inconsistent.',
            ]);
        }

        $feeKnown =
            $evidence['fee_minor'] !== null;

        /*
        |--------------------------------------------------------------------------
        | Internal Settlement Result
        |--------------------------------------------------------------------------
        */

        return [
            'purchase_id' =>
                $purchase->id,

            'purchase_reference' =>
                $purchase->reference,

            'store_id' =>
                $purchase->store_id,

            'platform_invoice_id' =>
                $purchase->platform_invoice_id,

            'revenue_transaction_id' =>
                $revenue->id,

            'processing_fee_transaction_id' =>
                $fee?->id,

            'currency' =>
                $purchase->currency,

            'gross_revenue_minor' =>
                $revenue->amount_minor,

            'processing_fee_minor' =>
                $feeKnown
                    ? $evidence['fee_minor']
                    : null,

            'net_revenue_minor' =>
                $feeKnown
                    ? $revenue->amount_minor
                        - $evidence['fee_minor']
                    : null,

            'fee_reconciliation_required' =>
                !$feeKnown,

            'existing_revenue_reused' =>
                $existingRevenue !== null,

            'existing_fee_reused' =>
                $existingFee !== null,

            'financial_owner' =>
                'platform',

            'livemode' =>
                false,

            'local_financial_recording_complete' =>
                true,

            'financial_reconciliation_complete' =>
                false,

            'outer_transaction_commit_pending' =>
                true,
        ];
    }

    /*
    |--------------------------------------------------------------------------
    | Website Template Financial Recording Status
    |--------------------------------------------------------------------------
    */

    public function getWebsiteTemplateFinancialRecordingStatus(): array
    {
        return [
            'service' =>
                self::class,

            'source_type' =>
                self::WEBSITE_TEMPLATE_SOURCE,

            'revenue_type' =>
                self::WEBSITE_TEMPLATE_REVENUE_TYPE,

            'processing_fee_type' =>
                self::WEBSITE_TEMPLATE_FEE_TYPE,

            'internal_financial_recording_method_implemented' =>
                true,

            'existing_record_method_reused' =>
                true,

            'database_transaction_required' =>
                true,

            'settled_purchase_validation_implemented' =>
                true,

            'settled_invoice_validation_implemented' =>
                true,

            'payment_reference_conflict_detection_implemented' =>
                true,

            'existing_transaction_validation_implemented' =>
                true,

            'deterministic_idempotency_keys_implemented' =>
                true,

            'verified_fee_recording_implemented' =>
                true,

            'unknown_fee_handling_implemented' =>
                true,

            'net_revenue_calculation_implemented' =>
                true,

            'trusted_settlement_orchestrator_connected' =>
                false,

            'independent_stripe_verification_connected' =>
                false,

            'database_uniqueness_review_complete' =>
                false,

            'financial_audit_integration_complete' =>
                false,

            'financial_reconciliation_complete' =>
                false,

            'refund_integration_complete' =>
                false,

            'automated_integration_tests_passed' =>
                false,

            'settlement_enabled' =>
                $this->isWebsiteTemplateTransactionSettlementEnabled(),

            'live_payments_enabled' =>
                false,

            'production_ready' =>
                false,
        ];
    }



    /*
    |--------------------------------------------------------------------------
    | IVISION Financial Settlement Context Validation
    |--------------------------------------------------------------------------
    |
    | The settlement context represents the original purchase
    | and server-side payment evidence.
    |
    | The context is not an independent payment authorisation
    | mechanism.
    |
    */

    protected function ensureFinancialSettlementContext(
        WebsiteTemplateSettlementContext $context
    ): void {
        if (
            $context->purchaseId <= 0
            || $context->storeId <= 0
            || $context->templateId <= 0
            || $context->versionId <= 0
            || $context->priceId <= 0
            || $context->livemode !== false
            || $context->currency !== 'gbp'
            || $context->totalMinor <= 0
            || $context->taxMinor !== 0
            || $context->amountPaidMinor()
                !== $context->totalMinor
        ) {
            throw ValidationException::withMessages([
                'settlement' =>
                    'The financial settlement context is invalid.',
            ]);
        }

        if (
            config(
                'website_templates.livemode',
                false
            ) !== false
        ) {
            throw new \LogicException(
                'Website template financial settlement requires test mode.'
            );
        }

        $context->ensureActiveTransaction();

        $this->ensureWebsiteTemplateFinancialTransaction();

        /*
        |--------------------------------------------------------------------------
        | Database Connection Consistency
        |--------------------------------------------------------------------------
        */

        $connection = DB::connection()->getName();

        $models = [
            new WebsiteTemplatePurchase(),
            new PlatformTransaction(),
            new \App\Models\WebsiteTemplate(),
            new \App\Models\Store(),
            new \App\Models\PlatformInvoice(),
            new \App\Models\PlatformInvoiceItem(),
        ];

        foreach ($models as $model) {
            if (
                $model->getConnection()->getName()
                    !== $connection
            ) {
                throw new \LogicException(
                    'Financial settlement models must share the same database connection.'
                );
            }
        }

        /*
        |--------------------------------------------------------------------------
        | Processing Fee Consistency
        |--------------------------------------------------------------------------
        */

        $fee = $context->feeMinor();

        if ($fee === null) {
            if (!$context->requiresFeeReconciliation()) {
                throw ValidationException::withMessages([
                    'fee_minor' =>
                        'Unknown processing fees require reconciliation.',
                ]);
            }

            return;
        }

        if (
            $fee < 0
            || $fee > $context->totalMinor
            || $context->requiresFeeReconciliation()
        ) {
            throw ValidationException::withMessages([
                'fee_minor' =>
                    'The verified processing fee is inconsistent.',
            ]);
        }
    }

    /*
    |--------------------------------------------------------------------------
    | Lock Original Financial Settlement Purchase
    |--------------------------------------------------------------------------
    |
    | Preserve the common settlement lock ordering:
    |
    | 1. Website template.
    | 2. Purchasing business.
    | 3. Original purchase.
    | 4. Platform invoice.
    | 5. Financial transaction records.
    |
    */

    protected function lockFinancialSettlementPurchase(
        WebsiteTemplateSettlementContext $context
    ): WebsiteTemplatePurchase {
        $this->ensureFinancialSettlementContext(
            $context
        );

        $template = \App\Models\WebsiteTemplate::query()
            ->lockForUpdate()
            ->findOrFail(
                $context->templateId
            );

        $store = \App\Models\Store::query()
            ->lockForUpdate()
            ->findOrFail(
                $context->storeId
            );

        $purchase = WebsiteTemplatePurchase::query()
            ->lockForUpdate()
            ->findOrFail(
                $context->purchaseId
            );

        if (
            (int) $purchase->website_template_id
                !== (int) $template->id

            || (int) $purchase->store_id
                !== (int) $store->id
        ) {
            throw ValidationException::withMessages([
                'purchase' =>
                    'The financial settlement purchase association has changed.',
            ]);
        }

        /*
        |--------------------------------------------------------------------------
        | Revalidate Original Purchase Context
        |--------------------------------------------------------------------------
        */

        $context->assertMatchesPurchase(
            $purchase
        );

        $this->ensureWebsiteTemplateSettlementPurchase(
            $purchase,
            $context->paymentEvidence()
        );

        /*
        |--------------------------------------------------------------------------
        | Require Fully Settled Purchase
        |--------------------------------------------------------------------------
        */

        if (
            $purchase->status
                !== WebsiteTemplatePurchase::STATUS_PAID

            || !$purchase->isFullyPaid()

            || $purchase->amount_paid_minor
                !== $context->amountPaidMinor()

            || $purchase->paid_at === null

            || $purchase->paid_at->getTimestamp()
                !== $context->settlementAt->getTimestamp()

            || $purchase->platform_invoice_id === null

            || $purchase->hasRefunds()
        ) {
            throw ValidationException::withMessages([
                'purchase' =>
                    'Financial recording requires a consistent fully settled purchase.',
            ]);
        }

        /*
        |--------------------------------------------------------------------------
        | Require Associated Paid Platform Invoice
        |--------------------------------------------------------------------------
        */

        $this->ensureWebsiteTemplateFinancialInvoice(
            $purchase
        );

        /*
        |--------------------------------------------------------------------------
        | Prevent Conflicting Payment References
        |--------------------------------------------------------------------------
        */

        $this->ensureWebsiteTemplatePaymentReferencesUnique(
            $purchase,
            $context->paymentEvidence()
        );

        return $purchase;
    }

    /*
    |--------------------------------------------------------------------------
    | Financial Settlement Result Validation
    |--------------------------------------------------------------------------
    */

    protected function ensureFinancialSettlementResult(
        WebsiteTemplateSettlementContext $context,
        WebsiteTemplatePurchase $purchase,
        array $result
    ): void {
        $required = [
            'purchase_id',
            'purchase_reference',
            'store_id',
            'platform_invoice_id',
            'revenue_transaction_id',
            'processing_fee_transaction_id',
            'currency',
            'gross_revenue_minor',
            'processing_fee_minor',
            'net_revenue_minor',
            'fee_reconciliation_required',
            'financial_owner',
            'livemode',
            'local_financial_recording_complete',
            'outer_transaction_commit_pending',
        ];

        foreach ($required as $key) {
            if (!array_key_exists($key, $result)) {
                throw ValidationException::withMessages([
                    'settlement' =>
                        'Missing financial settlement result field: ' . $key,
                ]);
            }
        }

        if (
            (int) $result['purchase_id']
                !== $context->purchaseId

            || $result['purchase_reference']
                !== $context->purchaseReference

            || (int) $result['store_id']
                !== $context->storeId

            || (int) $result['platform_invoice_id']
                !== (int) $purchase->platform_invoice_id

            || $result['currency']
                !== $context->currency

            || $result['gross_revenue_minor']
                !== $context->totalMinor

            || $result['processing_fee_minor']
                !== $context->feeMinor()

            || $result['net_revenue_minor']
                !== $context->netRevenueMinor()

            || $result['fee_reconciliation_required']
                !== $context->requiresFeeReconciliation()

            || $result['financial_owner'] !== 'platform'

            || $result['livemode'] !== false

            || $result['local_financial_recording_complete']
                !== true

            || $result['outer_transaction_commit_pending']
                !== true
        ) {
            throw ValidationException::withMessages([
                'settlement' =>
                    'The financial settlement result is inconsistent.',
            ]);
        }

        /*
        |--------------------------------------------------------------------------
        | Validate Revenue Transaction Identifier
        |--------------------------------------------------------------------------
        */

        if (
            !is_int($result['revenue_transaction_id'])
            || $result['revenue_transaction_id'] <= 0
        ) {
            throw ValidationException::withMessages([
                'revenue' =>
                    'A valid platform revenue transaction is required.',
            ]);
        }

        /*
        |--------------------------------------------------------------------------
        | Validate Processing Fee Transaction Identifier
        |--------------------------------------------------------------------------
        */

        $fee = $context->feeMinor();

        if ($fee !== null && $fee > 0) {
            if (
                !is_int(
                    $result['processing_fee_transaction_id']
                )

                || $result['processing_fee_transaction_id'] <= 0

                || $result['processing_fee_transaction_id']
                    === $result['revenue_transaction_id']
            ) {
                throw ValidationException::withMessages([
                    'processing_fee' =>
                        'A valid processing fee transaction is required.',
                ]);
            }
        } elseif (
            $result['processing_fee_transaction_id'] !== null
        ) {
            throw ValidationException::withMessages([
                'processing_fee' =>
                    'An unexpected processing fee transaction was recorded.',
            ]);
        }
    }

    /*
    |--------------------------------------------------------------------------
    | Final Financial Record Verification
    |--------------------------------------------------------------------------
    */

    protected function ensureFinalContextFinancialRecords(
        WebsiteTemplateSettlementContext $context,
        WebsiteTemplatePurchase $purchase,
        array $result
    ): void {
        $transactions =
            $this->getLockedWebsiteTemplateTransactions(
                $purchase
            );

        $revenueTransactions = $transactions->where(
            'type',
            self::WEBSITE_TEMPLATE_REVENUE_TYPE
        );

        $feeTransactions = $transactions->where(
            'type',
            self::WEBSITE_TEMPLATE_FEE_TYPE
        );

        $fee = $context->feeMinor();

        $expectedFeeCount =
            $fee !== null && $fee > 0
                ? 1
                : 0;

        if (
            $revenueTransactions->count() !== 1

            || $feeTransactions->count()
                !== $expectedFeeCount

            || $transactions->count()
                !== 1 + $expectedFeeCount
        ) {
            throw ValidationException::withMessages([
                'transactions' =>
                    'The final financial transaction count is inconsistent.',
            ]);
        }

        /*
        |--------------------------------------------------------------------------
        | Verify Final Platform Revenue
        |--------------------------------------------------------------------------
        */

        $revenue = $revenueTransactions->first();

        if (
            (int) $revenue->id
                !== (int) $result['revenue_transaction_id']
        ) {
            throw ValidationException::withMessages([
                'revenue' =>
                    'The recorded revenue identifier is inconsistent.',
            ]);
        }

        $revenueData =
            $this->buildWebsiteTemplateRevenueData(
                $purchase,
                $context->paymentEvidence(),
                $context->settlementAt
            );

        $this->ensureRecordedWebsiteTemplateTransaction(
            $purchase,
            $revenue,
            $revenueData
        );

        /*
        |--------------------------------------------------------------------------
        | Verify Final Stripe Processing Fee
        |--------------------------------------------------------------------------
        */

        if ($expectedFeeCount === 1) {
            $feeTransaction = $feeTransactions->first();

            if (
                (int) $feeTransaction->id
                    !== (int) $result['processing_fee_transaction_id']
            ) {
                throw ValidationException::withMessages([
                    'processing_fee' =>
                        'The recorded processing fee identifier is inconsistent.',
                ]);
            }

            $feeData =
                $this->buildWebsiteTemplateFeeData(
                    $purchase,
                    $context->paymentEvidence(),
                    $context->settlementAt
                );

            if ($feeData === null) {
                throw ValidationException::withMessages([
                    'processing_fee' =>
                        'The expected processing fee data is missing.',
                ]);
            }

            $this->ensureRecordedWebsiteTemplateTransaction(
                $purchase,
                $feeTransaction,
                $feeData
            );
        }
    }

    /*
    |--------------------------------------------------------------------------
    | Financial Settlement Interface Safety Gate
    |--------------------------------------------------------------------------
    |
    | Do not enable until trusted payment provenance,
    | atomic orchestration, audit logging and integration
    | testing are complete.
    |
    */

    public function isFinancialSettlementInterfaceEnabled(): bool
    {
        return false;
    }

    /*
    |--------------------------------------------------------------------------
    | Context-Based Financial Settlement Interface
    |--------------------------------------------------------------------------
    |
    | This interface is intended for the internal IVISION
    | website template settlement coordinator.
    |
    | Never expose it directly through an HTTP controller.
    |
    | The settlement context alone does not authorise
    | financial writes.
    |
    */

    public function recordFromVerifiedContext(
        WebsiteTemplateSettlementContext $context
    ): array {

        /*
        |--------------------------------------------------------------------------
        | Mandatory Trusted Financial Payment Provenance
        |--------------------------------------------------------------------------
        |
        | A settlement context must originate from independent
        | Stripe verification performed by the existing
        | WebsiteTemplatePurchaseService.
        |
        | Matching amounts and payment references alone
        | cannot authorise financial recording.
        |
        */

        $this->ensureTrustedFinancialSettlementContext(
            $context
        );

        if (
            !$this->isFinancialSettlementInterfaceEnabled()

            || !$this->isWebsiteTemplateTransactionSettlementEnabled()
        ) {
            throw ValidationException::withMessages([
                'settlement' =>
                    'The website template financial settlement interface is not enabled.',
            ]);
        }

        /*
        |--------------------------------------------------------------------------
        | Validate and Lock Original Purchase
        |--------------------------------------------------------------------------
        */

        $purchase =
            $this->lockFinancialSettlementPurchase(
                $context
            );

        /*
        |--------------------------------------------------------------------------
        | Revalidate Trusted Context After Purchase Locking
        |--------------------------------------------------------------------------
        */

        $this->ensureTrustedFinancialSettlementContext(
            $context
        );

        $context->assertMatchesPurchase(
            $purchase
        );


        /*
        |--------------------------------------------------------------------------
        | Reuse Existing Financial Recording Logic
        |--------------------------------------------------------------------------
        */

        $result = $this->recordWebsiteTemplateSettlement(
            $purchase->id,
            $context->paymentEvidence(),
            $context->settlementAt
        );

        /*
        |--------------------------------------------------------------------------
        | Revalidate Original Purchase
        |--------------------------------------------------------------------------
        */

        $purchase->refresh();

        $context->assertMatchesPurchase(
            $purchase
        );

        $this->ensureWebsiteTemplateSettlementPurchase(
            $purchase,
            $context->paymentEvidence()
        );

        $this->ensureWebsiteTemplateFinancialInvoice(
            $purchase
        );

        /*
        |--------------------------------------------------------------------------
        | Validate Financial Settlement Result
        |--------------------------------------------------------------------------
        */

        $this->ensureFinancialSettlementResult(
            $context,
            $purchase,
            $result
        );

        /*
        |--------------------------------------------------------------------------
        | Verify Persisted Financial Records
        |--------------------------------------------------------------------------
        */

        $this->ensureFinalContextFinancialRecords(
            $context,
            $purchase,
            $result
        );

        /*
        |--------------------------------------------------------------------------
        | Final Trusted Financial Context Validation
        |--------------------------------------------------------------------------
        |
        | The outer settlement transaction must roll back
        | if the trusted context becomes invalid before
        | financial recording completes.
        |
        */

        $this->ensureTrustedFinancialSettlementContext(
            $context
        );


        /*
        |--------------------------------------------------------------------------
        | Return Financial Settlement Result
        |--------------------------------------------------------------------------
        |
        | The outer coordinator remains responsible for
        | licence issuance, audit logging and committing
        | the database transaction.
        |
        */

        return array_merge(
            $result,
            [
                'settlement_key' =>
                    $context->settlementKey(),

                'settlement_schema_version' =>
                    WebsiteTemplateSettlementContext::SCHEMA_VERSION,

                'settlement_context_fingerprint' =>
                    $context->paymentFingerprint,

                'pricing_fingerprint' =>
                    $context->pricingFingerprint,

                'context_financial_validation_complete' =>
                    true,

                'financial_records_verified_locally' =>
                    true,

                'outer_transaction_commit_pending' =>
                    true,

                'financial_reconciliation_complete' =>
                    false,
            ]
        );
    }

    /*
    |--------------------------------------------------------------------------
    | Financial Settlement Interface Readiness
    |--------------------------------------------------------------------------
    */

    public function getFinancialSettlementInterfaceReadiness(): array
    {
        return [
            'service' =>
                self::class,

            'source_type' =>
                self::WEBSITE_TEMPLATE_SOURCE,

            'revenue_type' =>
                self::WEBSITE_TEMPLATE_REVENUE_TYPE,

            'processing_fee_type' =>
                self::WEBSITE_TEMPLATE_FEE_TYPE,

            'context_class_available' =>
                class_exists(
                    WebsiteTemplateSettlementContext::class
                ),

            'context_based_interface_implemented' =>
                true,

            'existing_financial_recording_method_reused' =>
                true,

            'existing_transaction_validation_preserved' =>
                true,

            'database_transaction_required' =>
                true,

            'database_connection_validation_implemented' =>
                true,

            'purchase_row_locking_implemented' =>
                true,

            'settled_purchase_validation_implemented' =>
                true,

            'paid_invoice_validation_implemented' =>
                true,

            'original_pricing_revalidation_implemented' =>
                true,

            'payment_reference_conflict_validation_implemented' =>
                true,

            'gross_revenue_validation_implemented' =>
                true,

            'processing_fee_validation_implemented' =>
                true,

            'net_revenue_validation_implemented' =>
                true,

            'unknown_fee_handling_implemented' =>
                true,

            'final_financial_record_validation_implemented' =>
                true,

            'existing_transaction_reuse_supported' =>
                true,

            'outer_transaction_commit_required' =>
                true,

            'platform_financial_ownership_preserved' =>
                true,

            'test_mode_restriction_implemented' =>
                true,

            'trusted_payment_provenance_enforced' =>
                false,

            'trusted_coordinator_execution_connected' =>
                false,

            'database_uniqueness_review_complete' =>
                false,

            'financial_audit_integration_complete' =>
                false,

            'fee_reconciliation_complete' =>
                false,

            'refund_integration_complete' =>
                false,

            'dispute_integration_complete' =>
                false,

            'automated_integration_tests_passed' =>
                false,

            'internal_financial_settlement_enabled' =>
                $this->isWebsiteTemplateTransactionSettlementEnabled(),

            'context_interface_enabled' =>
                $this->isFinancialSettlementInterfaceEnabled(),

            'live_payments_enabled' =>
                false,

            'production_ready' =>
                false,
        ];
    }



    /*
    |--------------------------------------------------------------------------
    | Trusted Financial Settlement Provenance
    |--------------------------------------------------------------------------
    |
    | Reuse the existing purchase service's private
    | trusted settlement context registry.
    |
    | Never create or register caller-supplied payment
    | evidence from within the financial transaction service.
    |
    */

    protected function ensureTrustedFinancialSettlementContext(
        WebsiteTemplateSettlementContext $context
    ): void {
        /*
        |--------------------------------------------------------------------------
        | Resolve Existing Purchase Verification Service
        |--------------------------------------------------------------------------
        */

        $purchaseService = app(
            \App\Services\WebsiteTemplatePurchaseService::class
        );

        /*
        |--------------------------------------------------------------------------
        | Validate Trusted Context Identity And Permission
        |--------------------------------------------------------------------------
        */

        $purchaseService
            ->assertTrustedSettlementContext(
                $context
            );

        /*
        |--------------------------------------------------------------------------
        | Require Active Database Transaction
        |--------------------------------------------------------------------------
        */

        $context->ensureActiveTransaction();

        /*
        |--------------------------------------------------------------------------
        | Enforce Consistent Test Payment Environment
        |--------------------------------------------------------------------------
        */

        if (
            $context->livemode !== false

            || config(
                'website_templates.livemode',
                false
            ) !== false

            || $purchaseService->getPaymentMode()
                !== false
        ) {
            throw \Illuminate\Validation\ValidationException::withMessages([
                'settlement' =>
                    'Financial recording requires a consistent test payment environment.',
            ]);
        }

        /*
        |--------------------------------------------------------------------------
        | Enforce Supported Currency
        |--------------------------------------------------------------------------
        */

        if ($context->currency !== 'gbp') {
            throw \Illuminate\Validation\ValidationException::withMessages([
                'currency' =>
                    'The financial settlement currency is not supported.',
            ]);
        }

        /*
        |--------------------------------------------------------------------------
        | Validate Verified Gross Revenue
        |--------------------------------------------------------------------------
        */

        if (
            $context->totalMinor <= 0

            || $context->amountPaidMinor()
                !== $context->totalMinor

            || $context->taxMinor !== 0
        ) {
            throw \Illuminate\Validation\ValidationException::withMessages([
                'amount' =>
                    'The verified financial settlement amount is inconsistent.',
            ]);
        }

        /*
        |--------------------------------------------------------------------------
        | Validate Verified Processing Fee
        |--------------------------------------------------------------------------
        */

        $feeMinor = $context->feeMinor();

        $netRevenueMinor =
            $context->netRevenueMinor();

        if ($feeMinor === null) {

            /*
             * Unknown fees must not be represented as
             * independently verified zero processing fees.
             */

            if (
                !$context->requiresFeeReconciliation()

                || $netRevenueMinor !== null
            ) {
                throw \Illuminate\Validation\ValidationException::withMessages([
                    'processing_fee' =>
                        'The unknown processing fee requires reconciliation.',
                ]);
            }

        } else {

            /*
             * Known fees must match the verified
             * gross and net revenue amounts.
             */

            if (
                !is_int($feeMinor)

                || $feeMinor < 0

                || $feeMinor
                    > $context->amountPaidMinor()

                || $context->requiresFeeReconciliation()

                || $netRevenueMinor
                    !== (
                        $context->amountPaidMinor()
                        - $feeMinor
                    )
            ) {
                throw \Illuminate\Validation\ValidationException::withMessages([
                    'processing_fee' =>
                        'The verified processing fee or net revenue is inconsistent.',
                ]);
            }
        }

        /*
        |--------------------------------------------------------------------------
        | Validate Settlement Database Connections
        |--------------------------------------------------------------------------
        |
        | All financial records must participate in the
        | same database connection and transaction.
        |
        */

        $connection =
            \Illuminate\Support\Facades\DB::connection();

        $models = [
            new \App\Models\User(),
            new \App\Models\Store(),
            new \App\Models\WebsiteTemplate(),
            new \App\Models\WebsiteTemplatePurchase(),
            new \App\Models\PlatformInvoice(),
            new \App\Models\PlatformInvoiceItem(),
            new \App\Models\PlatformTransaction(),
            new \App\Models\WebsiteTemplateLicense(),
        ];

        foreach ($models as $model) {
            if (
                $model->getConnection() !== $connection
            ) {
                throw new \LogicException(
                    'Financial settlement requires a shared database connection.'
                );
            }
        }
    }

    /*
    |--------------------------------------------------------------------------
    | Financial Settlement Provenance Readiness
    |--------------------------------------------------------------------------
    */

    public function getFinancialSettlementProvenanceStatus(): array
    {
        return [
            'service' =>
                self::class,

            'source_type' =>
                self::WEBSITE_TEMPLATE_SOURCE,

            'revenue_type' =>
                self::WEBSITE_TEMPLATE_REVENUE_TYPE,

            'processing_fee_type' =>
                self::WEBSITE_TEMPLATE_FEE_TYPE,

            'trusted_purchase_service_validation_connected' =>
                true,

            'registered_context_identity_required' =>
                true,

            'administrator_permission_revalidation_connected' =>
                true,

            'verification_expiry_validation_connected' =>
                true,

            'active_database_transaction_required' =>
                true,

            'pre_recording_provenance_validation_connected' =>
                true,

            'post_lock_provenance_validation_connected' =>
                true,

            'post_recording_provenance_validation_connected' =>
                true,

            'locked_purchase_validation_connected' =>
                true,

            'verified_gross_revenue_validation_connected' =>
                true,

            'verified_processing_fee_validation_connected' =>
                true,

            'verified_net_revenue_validation_connected' =>
                true,

            'unknown_fee_reconciliation_required' =>
                true,

            'database_connection_validation_connected' =>
                true,

            'test_mode_required' =>
                true,

            'currency' =>
                'gbp',

            'caller_supplied_payment_evidence_accepted' =>
                false,

            'coordinator_transaction_ownership_enforced' =>
                false,

            'generic_financial_recording_paths_reviewed' =>
                false,

            'financial_settlement_interface_enabled' =>
                $this->isFinancialSettlementInterfaceEnabled(),

            'financial_settlement_enabled' =>
                $this->isWebsiteTemplateTransactionSettlementEnabled(),

            'database_uniqueness_review_complete' =>
                false,

            'financial_audit_integration_complete' =>
                false,

            'provenance_security_tests_passed' =>
                false,

            'atomic_integration_tests_passed' =>
                false,

            'live_payments_enabled' =>
                false,

            'production_ready' =>
                false,
        ];
    }

}
