<?php

namespace App\Services\Finance;

use App\Models\Store;
use App\Models\User;
use App\Models\WebsiteTemplate;
use App\Models\WebsiteTemplatePurchase;
use App\Models\WebsiteTemplateLicense;
use App\Models\PlatformInvoice;
use App\Models\PlatformTransaction;

use App\Services\WebsiteTemplatePurchaseService;
use App\Services\WebsiteTemplateEntitlementService;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;

use LogicException;
use RuntimeException;

/*
|--------------------------------------------------------------------------
| IVISION Website Template Settlement Service
|--------------------------------------------------------------------------
|
| Central coordination service for website template payment
| verification, invoice settlement, financial recording
| and purchased licence issuance.
|
| This service must not interfere with existing product
| orders, business subscriptions or seller financial records.
|
| Settlement remains disabled until all controlled service
| interfaces and integration tests have been completed.
|
*/

final class WebsiteTemplateSettlementService
{
    /*
    |--------------------------------------------------------------------------
    | Settlement Configuration
    |--------------------------------------------------------------------------
    */

    public const SCHEMA_VERSION = 1;

    public const SOURCE_TYPE =
        'website_template_purchase';

    public const PROVIDER = 'stripe';

    public const CURRENCY = 'gbp';

    public const PERMISSION_RECONCILE =
        'website_templates.purchases.reconcile';

    public const STATUS_PENDING = 'pending';

    public const STATUS_PROCESSING = 'processing';

    public const STATUS_PAID = 'paid';

    public const TRANSACTION_ATTEMPTS = 3;

    /*
    |--------------------------------------------------------------------------
    | Existing IVISION Service Dependencies
    |--------------------------------------------------------------------------
    */

    public function __construct(
        private readonly WebsiteTemplatePurchaseService
            $purchaseService,

        private readonly PlatformInvoiceService
            $invoiceService,

        private readonly PlatformTransactionService
            $transactionService,

        private readonly WebsiteTemplateEntitlementService
            $entitlementService
    ) {
    }

    /*
    |--------------------------------------------------------------------------
    | Settlement Availability
    |--------------------------------------------------------------------------
    */

    public function isSettlementEnabled(): bool
    {
        /*
         * Mandatory development safety restriction.
         *
         * Do not remove this restriction until:
         *
         * - Trusted payment verification is connected.
         * - Invoice settlement is connected.
         * - Financial transaction recording is connected.
         * - Purchased licence issuance is connected.
         * - Duplicate payment protection is complete.
         * - Financial audit logging is connected.
         * - Atomic settlement tests have passed.
         */

        return false;
    }

    protected function ensureSettlementEnabled(): void
    {
        if (!$this->isSettlementEnabled()) {
            throw ValidationException::withMessages([
                'settlement' =>
                    'Website template payment settlement is not currently enabled.',
            ]);
        }

        /*
        |--------------------------------------------------------------------------
        | Controlled Settlement Interface Availability
        |--------------------------------------------------------------------------
        */

        if (
            !$this->purchaseService
                ->isPurchaseSettlementUpdateEnabled()

            || !$this->invoiceService
                ->isInvoiceSettlementInterfaceEnabled()

            || !$this->transactionService
                ->isFinancialSettlementInterfaceEnabled()

            || !$this->entitlementService
                ->isPurchasedLicenseSettlementInterfaceEnabled()
        ) {
            throw new LogicException(
                'One or more controlled settlement interfaces are disabled.'
            );
        }

        /*
         * Mandatory audit integration safety restriction.
         *
         * This restriction remains until the existing
         * financial audit service has been identified,
         * reviewed and connected.
         */

        if (!$this->isFinancialAuditIntegrationComplete()) {
            throw new LogicException(
                'Financial audit integration is incomplete.'
            );
        }


        if (
            !$this->invoiceService
                ->isWebsiteTemplateInvoiceSettlementEnabled()
        ) {
            throw new LogicException(
                'Website template invoice settlement is disabled.'
            );
        }

        if (
            !$this->transactionService
                ->isWebsiteTemplateTransactionSettlementEnabled()
        ) {
            throw new LogicException(
                'Website template financial recording is disabled.'
            );
        }

        if (
            !$this->entitlementService
                ->isPurchasedLicenseIssuanceEnabled()
        ) {
            throw new LogicException(
                'Purchased website template licence issuance is disabled.'
            );
        }
    }

    /*
    |--------------------------------------------------------------------------
    | Administrative Authorisation
    |--------------------------------------------------------------------------
    */

    protected function ensureAdministratorAuthorised(
        User $administrator
    ): void {
        if (
            !$administrator->exists
            || $administrator->getKey() === null
        ) {
            throw ValidationException::withMessages([
                'administrator' =>
                    'A valid administrator account is required.',
            ]);
        }

        Gate::forUser($administrator)
            ->authorize(
                self::PERMISSION_RECONCILE
            );
    }

