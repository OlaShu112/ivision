<?php

namespace App\Services\Finance;

use App\Models\WebsiteTemplatePurchase;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use LogicException;

/*
|--------------------------------------------------------------------------
| IVISION Website Template Settlement Context
|--------------------------------------------------------------------------
|
| Represents the payment evidence and original purchase identity
| used during website template payment settlement.
|
| This object does not independently verify Stripe payments.
| It is not an authorisation token.
|
| Only the trusted settlement orchestrator should construct it
| using independently retrieved Stripe payment evidence.
|
*/

final class WebsiteTemplateSettlementContext
{
    public const SCHEMA_VERSION = 1;

    public const PROVIDER = 'stripe';

    public const CURRENCY = 'gbp';

    public const SOURCE_TYPE = 'website_template_purchase';

    /*
    |--------------------------------------------------------------------------
    | Immutable Settlement Properties
    |--------------------------------------------------------------------------
    */

    private function __construct(
        public readonly int $purchaseId,
        public readonly int $storeId,
        public readonly int $templateId,
        public readonly int $versionId,
        public readonly int $priceId,
        public readonly string $purchaseReference,
        public readonly string $currency,
        public readonly bool $livemode,
        public readonly int $subtotalMinor,
        public readonly int $discountMinor,
        public readonly int $taxMinor,
        public readonly int $totalMinor,
        public readonly string $pricingFingerprint,
        public readonly string $paymentFingerprint,
        public readonly CarbonImmutable $settlementAt,
        public readonly CarbonImmutable $verifiedAt,
        private readonly array $evidence
    ) {
    }

    /*
    |--------------------------------------------------------------------------
    | Construct Settlement Context
    |--------------------------------------------------------------------------
    */

    public static function fromVerifiedEvidence(
        WebsiteTemplatePurchase $purchase,
        array $evidence,
        CarbonImmutable $settlementAt
    ): self {
        self::ensurePurchaseIntegrity($purchase);

        self::ensureEvidenceIntegrity(
            $purchase,
            $evidence
        );

        $verifiedAt = self::parseVerifiedAt(
            $evidence['verified_at']
        );

        if (
            $settlementAt->isFuture()
            || $purchase->created_at === null
            || $settlementAt->lt($purchase->created_at)
            || $settlementAt->gt($verifiedAt)
        ) {
            throw ValidationException::withMessages([
                'settlement_at' =>
                    'The settlement timestamp is inconsistent.',
            ]);
        }

        return new self(
            purchaseId: (int) $purchase->id,

            storeId: (int) $purchase->store_id,

            templateId:
                (int) $purchase->website_template_id,

            versionId:
                (int) $purchase->website_template_version_id,

            priceId:
                (int) $purchase->website_template_price_id,

            purchaseReference:
                $purchase->reference,

            currency:
                $purchase->currency,

            livemode:
                (bool) $purchase->livemode,

            subtotalMinor:
                (int) $purchase->subtotal_minor,

            discountMinor:
                (int) $purchase->discount_minor,

            taxMinor:
                (int) $purchase->tax_minor,

            totalMinor:
                (int) $purchase->total_minor,

            pricingFingerprint:
                self::fingerprint(
                    $purchase->pricing_snapshot
                ),

            paymentFingerprint:
                self::buildPaymentFingerprint(
                    $purchase,
                    $evidence
                ),

            settlementAt:
                $settlementAt,

            verifiedAt:
                $verifiedAt,

            evidence:
                $evidence
        );
    }

    /*
    |--------------------------------------------------------------------------
    | Purchase Integrity
    |--------------------------------------------------------------------------
    */

    private static function ensurePurchaseIntegrity(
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
            || $purchase->total_minor <= 0
            || $purchase->tax_minor !== 0
            || $purchase->hasRefunds()
            || $purchase->livemode !== false
            || $purchase->currency !== self::CURRENCY
        ) {
            throw ValidationException::withMessages([
                'purchase' =>
                    'The purchase is not eligible for settlement.',
            ]);
        }