    /*
    |--------------------------------------------------------------------------
    | Test Mode Environment
    |--------------------------------------------------------------------------
    */

    protected function ensureTestMode(): void
    {
        if (
            config(
                'website_templates.livemode',
                false
            ) !== false
        ) {
            throw new RuntimeException(
                'Website template settlement requires test mode.'
            );
        }

        if (
            $this->purchaseService
                ->getPaymentMode() !== false
        ) {
            throw new RuntimeException(
                'The purchase payment environment is inconsistent.'
            );
        }

        if (
            $this->entitlementService
                ->getPaymentMode() !== false
        ) {
            throw new RuntimeException(
                'The entitlement payment environment is inconsistent.'
            );
        }
    }

    /*
    |--------------------------------------------------------------------------
    | Database Connection Consistency
    |--------------------------------------------------------------------------
    |
    | All settlement models must use the same database
    | connection for atomic settlement to be possible.
    |
    */

    protected function ensureDatabaseConnectionConsistency(): void
    {
        $connection = DB::connection()->getName();

        $models = [
            new Store(),
            new WebsiteTemplate(),
            new WebsiteTemplatePurchase(),
            new PlatformInvoice(),
            new PlatformTransaction(),
            new WebsiteTemplateLicense(),
        ];

        foreach ($models as $model) {
            if (
                $model->getConnection()->getName()
                    !== $connection
            ) {
                throw new LogicException(
                    'Settlement models must use the same database connection.'
                );
            }
        }
    }

    /*
    |--------------------------------------------------------------------------
    | Purchase Lookup
    |--------------------------------------------------------------------------
    */

    protected function requirePurchase(
        int $purchaseId
    ): WebsiteTemplatePurchase {
        if ($purchaseId <= 0) {
            throw ValidationException::withMessages([
                'purchase_id' =>
                    'A valid website template purchase is required.',
            ]);
        }

        return WebsiteTemplatePurchase::query()
            ->where('livemode', false)
            ->findOrFail($purchaseId);
    }

    /*
    |--------------------------------------------------------------------------
    | Local Purchase Validation
    |--------------------------------------------------------------------------
    */

    protected function ensurePurchaseIntegrity(
        WebsiteTemplatePurchase $purchase
    ): void {
        if (
            !$purchase->exists
            || !$purchase->usesStripe()
            || !$purchase->hasReference()
            || !$purchase->hasIdempotencyKey()
            || !$purchase->hasValidFinancialAmounts()
            || !$purchase->hasConsistentTemplateReferences()
            || !$purchase->hasPricingSnapshot()
            || $purchase->livemode !== false
            || $purchase->currency !== self::CURRENCY
            || $purchase->total_minor <= 0
            || $purchase->tax_minor !== 0
            || $purchase->hasRefunds()
        ) {
            throw ValidationException::withMessages([
                'purchase' =>
                    'The website template purchase contains inconsistent information.',
            ]);
        }

        if (!in_array(
            $purchase->status,
            [
                self::STATUS_PENDING,
                self::STATUS_PROCESSING,
                self::STATUS_PAID,
            ],
            true
        )) {
            throw ValidationException::withMessages([
                'status' =>
                    'The purchase requires manual reconciliation.',
            ]);
        }

        if (
            $purchase->failed_at !== null
            || $purchase->cancelled_at !== null
            || $purchase->refunded_at !== null
        ) {
            throw ValidationException::withMessages([
                'purchase' =>
                    'The purchase contains conflicting lifecycle information.',
            ]);
        }

        if ($purchase->status === self::STATUS_PAID) {
            if (
                !$purchase->isFullyPaid()
                || $purchase->paid_at === null
                || $purchase->platform_invoice_id === null
            ) {
                throw ValidationException::withMessages([
                    'purchase' =>
                        'The paid purchase requires financial reconciliation.',
                ]);
            }
        } elseif (
            $purchase->amount_paid_minor !== 0
            || $purchase->paid_at !== null
        ) {
            throw ValidationException::withMessages([
                'purchase' =>
                    'The unsettled purchase contains unexpected payment information.',
            ]);
        }

        if (
            !is_string(
                $purchase->stripe_checkout_session_id
            )
            || !str_starts_with(
                $purchase->stripe_checkout_session_id,
                'cs_test_'
            )
        ) {
            throw ValidationException::withMessages([
                'checkout_session' =>
                    'A recorded Stripe test checkout session is required.',
            ]);
        }
    }