        if (
            config(
                'website_templates.livemode',
                false
            ) !== false
        ) {
            throw new LogicException(
                'Website template settlement requires test mode.'
            );
        }

        if (!in_array(
            $purchase->status,
            [
                WebsiteTemplatePurchase::STATUS_PENDING,
                WebsiteTemplatePurchase::STATUS_PROCESSING,
                WebsiteTemplatePurchase::STATUS_PAID,
            ],
            true
        )) {
            throw ValidationException::withMessages([
                'status' =>
                    'The purchase requires manual reconciliation.',
            ]);
        }

        if (
            $purchase->status
                === WebsiteTemplatePurchase::STATUS_PAID
        ) {
            if (
                !$purchase->isFullyPaid()
                || $purchase->paid_at === null
                || $purchase->platform_invoice_id === null
            ) {
                throw ValidationException::withMessages([
                    'purchase' =>
                        'The paid purchase contains inconsistent records.',
                ]);
            }
        } elseif (
            $purchase->amount_paid_minor !== 0
            || $purchase->paid_at !== null
        ) {
            throw ValidationException::withMessages([
                'purchase' =>
                    'The unsettled purchase contains payment records.',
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
    }

    /*
    |--------------------------------------------------------------------------
    | Payment Evidence Integrity
    |--------------------------------------------------------------------------
    */

    private static function ensureEvidenceIntegrity(
        WebsiteTemplatePurchase $purchase,
        array $evidence
    ): void {
        $required = [
            'purchase_id',
            'purchase_reference',
            'stripe_checkout_session_id',
            'stripe_payment_intent_id',
            'stripe_charge_id',
            'stripe_customer_id',
            'currency',
            'amount_paid_minor',
            'fee_minor',
            'fee_reconciliation_required',
            'livemode',
            'payment_method',
            'verified_at',
        ];

        foreach ($required as $key) {
            if (!array_key_exists($key, $evidence)) {
                throw ValidationException::withMessages([
                    'evidence' =>
                        'Missing payment evidence field: ' . $key,
                ]);
            }
        }

        if (
            $evidence['purchase_id']
                !== (int) $purchase->id

            || $evidence['purchase_reference']
                !== $purchase->reference

            || $evidence['currency']
                !== $purchase->currency

            || $evidence['amount_paid_minor']
                !== (int) $purchase->total_minor

            || $evidence['livemode'] !== false

            || $evidence['payment_method'] !== 'card'
        ) {
            throw ValidationException::withMessages([
                'evidence' =>
                    'Payment evidence does not match the purchase.',
            ]);
        }

        $references = [
            'stripe_checkout_session_id' => 'cs_test_',
            'stripe_payment_intent_id' => 'pi_',
            'stripe_charge_id' => 'ch_',
        ];

        foreach ($references as $field => $prefix) {
            self::ensureStripeReference(
                $evidence[$field],
                $prefix,
                $field
            );

            $existing = $purchase->{$field};

            if (
                $existing !== null
                && $existing !== $evidence[$field]
            ) {
                throw ValidationException::withMessages([
                    $field =>
                        'The stored payment reference is inconsistent.',
                ]);
            }
        }

        if (
            $purchase->stripe_checkout_session_id
                !== $evidence['stripe_checkout_session_id']
        ) {
            throw ValidationException::withMessages([
                'stripe_checkout_session_id' =>
                    'A matching recorded checkout session is required.',
            ]);
        }

        $customer = $evidence['stripe_customer_id'];

        if ($customer !== null) {
            self::ensureStripeReference(
                $customer,
                'cus_',
                'stripe_customer_id'
            );
        }

        if (
            $purchase->stripe_customer_id !== null
            && $purchase->stripe_customer_id !== $customer
        ) {
            throw ValidationException::withMessages([
                'stripe_customer_id' =>
                    'The Stripe customer reference has changed.',
            ]);
        }

        self::ensureFeeIntegrity(
            $purchase,
            $evidence
        );
    }

    /*
    |--------------------------------------------------------------------------
    | Stripe Reference Validation
    |--------------------------------------------------------------------------
    */

    private static function ensureStripeReference(
        mixed $value,
        string $prefix,
        string $field
    ): void {
        if (
            !is_string($value)
            || !str_starts_with($value, $prefix)
            || strlen($value) <= strlen($prefix)
            || strlen($value) > 191
            || preg_match(
                '/^[a-zA-Z0-9_]+$/D',
                $value
            ) !== 1
        ) {
            throw ValidationException::withMessages([
                $field =>
                    'The Stripe reference is invalid.',
            ]);
        }
    }

    /*
    |--------------------------------------------------------------------------
    | Processing Fee Integrity
    |--------------------------------------------------------------------------
    */

    private static function ensureFeeIntegrity(
        WebsiteTemplatePurchase $purchase,
        array $evidence
    ): void {
        $fee = $evidence['fee_minor'];

        if ($fee === null) {
            if (
                $evidence['fee_reconciliation_required']
                    !== true
            ) {
                throw ValidationException::withMessages([
                    'fee_minor' =>
                        'Unknown processing fees require reconciliation.',
                ]);
            }

            return;
        }

        if (
            !is_int($fee)
            || $fee < 0
            || $fee > $purchase->total_minor
            || $evidence['fee_reconciliation_required']
                !== false
        ) {
            throw ValidationException::withMessages([
                'fee_minor' =>
                    'The processing fee evidence is invalid.',
            ]);
        }
    }

    /*
    |--------------------------------------------------------------------------
    | Verification Timestamp
    |--------------------------------------------------------------------------
    */

    private static function parseVerifiedAt(
        mixed $value
    ): CarbonImmutable {
        if (
            !is_string($value)
            || preg_match(
                '/^\d{4}-\d{2}-\d{2}T\d{2}:\d{2}:\d{2}(?:Z|[+-]\d{2}:\d{2})$/D',
                $value
            ) !== 1
        ) {
            throw ValidationException::withMessages([
                'verified_at' =>
                    'A valid verification timestamp is required.',
            ]);
        }

        try {
            $timestamp = CarbonImmutable::parse($value);
        } catch (\Exception $exception) {
            throw ValidationException::withMessages([
                'verified_at' =>
                    'The verification timestamp is invalid.',
            ]);
        }

        if (
            $timestamp->isFuture()
            || $timestamp->lt(now()->subMinutes(5))
        ) {
            throw ValidationException::withMessages([
                'verified_at' =>
                    'The payment evidence requires fresh verification.',
            ]);
        }

        return $timestamp;
    }

    /*
    |--------------------------------------------------------------------------
    | Database Transaction Requirement
    |--------------------------------------------------------------------------
    */

    public function ensureActiveTransaction(): void
    {
        if (DB::transactionLevel() < 1) {
            throw new LogicException(
                'Website template settlement requires an active database transaction.'
            );
        }
    }

    /*
    |--------------------------------------------------------------------------
    | Revalidate Locked Purchase
    |--------------------------------------------------------------------------
    |
    | Call this after acquiring the database row lock.
    |
    */

    public function assertMatchesPurchase(
        WebsiteTemplatePurchase $purchase
    ): void {
        $this->ensureActiveTransaction();

        self::ensurePurchaseIntegrity($purchase);

        self::ensureEvidenceIntegrity(
            $purchase,
            $this->evidence
        );

        self::parseVerifiedAt(
            $this->evidence['verified_at']
        );

        if (
            (int) $purchase->id !== $this->purchaseId

            || (int) $purchase->store_id !== $this->storeId

            || (int) $purchase->website_template_id
                !== $this->templateId

            || (int) $purchase->website_template_version_id
                !== $this->versionId

            || (int) $purchase->website_template_price_id
                !== $this->priceId

            || $purchase->reference
                !== $this->purchaseReference

            || $purchase->currency !== $this->currency

            || $purchase->livemode !== $this->livemode

            || $purchase->subtotal_minor
                !== $this->subtotalMinor

            || $purchase->discount_minor
                !== $this->discountMinor

            || $purchase->tax_minor
                !== $this->taxMinor

            || $purchase->total_minor
                !== $this->totalMinor
        ) {
            throw ValidationException::withMessages([
                'purchase' =>
                    'The original purchase information has changed.',
            ]);
        }

        $pricingFingerprint = self::fingerprint(
            $purchase->pricing_snapshot
        );

        if (!hash_equals(
            $this->pricingFingerprint,
            $pricingFingerprint
        )) {
            throw ValidationException::withMessages([
                'pricing_snapshot' =>
                    'The original pricing snapshot has changed.',
            ]);
        }

        $paymentFingerprint =
            self::buildPaymentFingerprint(
                $purchase,
                $this->evidence
            );

        if (!hash_equals(
            $this->paymentFingerprint,
            $paymentFingerprint
        )) {
            throw ValidationException::withMessages([
                'payment' =>
                    'The payment evidence is inconsistent.',
            ]);
        }

        if (
            $purchase->status
                === WebsiteTemplatePurchase::STATUS_PAID
            && $purchase->paid_at->getTimestamp()
                !== $this->settlementAt->getTimestamp()
        ) {
            throw ValidationException::withMessages([
                'paid_at' =>
                    'The existing settlement timestamp has changed.',
            ]);
        }
    }

    /*
    |--------------------------------------------------------------------------
    | Payment Evidence Access
    |--------------------------------------------------------------------------
    */

    public function paymentEvidence(): array
    {
        return $this->evidence;
    }

    public function checkoutSessionId(): string
    {
        return $this->evidence[
            'stripe_checkout_session_id'
        ];
    }

    public function paymentIntentId(): string
    {
        return $this->evidence[
            'stripe_payment_intent_id'
        ];
    }

    public function chargeId(): string
    {
        return $this->evidence[
            'stripe_charge_id'
        ];
    }

    public function customerId(): ?string
    {
        return $this->evidence[
            'stripe_customer_id'
        ];
    }

    public function amountPaidMinor(): int
    {
        return $this->evidence[
            'amount_paid_minor'
        ];
    }

    public function feeMinor(): ?int
    {
        return $this->evidence[
            'fee_minor'
        ];
    }

    public function requiresFeeReconciliation(): bool
    {
        return $this->evidence[
            'fee_reconciliation_required'
        ];
    }

    public function paymentMethod(): string
    {
        return $this->evidence[
            'payment_method'
        ];
    }

    public function netRevenueMinor(): ?int
    {
        $fee = $this->feeMinor();

        if ($fee === null) {
            return null;
        }

        return $this->amountPaidMinor() - $fee;
    }

    /*
    |--------------------------------------------------------------------------
    | Deterministic Settlement Identifier
    |--------------------------------------------------------------------------
    */

    public function settlementKey(): string
    {
        return implode(':', [
            'ivision',
            'website-template',
            'test',
            (string) $this->purchaseId,
            'settlement',
        ]);
    }

    /*
    |--------------------------------------------------------------------------
    | Payment Fingerprint
    |--------------------------------------------------------------------------
    |
    | Used for consistency checking and reconciliation.
    | This is not a cryptographic authorisation mechanism.
    |
    */

    private static function buildPaymentFingerprint(
        WebsiteTemplatePurchase $purchase,
        array $evidence
    ): string {
        return self::fingerprint([
            'schema_version' =>
                self::SCHEMA_VERSION,

            'purchase_id' =>
                (int) $purchase->id,

            'purchase_reference' =>
                $purchase->reference,

            'store_id' =>
                (int) $purchase->store_id,

            'website_template_id' =>
                (int) $purchase->website_template_id,

            'website_template_version_id' =>
                (int) $purchase->website_template_version_id,

            'website_template_price_id' =>
                (int) $purchase->website_template_price_id,

            'stripe_checkout_session_id' =>
                $evidence['stripe_checkout_session_id'],

            'stripe_payment_intent_id' =>
                $evidence['stripe_payment_intent_id'],

            'stripe_charge_id' =>
                $evidence['stripe_charge_id'],

            'currency' =>
                $evidence['currency'],

            'amount_paid_minor' =>
                $evidence['amount_paid_minor'],

            'livemode' =>
                $evidence['livemode'],
        ]);
    }

    /*
    |--------------------------------------------------------------------------
    | Canonical Fingerprinting
    |--------------------------------------------------------------------------
    */

    private static function fingerprint(
        array $data
    ): string {
        return hash(
            'sha256',
            json_encode(
                self::canonicalise($data),
                JSON_THROW_ON_ERROR
                | JSON_PRESERVE_ZERO_FRACTION
            )
        );
    }

    private static function canonicalise(
        array $data
    ): array {
        if (!array_is_list($data)) {
            ksort($data, SORT_STRING);
        }

        foreach ($data as $key => $value) {
            if (is_array($value)) {
                $data[$key] = self::canonicalise(
                    $value
                );
            }
        }

        return $data;
    }

    /*
    |--------------------------------------------------------------------------
    | Settlement Metadata
    |--------------------------------------------------------------------------
    */

    public function settlementMetadata(): array
    {
        return [
            'settlement_schema_version' =>
                self::SCHEMA_VERSION,

            'settlement_key' =>
                $this->settlementKey(),

            'settlement_context_fingerprint' =>
                $this->paymentFingerprint,

            'pricing_fingerprint' =>
                $this->pricingFingerprint,

            'payment_provider' =>
                self::PROVIDER,

            'settlement_at' =>
                $this->settlementAt->toIso8601String(),

            'payment_verified_at' =>
                $this->verifiedAt->toIso8601String(),

            'fee_known' =>
                $this->feeMinor() !== null,

            'fee_reconciliation_required' =>
                $this->requiresFeeReconciliation(),

            'financial_owner' =>
                'platform',

            'livemode' =>
                $this->livemode,
        ];
    }

    /*
    |--------------------------------------------------------------------------
    | Administrative Settlement Summary
    |--------------------------------------------------------------------------
    */

    public function summary(): array
    {
        return [
            'purchase_id' =>
                $this->purchaseId,

            'purchase_reference' =>
                $this->purchaseReference,

            'store_id' =>
                $this->storeId,

            'website_template_id' =>
                $this->templateId,

            'website_template_version_id' =>
                $this->versionId,

            'website_template_price_id' =>
                $this->priceId,

            'currency' =>
                $this->currency,

            'subtotal_minor' =>
                $this->subtotalMinor,

            'discount_minor' =>
                $this->discountMinor,

            'tax_minor' =>
                $this->taxMinor,

            'total_minor' =>
                $this->totalMinor,

            'amount_paid_minor' =>
                $this->amountPaidMinor(),

            'fee_minor' =>
                $this->feeMinor(),

            'net_revenue_minor' =>
                $this->netRevenueMinor(),

            'fee_reconciliation_required' =>
                $this->requiresFeeReconciliation(),

            'payment_method' =>
                $this->paymentMethod(),

            'settlement_key' =>
                $this->settlementKey(),

            'settlement_at' =>
                $this->settlementAt->toIso8601String(),

            'verified_at' =>
                $this->verifiedAt->toIso8601String(),

            'livemode' =>
                $this->livemode,

            'settlement_context_validated' =>
                true,

            'independent_provider_verification_performed_by_context' =>
                false,

            'settlement_authorised_by_context' =>
                false,
        ];
    }
}