    /*
    |--------------------------------------------------------------------------
    | Consistent Database Lock Ordering
    |--------------------------------------------------------------------------
    |
    | Required order:
    |
    | 1. Website template.
    | 2. Purchasing business.
    | 3. Website template purchase.
    | 4. Platform invoice.
    | 5. Financial transactions.
    | 6. Purchased licence.
    |
    | This method must only be called inside the settlement
    | database transaction.
    |
    */

    protected function lockSettlementPurchase(
        WebsiteTemplateSettlementContext $context
    ): WebsiteTemplatePurchase {
        $context->ensureActiveTransaction();

        $this->ensureDatabaseConnectionConsistency();

        $template = WebsiteTemplate::query()
            ->lockForUpdate()
            ->findOrFail(
                $context->templateId
            );

        $store = Store::query()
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
                    'The original purchase association has changed.',
            ]);
        }

        $this->ensurePurchaseIntegrity(
            $purchase
        );

        $context->assertMatchesPurchase(
            $purchase
        );

        if (
            $purchase->status !== self::STATUS_PAID
            && $store->status !== 'active'
        ) {
            throw ValidationException::withMessages([
                'store' =>
                    'The purchasing business requires manual review.',
            ]);
        }

        return $purchase;
    }

    /*
    |--------------------------------------------------------------------------
    | Existing Payment Reference Conflicts
    |--------------------------------------------------------------------------
    |
    | Prevent a Stripe payment reference from being associated
    | with more than one website template purchase.
    |
    | Database-level uniqueness enforcement will be reviewed
    | separately during duplicate payment protection.
    |
    */

    protected function ensureNoPaymentReferenceConflicts(
        WebsiteTemplateSettlementContext $context
    ): void {
        $context->ensureActiveTransaction();

        $conflict = WebsiteTemplatePurchase::query()
            ->where(
                'id',
                '!=',
                $context->purchaseId
            )
            ->where(function ($query) use ($context) {
                $query->where(
                    'stripe_checkout_session_id',
                    $context->checkoutSessionId()
                )->orWhere(
                    'stripe_payment_intent_id',
                    $context->paymentIntentId()
                )->orWhere(
                    'stripe_charge_id',
                    $context->chargeId()
                );
            })
            ->orderBy('id')
            ->lockForUpdate()
            ->first();

        if ($conflict !== null) {
            throw ValidationException::withMessages([
                'payment' =>
                    'The Stripe payment is associated with another purchase.',
            ]);
        }
    }

    /*
    |--------------------------------------------------------------------------
    | Existing Financial Record Inspection
    |--------------------------------------------------------------------------
    |
    | Read-only inspection of locally stored settlement records.
    |
    | This report does not independently confirm payment,
    | financial integrity or licence eligibility.
    |
    */

    protected function inspectLocalSettlementRecords(
        WebsiteTemplatePurchase $purchase
    ): array {
        $invoice = null;

        if ($purchase->platform_invoice_id !== null) {
            $invoice = PlatformInvoice::query()
                ->find(
                    $purchase->platform_invoice_id
                );
        }

        $transactions = PlatformTransaction::query()
            ->where(
                'source_type',
                self::SOURCE_TYPE
            )
            ->where(
                'source_id',
                $purchase->id
            )
            ->orderBy('id')
            ->get();

        $licenses = WebsiteTemplateLicense::query()
            ->where(
                'website_template_purchase_id',
                $purchase->id
            )
            ->orderBy('id')
            ->get();

        $revenueTransactions = $transactions->where(
            'type',
            'service_payment'
        );

        $feeTransactions = $transactions->where(
            'type',
            'processing_fee'
        );

        $issues = [];

        if (
            $purchase->platform_invoice_id !== null
            && $invoice === null
        ) {
            $issues[] =
                'The associated platform invoice is missing.';
        }

        if ($invoice !== null) {
            if (
                (int) $invoice->store_id
                    !== (int) $purchase->store_id

                || $invoice->currency
                    !== $purchase->currency

                || $invoice->livemode
                    !== $purchase->livemode

                || $invoice->type !== 'service'

                || $invoice->store_subscription_id !== null
            ) {
                $issues[] =
                    'The associated invoice contains inconsistent information.';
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
                $issues[] =
                    'The invoice is associated with another purchase.';
            }
        }

        if ($revenueTransactions->count() > 1) {
            $issues[] =
                'Duplicate platform revenue records detected.';
        }

        if ($feeTransactions->count() > 1) {
            $issues[] =
                'Duplicate processing fee records detected.';
        }

        if ($licenses->count() > 1) {
            $issues[] =
                'Duplicate purchased licences detected.';
        }

        foreach ($transactions as $transaction) {
            if (
                (int) $transaction->store_id
                    !== (int) $purchase->store_id

                || $transaction->currency
                    !== $purchase->currency

                || $transaction->livemode
                    !== $purchase->livemode

                || $transaction->provider
                    !== self::PROVIDER
            ) {
                $issues[] =
                    'A financial transaction contains inconsistent purchase information.';
            }

            if (!in_array(
                $transaction->type,
                [
                    'service_payment',
                    'processing_fee',
                ],
                true
            )) {
                $issues[] =
                    'An unexpected financial transaction requires review.';
            }
        }

        foreach ($licenses as $license) {
            if (
                (int) $license->store_id
                    !== (int) $purchase->store_id

                || (int) $license->website_template_id
                    !== (int) $purchase->website_template_id

                || $license->livemode
                    !== $purchase->livemode

                || $license->source_type !== 'purchase'
            ) {
                $issues[] =
                    'A purchased licence contains inconsistent purchase information.';
            }
        }

        if ($purchase->status === self::STATUS_PAID) {
            if (
                $invoice === null
                || $invoice->status !== 'paid'
            ) {
                $issues[] =
                    'The paid purchase has no confirmed paid invoice.';
            }

            if ($invoice !== null) {
                if (
                    $invoice->total_minor
                        !== $purchase->total_minor

                    || $invoice->amount_paid_minor
                        !== $purchase->total_minor

                    || $invoice->amount_due_minor !== 0
                ) {
                    $issues[] =
                        'The paid invoice amounts are inconsistent.';
                }
            }

            if ($revenueTransactions->count() !== 1) {
                $issues[] =
                    'The paid purchase requires one platform revenue record.';
            }

            if ($licenses->count() !== 1) {
                $issues[] =
                    'The paid purchase requires one purchased licence.';
            }

            if ($revenueTransactions->count() === 1) {
                $revenue = $revenueTransactions->first();

                if (
                    $revenue->amount_minor
                        !== $purchase->total_minor

                    || $revenue->direction !== 'credit'

                    || $revenue->status !== 'completed'

                    || $revenue->provider_reference
                        !== $purchase->stripe_payment_intent_id
                ) {
                    $issues[] =
                        'The platform revenue record is inconsistent.';
                }
            }

            if (
                $purchase->fee_minor > 0
                && $feeTransactions->count() !== 1
            ) {
                $issues[] =
                    'The recorded processing fee requires reconciliation.';
            }

            if ($feeTransactions->count() === 1) {
                $fee = $feeTransactions->first();

                if (
                    $fee->amount_minor
                        !== $purchase->fee_minor

                    || $fee->direction !== 'debit'

                    || $fee->status !== 'completed'

                    || $fee->provider_reference
                        !== $purchase->stripe_charge_id
                ) {
                    $issues[] =
                        'The processing fee record is inconsistent.';
                }
            }
        } else {
            if ($transactions->isNotEmpty()) {
                $issues[] =
                    'An unsettled purchase contains financial transactions.';
            }

            if ($licenses->isNotEmpty()) {
                $issues[] =
                    'An unsettled purchase contains purchased licences.';
            }

            if (
                $invoice !== null
                && (
                    $invoice->status !== 'draft'
                    || $invoice->amount_paid_minor !== 0
                )
            ) {
                $issues[] =
                    'An unsettled purchase contains an unexpected invoice state.';
            }
        }

        $issues = array_values(
            array_unique($issues)
        );

        return [
            'purchase_id' =>
                $purchase->id,

            'purchase_reference' =>
                $purchase->reference,

            'purchase_status' =>
                $purchase->status,

            'store_id' =>
                $purchase->store_id,

            'currency' =>
                $purchase->currency,

            'livemode' =>
                $purchase->livemode,

            'total_minor' =>
                $purchase->total_minor,

            'amount_paid_minor' =>
                $purchase->amount_paid_minor,

            'recorded_fee_minor' =>
                $purchase->fee_minor,

            'invoice_exists' =>
                $invoice !== null,

            'invoice_id' =>
                $invoice?->id,

            'invoice_status' =>
                $invoice?->status,

            'financial_transaction_count' =>
                $transactions->count(),

            'revenue_transaction_count' =>
                $revenueTransactions->count(),

            'processing_fee_transaction_count' =>
                $feeTransactions->count(),

            'purchased_license_count' =>
                $licenses->count(),

            'recorded_revenue_minor' =>
                (int) $revenueTransactions->sum(
                    'amount_minor'
                ),

            'recorded_processing_fees_minor' =>
                (int) $feeTransactions->sum(
                    'amount_minor'
                ),

            'license_statuses' =>
                $licenses->pluck('status')->all(),

            'local_issues_detected' =>
                count($issues) > 0,

            'issues' =>
                $issues,

            'independent_payment_verification_performed' =>
                false,

            'full_financial_integrity_confirmed' =>
                false,

            'settlement_authorised' =>
                false,
        ];
    }

    /*
    |--------------------------------------------------------------------------
    | Administrative Local Settlement Report
    |--------------------------------------------------------------------------
    */

    public function getLocalSettlementReport(
        int $purchaseId,
        User $administrator
    ): array {
        $this->ensureAdministratorAuthorised(
            $administrator
        );

        $purchase = $this->requirePurchase(
            $purchaseId
        );

        return $this->inspectLocalSettlementRecords(
            $purchase
        );
    }

    /*
    |--------------------------------------------------------------------------
    | Independent Stripe Payment Inspection
    |--------------------------------------------------------------------------
    |
    | Reuses the existing purchase service.
    |
    | This operation does not create invoices, record
    | financial transactions or issue purchased licences.
    |
    */

    public function inspectSettlement(
        int $purchaseId,
        User $administrator
    ): array {
        $this->ensureAdministratorAuthorised(
            $administrator
        );

        $this->ensureTestMode();

        $this->ensureDatabaseConnectionConsistency();

        $purchase = $this->requirePurchase(
            $purchaseId
        );

        $this->ensurePurchaseIntegrity(
            $purchase
        );

        /*
         * External Stripe requests must not be made
         * while settlement database locks are held.
         */

        if (DB::transactionLevel() !== 0) {
            throw new LogicException(
                'Stripe payment inspection must run outside an active database transaction.'
            );
        }

        $paymentReport = $this->purchaseService
            ->inspectVerifiedPayment(
                $purchaseId,
                $administrator
            );

        $purchase->refresh();

        $localReport =
            $this->inspectLocalSettlementRecords(
                $purchase
            );

        return [
            'purchase_id' =>
                $purchase->id,

            'purchase_reference' =>
                $purchase->reference,

            'payment_verification' =>
                $paymentReport,

            'local_settlement' =>
                $localReport,

            'settlement_enabled' =>
                $this->isSettlementEnabled(),

            'financial_records_modified' =>
                false,

            'licence_issued' =>
                false,

            'settlement_authorised' =>
                false,
        ];
    }

    /*
    |--------------------------------------------------------------------------
    | Atomic Settlement Transaction Boundary
    |--------------------------------------------------------------------------
    |
    | The trusted service interfaces will be connected
    | inside this transaction in subsequent steps.
    |
    | This method currently fails closed.
    |
    */

    protected function executeAtomicSettlement(
        WebsiteTemplateSettlementContext $context
    ): array {
        $this->ensureSettlementEnabled();

        $this->ensureTestMode();

        $this->ensureDatabaseConnectionConsistency();

        $this->purchaseService
            ->assertTrustedSettlementContext(
                $context
            );

        if (DB::transactionLevel() !== 0) {
            throw new LogicException(
                'The settlement coordinator must own the outer database transaction.'
            );
        }

        /*
        |--------------------------------------------------------------------------
        | Begin Atomic Settlement
        |--------------------------------------------------------------------------
        */

        return DB::transaction(function () use (
            $context
        ) {
            /*
            |--------------------------------------------------------------------------
            | Revalidate Trusted Payment Provenance
            |--------------------------------------------------------------------------
            |
            | This check is repeated on every transaction
            | attempt, including database deadlock retries.
            |
            */

            $this->purchaseService
                ->assertTrustedSettlementContext(
                    $context
                );

            $context->ensureActiveTransaction();

            /*
            |--------------------------------------------------------------------------
            | Lock Original Purchase
            |--------------------------------------------------------------------------
            */

            $purchase = $this->lockSettlementPurchase(
                $context
            );

            $this->ensureNoPaymentReferenceConflicts(
                $context
            );

            /*
            |--------------------------------------------------------------------------
            | Inspect Existing Local Settlement
            |--------------------------------------------------------------------------
            */

            $initialReport =
                $this->inspectLocalSettlementRecords(
                    $purchase
                );

            if (
                $initialReport['local_issues_detected']
                    !== false
            ) {
                throw ValidationException::withMessages([
                    'settlement' =>
                        'Existing financial records require reconciliation.',
                ]);
            }

            $alreadyPaid =
                $purchase->status === self::STATUS_PAID;

            /*
            |--------------------------------------------------------------------------
            | Stage 1: Settle Platform Invoice
            |--------------------------------------------------------------------------
            */

            $invoice = $this->invoiceService
                ->settleFromVerifiedContext(
                    $context
                );

            /*
            |--------------------------------------------------------------------------
            | Stage 2: Update Verified Purchase
            |--------------------------------------------------------------------------
            */

            $purchase = $this->purchaseService
                ->markPaidFromVerifiedContext(
                    $context
                );

            /*
            |--------------------------------------------------------------------------
            | Stage 3: Record Platform Revenue and Fees
            |--------------------------------------------------------------------------
            */

            $financialResult =
                $this->transactionService
                    ->recordFromVerifiedContext(
                        $context
                    );

            /*
            |--------------------------------------------------------------------------
            | Stage 4: Issue Purchased Template Licence
            |--------------------------------------------------------------------------
            */

            $license = $this->entitlementService
                ->issueFromVerifiedContext(
                    $context
                );

            /*
            |--------------------------------------------------------------------------
            | Stage 5: Validate Final Atomic Settlement
            |--------------------------------------------------------------------------
            */

            $purchase->refresh();

            $invoice->refresh();

            $license->refresh();

            $finalReport =
                $this->ensureFinalAtomicSettlement(
                    $context,
                    $purchase,
                    $invoice,
                    $license
                );

            /*
            |--------------------------------------------------------------------------
            | Stage 6: Mandatory Financial Audit
            |--------------------------------------------------------------------------
            |
            | This method currently throws an exception.
            |
            | No financial changes may be committed
            | until the audit integration is implemented.
            |
            */

            $this->recordMandatorySettlementAudit(
                $context,
                $purchase,
                $invoice,
                $license,
                $financialResult,
                $alreadyPaid
            );

            /*
            |--------------------------------------------------------------------------
            | Final Trusted Context Validation
            |--------------------------------------------------------------------------
            */

            $this->purchaseService
                ->assertTrustedSettlementContext(
                    $context
                );

            /*
            |--------------------------------------------------------------------------
            | Return Atomic Settlement Result
            |--------------------------------------------------------------------------
            |
            | DB::transaction returns this result only
            | after the outer transaction commits.
            |
            */

            return [
                'purchase_id' =>
                    $purchase->id,

                'purchase_reference' =>
                    $purchase->reference,

                'store_id' =>
                    $purchase->store_id,

                'website_template_id' =>
                    $purchase->website_template_id,

                'website_template_version_id' =>
                    $purchase->website_template_version_id,

                'invoice_id' =>
                    $invoice->id,

                'license_id' =>
                    $license->id,

                'purchase_status' =>
                    $purchase->status,

                'invoice_status' =>
                    $invoice->status,

                'license_status' =>
                    $license->status,

                'currency' =>
                    $context->currency,

                'livemode' =>
                    $context->livemode,

                'amount_paid_minor' =>
                    $context->amountPaidMinor(),

                'gross_revenue_minor' =>
                    $context->amountPaidMinor(),

                'processing_fee_minor' =>
                    $context->feeMinor(),

                'net_revenue_minor' =>
                    $context->netRevenueMinor(),

                'fee_reconciliation_required' =>
                    $context->requiresFeeReconciliation(),

                'settlement_key' =>
                    $context->settlementKey(),

                'settlement_at' =>
                    $context->settlementAt
                        ->toIso8601String(),

                'existing_settlement_reused' =>
                    $alreadyPaid,

                'local_settlement' =>
                    $finalReport,

                'financial_audit_recorded' =>
                    true,

                'settlement_completed' =>
                    true,
            ];

        }, self::TRANSACTION_ATTEMPTS);
    }

    /*
    |--------------------------------------------------------------------------
    | Administrative Settlement Entry Point
    |--------------------------------------------------------------------------
    |
    | No payment evidence is accepted from an HTTP request.
    |
    | The future trusted verification interface will obtain
    | payment evidence directly from Stripe using the
    | checkout session recorded against the purchase.
    |
    */

    public function settlePurchase(
        int $purchaseId,
        User $administrator
    ): array {
        $this->ensureAdministratorAuthorised(
            $administrator
        );

        $this->ensureSettlementEnabled();

        $this->ensureTestMode();

        $this->ensureDatabaseConnectionConsistency();

        if (DB::transactionLevel() !== 0) {
            throw new LogicException(
                'Payment verification must run outside the settlement transaction.'
            );
        }

        $purchase = $this->requirePurchase(
            $purchaseId
        );

        $this->ensurePurchaseIntegrity(
            $purchase
        );

        /*
        |--------------------------------------------------------------------------
        | Independent Stripe Verification
        |--------------------------------------------------------------------------
        */

        $context = $this->purchaseService
            ->createVerifiedSettlementContext(
                $purchaseId,
                $administrator
            );

        try {
            /*
            |--------------------------------------------------------------------------
            | Validate Trusted Context
            |--------------------------------------------------------------------------
            */

            $this->purchaseService
                ->assertTrustedSettlementContext(
                    $context
                );

            if (
                $context->purchaseId !== $purchaseId
            ) {
                throw new LogicException(
                    'The trusted context belongs to another purchase.'
                );
            }

            /*
            |--------------------------------------------------------------------------
            | Execute Atomic Settlement
            |--------------------------------------------------------------------------
            */

            return $this->executeAtomicSettlement(
                $context
            );

        } finally {
            /*
            |--------------------------------------------------------------------------
            | Release Trusted Context
            |--------------------------------------------------------------------------
            */

            $this->purchaseService
                ->releaseTrustedSettlementContext(
                    $context
                );
        }
    }

    /*
    |--------------------------------------------------------------------------
    | Settlement Integration Readiness
    |--------------------------------------------------------------------------
    */

    public function getIntegrationReadiness(): array
    {
        return [
            'service' =>
                self::class,

            'schema_version' =>
                self::SCHEMA_VERSION,

            'source_type' =>
                self::SOURCE_TYPE,

            'provider' =>
                self::PROVIDER,

            'currency' =>
                self::CURRENCY,

            'purchase_service_connected' =>
                true,

            'invoice_service_dependency_connected' =>
                true,

            'transaction_service_dependency_connected' =>
                true,

            'entitlement_service_dependency_connected' =>
                true,

            'settlement_context_available' =>
                class_exists(
                    WebsiteTemplateSettlementContext::class
                ),

            'administrator_authorisation_implemented' =>
                true,

            'test_mode_validation_implemented' =>
                true,

            'database_connection_validation_implemented' =>
                true,

            'purchase_integrity_validation_implemented' =>
                true,

            'parent_row_locking_implemented' =>
                true,

            'payment_reference_conflict_check_implemented' =>
                true,

            'local_settlement_inspection_implemented' =>
                true,

            'independent_payment_inspection_connected' =>
                true,

            'atomic_transaction_boundary_implemented' =>
                true,

            'transaction_retry_attempts' =>
                self::TRANSACTION_ATTEMPTS,

            'incomplete_settlement_rollback_guard_implemented' =>
                true,

            'trusted_payment_context_interface_connected' =>
                true,

            'invoice_settlement_execution_connected' =>
                true,

            'purchase_payment_update_connected' =>
                true,

            'financial_recording_execution_connected' =>
                true,

            'purchased_license_execution_connected' =>
                true,

            'financial_audit_execution_connected' =>
                false,

            'database_uniqueness_review_complete' =>
                false,

            'duplicate_payment_protection_complete' =>
                false,

            'fee_reconciliation_complete' =>
                false,

            'refund_integration_complete' =>
                false,

            'dispute_integration_complete' =>
                false,

            'webhook_integration_complete' =>
                false,

            'atomic_settlement_tests_passed' =>
                false,

            'invoice_settlement_enabled' =>
                $this->invoiceService
                    ->isWebsiteTemplateInvoiceSettlementEnabled(),

            'financial_recording_enabled' =>
                $this->transactionService
                    ->isWebsiteTemplateTransactionSettlementEnabled(),

            'purchased_license_issuance_enabled' =>
                $this->entitlementService
                    ->isPurchasedLicenseIssuanceEnabled(),

            'settlement_enabled' =>
                $this->isSettlementEnabled(),

            'live_payments_enabled' =>
                false,

            'production_ready' =>
                false,
        ];
    }


    /*
    |--------------------------------------------------------------------------
    | Final Atomic Settlement Validation
    |--------------------------------------------------------------------------
    */

    protected function ensureFinalAtomicSettlement(
        WebsiteTemplateSettlementContext $context,
        WebsiteTemplatePurchase $purchase,
        PlatformInvoice $invoice,
        WebsiteTemplateLicense $license
    ): array {
        $context->ensureActiveTransaction();

        $this->purchaseService
            ->assertTrustedSettlementContext(
                $context
            );

        $context->assertMatchesPurchase(
            $purchase
        );

        $this->ensurePurchaseIntegrity(
            $purchase
        );

        /*
        |--------------------------------------------------------------------------
        | Validate Final Purchase
        |--------------------------------------------------------------------------
        */

        if (
            $purchase->status !== self::STATUS_PAID

            || !$purchase->isFullyPaid()

            || $purchase->hasRefunds()

            || $purchase->amount_paid_minor
                !== $context->amountPaidMinor()

            || $purchase->fee_minor
                !== ($context->feeMinor() ?? 0)

            || (int) $purchase->platform_invoice_id
                !== (int) $invoice->id

            || $purchase->paid_at === null

            || $purchase->paid_at->getTimestamp()
                !== $context->settlementAt->getTimestamp()
        ) {
            throw ValidationException::withMessages([
                'purchase' =>
                    'Final purchase settlement validation failed.',
            ]);
        }

        /*
        |--------------------------------------------------------------------------
        | Validate Final Platform Invoice
        |--------------------------------------------------------------------------
        */

        if (
            !$invoice->exists

            || $invoice->status !== 'paid'

            || $invoice->type !== 'service'

            || (int) $invoice->store_id
                !== $context->storeId

            || $invoice->store_subscription_id !== null

            || $invoice->stripe_invoice_id !== null

            || $invoice->currency !== $context->currency

            || $invoice->livemode !== $context->livemode

            || $invoice->subtotal_minor
                !== $context->subtotalMinor

            || $invoice->discount_minor
                !== $context->discountMinor

            || $invoice->tax_minor
                !== $context->taxMinor

            || $invoice->total_minor
                !== $context->totalMinor

            || $invoice->amount_paid_minor
                !== $context->amountPaidMinor()

            || $invoice->amount_due_minor !== 0

            || $invoice->issued_at === null

            || $invoice->paid_at === null

            || $invoice->voided_at !== null

            || $invoice->paid_at->getTimestamp()
                !== $context->settlementAt->getTimestamp()

            || $invoice->payments()->exists()

            || $invoice->creditNotes()->exists()
        ) {
            throw ValidationException::withMessages([
                'invoice' =>
                    'Final platform invoice validation failed.',
            ]);
        }

        /*
        |--------------------------------------------------------------------------
        | Validate Final Purchased Licence
        |--------------------------------------------------------------------------
        */

        if (
            !$license->exists

            || $license->status !== 'active'

            || $license->source_type !== 'purchase'

            || (int) $license->store_id
                !== $context->storeId

            || (int) $license->website_template_id
                !== $context->templateId

            || (int) $license->website_template_purchase_id
                !== $context->purchaseId

            || $license->livemode !== $context->livemode

            || $license->expires_at !== null

            || !$license->hasValidPeriod()

            || !$license->hasValidSourceReferences()

            || !$license->hasConsistentSource()
        ) {
            throw ValidationException::withMessages([
                'license' =>
                    'Final purchased licence validation failed.',
            ]);
        }

        /*
        |--------------------------------------------------------------------------
        | Validate Final Financial Record Counts
        |--------------------------------------------------------------------------
        */

        $report =
            $this->inspectLocalSettlementRecords(
                $purchase
            );

        $expectedFeeRecords =
            ($context->feeMinor() ?? 0) > 0
                ? 1
                : 0;

        if (
            $report['local_issues_detected'] !== false

            || $report['revenue_transaction_count'] !== 1

            || $report['processing_fee_transaction_count']
                !== $expectedFeeRecords

            || $report['financial_transaction_count']
                !== (1 + $expectedFeeRecords)

            || $report['purchased_license_count'] !== 1

            || $report['recorded_revenue_minor']
                !== $context->amountPaidMinor()

            || $report['recorded_processing_fees_minor']
                !== ($context->feeMinor() ?? 0)

            || $report['license_statuses'] !== ['active']
        ) {
            throw ValidationException::withMessages([
                'settlement' =>
                    'Final financial record consistency validation failed.',
            ]);
        }

        return $report;
    }

    /*
    |--------------------------------------------------------------------------
    | Financial Audit Integration Availability
    |--------------------------------------------------------------------------
    */

    public function isFinancialAuditIntegrationComplete(): bool
    {
        return false;
    }

    /*
    |--------------------------------------------------------------------------
    | Mandatory Financial Audit
    |--------------------------------------------------------------------------
    |
    | Preserve mandatory rollback protection until the
    | existing IVISION financial audit service is connected.
    |
    */

    protected function recordMandatorySettlementAudit(
        WebsiteTemplateSettlementContext $context,
        WebsiteTemplatePurchase $purchase,
        PlatformInvoice $invoice,
        WebsiteTemplateLicense $license,
        array $financialResult,
        bool $alreadyPaid
    ): void {
        $context->ensureActiveTransaction();

        throw new LogicException(
            'Mandatory website template financial audit integration is incomplete.'
        );
    }

    /*
    |--------------------------------------------------------------------------
    | Atomic Settlement Execution Readiness
    |--------------------------------------------------------------------------
    */

    public function getAtomicExecutionReadiness(): array
    {
        return [
            'service' =>
                self::class,

            'trusted_payment_context_connected' =>
                true,

            'trusted_context_validation_connected' =>
                true,

            'trusted_context_release_connected' =>
                true,

            'invoice_execution_connected' =>
                true,

            'purchase_update_connected' =>
                true,

            'financial_recording_connected' =>
                true,

            'purchased_license_execution_connected' =>
                true,

            'final_consistency_validation_connected' =>
                true,

            'atomic_transaction_boundary_connected' =>
                true,

            'mandatory_audit_rollback_guard_connected' =>
                true,

            'financial_audit_integration_complete' =>
                $this->isFinancialAuditIntegrationComplete(),

            'downstream_provenance_enforcement_complete' =>
                false,

            'database_uniqueness_review_complete' =>
                false,

            'atomic_integration_tests_passed' =>
                false,

            'settlement_enabled' =>
                $this->isSettlementEnabled(),

            'live_payments_enabled' =>
                false,

            'production_ready' =>
                false,
        ];
    }

}
