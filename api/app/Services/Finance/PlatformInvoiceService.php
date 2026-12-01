<?php

namespace App\Services\Finance;

use App\Models\PlatformInvoice;
use App\Models\WebsiteTemplatePurchase;
use App\Models\WebsiteTemplate;
use App\Models\Store;
use App\Models\User;
use App\Models\PlatformTaxRate;
use App\Models\StoreSubscription;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class PlatformInvoiceService
{
    public const WEBSITE_TEMPLATE_INVOICE_TYPE =
        'service';

    public const WEBSITE_TEMPLATE_SOURCE =
        'website_template_purchase';

    public const WEBSITE_TEMPLATE_RECONCILE_PERMISSION =
        'website_templates.purchases.reconcile';
    public function paginate(
        array $filters = []
    ): LengthAwarePaginator {

        $query = PlatformInvoice::query();

        foreach ([
            'status',
            'type',
            'store_id',
            'store_subscription_id',
        ] as $field) {

            if (!empty($filters[$field])) {
                $query->where($field, $filters[$field]);
            }
        }

        $query->where(
            'livemode',
            filter_var(
                $filters['livemode'] ?? false,
                FILTER_VALIDATE_BOOLEAN
            )
        );

        if (!empty($filters['currency'])) {
            $query->where(
                'currency',
                strtolower($filters['currency'])
            );
        }

        if (!empty($filters['from'])) {
            $query->whereDate(
                'issued_at',
                '>=',
                $filters['from']
            );
        }

        if (!empty($filters['to'])) {
            $query->whereDate(
                'issued_at',
                '<=',
                $filters['to']
            );
        }

        if (!empty($filters['q'])) {
            $query->where(
                'invoice_number',
                'like',
                '%' . trim($filters['q']) . '%'
            );
        }

        return $query
            ->latest('id')
            ->paginate(
                max(
                    1,
                    min(
                        (int) ($filters['per_page'] ?? 25),
                        100
                    )
                )
            );
    }

    public function find(int $id): PlatformInvoice
    {
        return PlatformInvoice::query()
            ->with([
                'items',
                'payments',
                'creditNotes',
            ])
            ->findOrFail($id);
    }

    public function createDraft(
        array $data
    ): PlatformInvoice {

        $validated = Validator::make($data, [

            'store_id' => [
                'required',
                'integer',
                'exists:stores,id',
            ],

            'store_subscription_id' => [
                'nullable',
                'integer',
                'exists:store_subscriptions,id',
            ],

            'type' => [
                'required',
                Rule::in(PlatformInvoice::TYPES),
            ],

            'currency' => [
                'required',
                'regex:/^[a-zA-Z]{3}$/',
            ],

            'livemode' => [
                'required',
                'boolean',
            ],

            'billing_details' => [
                'nullable',
                'array',
            ],

            'notes' => [
                'nullable',
                'string',
                'max:5000',
            ],

            'due_at' => [
                'nullable',
                'date',
            ],

            'period_start' => [
                'nullable',
                'date',
            ],

            'period_end' => [
                'nullable',
                'date',
                'after_or_equal:period_start',
            ],

        ])->validate();

        if (!empty($validated['store_subscription_id'])) {

            $subscription = StoreSubscription::findOrFail(
                $validated['store_subscription_id']
            );

            if (
                (int) $subscription->store_id
                !== (int) $validated['store_id']
            ) {
                throw ValidationException::withMessages([
                    'store_subscription_id' =>
                        'The subscription does not belong to this business.',
                ]);
            }
        }

        return PlatformInvoice::create(
            array_merge($validated, [

                'invoice_number' => 'INV-'
                    . now()->format('Ymd')
                    . '-'
                    . strtoupper((string) Str::ulid()),

                'currency' =>
                    strtolower($validated['currency']),

                'status' => 'draft',

                'subtotal_minor' => 0,

                'discount_minor' => 0,

                'tax_minor' => 0,

                'total_minor' => 0,

                'amount_paid_minor' => 0,

                'amount_due_minor' => 0,
            ])
        );
    }

    public function addItem(
        int $invoiceId,
        array $data
    ): PlatformInvoice {

        $validated = Validator::make($data, [

            'type' => [
                'required',
                Rule::in(PlatformInvoice::TYPES),
            ],

            'description' => [
                'required',
                'string',
                'max:255',
            ],

            'quantity' => [
                'required',
                'integer',
                'min:1',
                'max:10000',
            ],

            'unit_price_minor' => [
                'required',
                'integer',
                'min:0',
                'max:999999999',
            ],

            'discount_minor' => [
                'nullable',
                'integer',
                'min:0',
            ],

            'platform_tax_rate_id' => [
                'nullable',
                'integer',
                'exists:platform_tax_rates,id',
            ],

        ])->validate();

        return DB::transaction(function () use (
            $invoiceId,
            $validated
        ) {

            $invoice = PlatformInvoice::query()
                ->lockForUpdate()
                ->findOrFail($invoiceId);

            $this->ensureDraft($invoice);

            $subtotal =
                (int) $validated['quantity']
                * (int) $validated['unit_price_minor'];

            $discount =
                (int) ($validated['discount_minor'] ?? 0);

            if ($discount > $subtotal) {
                throw ValidationException::withMessages([
                    'discount_minor' =>
                        'The discount cannot exceed the item subtotal.',
                ]);
            }

            $taxPercentage = '0.00';

            $taxAmount = 0;

            $taxableAmount = $subtotal - $discount;

            if (!empty($validated['platform_tax_rate_id'])) {

                $rate = PlatformTaxRate::query()
                    ->active()
                    ->findOrFail(
                        $validated['platform_tax_rate_id']
                    );

                $taxPercentage = $rate->percentage;

                $parts = explode(
                    '.',
                    (string) $taxPercentage
                );

                $basisPoints =
                    ((int) $parts[0] * 100)
                    + (int) str_pad(
                        $parts[1] ?? '',
                        2,
                        '0'
                    );

                if ($rate->is_inclusive) {

                    $denominator = 10000 + $basisPoints;

                    $taxAmount = intdiv(
                        ($taxableAmount * $basisPoints)
                        + intdiv($denominator, 2),
                        $denominator
                    );

                } else {

                    $taxAmount = intdiv(
                        ($taxableAmount * $basisPoints)
                        + 5000,
                        10000
                    );
                }

                $total = $rate->is_inclusive
                    ? $taxableAmount
                    : $taxableAmount + $taxAmount;

            } else {

                $total = $taxableAmount;
            }

            $invoice->items()->create([

                'platform_tax_rate_id' =>
                    $validated['platform_tax_rate_id']
                    ?? null,

                'type' => $validated['type'],

                'description' =>
                    $validated['description'],

                'quantity' => $validated['quantity'],

                'unit_price_minor' =>
                    $validated['unit_price_minor'],

                'subtotal_minor' => $subtotal,

                'discount_minor' => $discount,

                'tax_percentage' => $taxPercentage,

                'tax_minor' => $taxAmount,

                'total_minor' => $total,

                'metadata' => [
                    'tax_inclusive' =>
                        isset($rate)
                            ? $rate->is_inclusive
                            : false,
                ],
            ]);

            return $this->recalculate($invoice);

        }, 3);
    }

    public function removeItem(
        int $invoiceId,
        int $itemId
    ): PlatformInvoice {

        return DB::transaction(function () use (
            $invoiceId,
            $itemId
        ) {

            $invoice = PlatformInvoice::query()
                ->lockForUpdate()
                ->findOrFail($invoiceId);

            $this->ensureDraft($invoice);

            $invoice->items()
                ->findOrFail($itemId)
                ->delete();

            return $this->recalculate($invoice);

        }, 3);
    }

    public function issue(int $id): PlatformInvoice
    {
        return DB::transaction(function () use ($id) {

            $invoice = PlatformInvoice::query()
                ->lockForUpdate()
                ->findOrFail($id);

            $this->ensureDraft($invoice);

            if (!$invoice->items()->exists()) {
                throw ValidationException::withMessages([
                    'invoice' =>
                        'An invoice must contain at least one item.',
                ]);
            }

            $invoice = $this->recalculate($invoice);

            if (
                $invoice->due_at
                && $invoice->due_at->lt(now()->startOfDay())
            ) {
                throw ValidationException::withMessages([
                    'due_at' =>
                        'The payment due date cannot be in the past.',
                ]);
            }

            $invoice->update([

                'status' =>
                    $invoice->total_minor === 0
                        ? 'paid'
                        : 'open',

                'issued_at' => now(),

                'due_at' =>
                    $invoice->due_at
                    ?? now()->addDays(14),

                'paid_at' =>
                    $invoice->total_minor === 0
                        ? now()
                        : null,
            ]);

            return $invoice->refresh()->load('items');

        }, 3);
    }

    public function void(int $id): PlatformInvoice
    {
        return DB::transaction(function () use ($id) {

            $invoice = PlatformInvoice::query()
                ->lockForUpdate()
                ->findOrFail($id);

            $this->ensureInvoiceNotLinkedToTemplatePurchase(
                $invoice
            );

            if (
                !in_array(
                    $invoice->status,
                    ['draft', 'open', 'overdue'],
                    true
                )
                || $invoice->amount_paid_minor > 0
                || $invoice->payments()->exists()
                || $invoice->creditNotes()->exists()
                || $invoice->stripe_invoice_id !== null
            ) {
                throw ValidationException::withMessages([
                    'invoice' =>
                        'This invoice cannot be voided locally.',
                ]);
            }

            $invoice->update([
                'status' => 'void',
                'voided_at' => now(),
                'amount_due_minor' => 0,
            ]);

            return $invoice->refresh();

        }, 3);
    }

    private function recalculate(
        PlatformInvoice $invoice
    ): PlatformInvoice {

        $items = $invoice->items()->get();

        $subtotal = (int) $items->sum('subtotal_minor');

        $discount = (int) $items->sum('discount_minor');

        $tax = (int) $items->sum('tax_minor');

        $total = (int) $items->sum('total_minor');

        $invoice->update([

            'subtotal_minor' => $subtotal,

            'discount_minor' => $discount,

            'tax_minor' => $tax,

            'total_minor' => $total,

            'amount_due_minor' => max(
                0,
                $total - $invoice->amount_paid_minor
            ),
        ]);

        return $invoice->refresh()->load('items');
    }

    private function ensureDraft(
        PlatformInvoice $invoice
    ): void {

        $this->ensureInvoiceNotLinkedToTemplatePurchase(
            $invoice
        );

        if (
            $invoice->status !== 'draft'
            || $invoice->stripe_invoice_id !== null
        ) {
            throw ValidationException::withMessages([
                'invoice' =>
                    'Only locally managed draft invoices can be modified.',
            ]);
        }
    }


    /*
    |--------------------------------------------------------------------------
    | Website Template Purchase Invoice Validation
    |--------------------------------------------------------------------------
    |
    | Website template purchases are standalone platform
    | services rather than subscription payments.
    |
    | Existing subscription invoice behaviour is preserved.
    |
    */

    protected function ensureWebsiteTemplatePurchaseIntegrity(
        WebsiteTemplatePurchase $purchase
    ): void {
        if (
            !$purchase->exists
            || !$purchase->usesStripe()
            || !$purchase->hasValidFinancialAmounts()
            || !$purchase->hasConsistentTemplateReferences()
            || !$purchase->hasPricingSnapshot()
            || $purchase->total_minor <= 0
            || $purchase->refunded_minor !== 0
            || $purchase->tax_minor !== 0
            || $purchase->subtotal_minor > 999999999
        ) {
            throw ValidationException::withMessages([
                'purchase' =>
                    'The website template purchase contains inconsistent financial information.',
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
                    'The purchase status requires financial reconciliation.',
            ]);
        }

        if (
            $purchase->livemode !== false
            || config('website_templates.livemode') !== false
        ) {
            throw ValidationException::withMessages([
                'livemode' =>
                    'Website template invoice integration is restricted to test mode.',
            ]);
        }

        if (
            !preg_match(
                '/^[a-z]{3}$/D',
                $purchase->currency
            )
        ) {
            throw ValidationException::withMessages([
                'currency' =>
                    'The purchase currency is invalid.',
            ]);
        }

        $snapshot = $purchase->pricing_snapshot ?? [];

        if (
            ($snapshot['website_template_id'] ?? null)
                !== $purchase->website_template_id
            || ($snapshot['website_template_price_id'] ?? null)
                !== $purchase->website_template_price_id
            || ($snapshot['currency'] ?? null)
                !== $purchase->currency
            || ($snapshot['livemode'] ?? null)
                !== false
            || ($snapshot['original_price_minor'] ?? null)
                !== $purchase->subtotal_minor
            || ($snapshot['discount_minor'] ?? null)
                !== $purchase->discount_minor
            || ($snapshot['effective_price_minor'] ?? null)
                !== $purchase->total_minor
        ) {
            throw ValidationException::withMessages([
                'pricing_snapshot' =>
                    'The purchase pricing snapshot does not match its financial amounts.',
            ]);
        }
    }

    /*
    |--------------------------------------------------------------------------
    | Website Template Invoice Description
    |--------------------------------------------------------------------------
    */

    protected function buildWebsiteTemplateInvoiceDescription(
        WebsiteTemplatePurchase $purchase
    ): string {
        $metadata = $purchase->metadata ?? [];

        $templateName =
            $metadata['template_name']
                ?? $purchase->template?->name
                ?? 'Website template';

        $version =
            $metadata['version']
                ?? $purchase->templateVersion?->version
                ?? 'Unknown';

        return Str::limit(
            'IVISION Website Template - '
                . $templateName
                . ' (Version '
                . $version
                . ')',
            255,
            ''
        );
    }

    /*
    |--------------------------------------------------------------------------
    | Website Template Invoice Draft Data
    |--------------------------------------------------------------------------
    */

    protected function buildWebsiteTemplateInvoiceData(
        WebsiteTemplatePurchase $purchase
    ): array {
        return [
            'store_id' =>
                $purchase->store_id,

            'store_subscription_id' =>
                null,

            'type' =>
                self::WEBSITE_TEMPLATE_INVOICE_TYPE,

            'currency' =>
                $purchase->currency,

            'livemode' =>
                false,

            'billing_details' =>
                null,

            'notes' =>
                'IVISION website template purchase: '
                    . $purchase->reference
                    . '. Test-mode transaction. '
                    . 'Tax treatment has not been finalised.',
        ];
    }

    /*
    |--------------------------------------------------------------------------
    | Website Template Invoice Item Data
    |--------------------------------------------------------------------------
    */

    protected function buildWebsiteTemplateInvoiceItemData(
        WebsiteTemplatePurchase $purchase
    ): array {
        return [
            'type' =>
                self::WEBSITE_TEMPLATE_INVOICE_TYPE,

            'description' =>
                $this->buildWebsiteTemplateInvoiceDescription(
                    $purchase
                ),

            'quantity' =>
                1,

            'unit_price_minor' =>
                $purchase->subtotal_minor,

            'discount_minor' =>
                $purchase->discount_minor,

            'platform_tax_rate_id' =>
                null,
        ];
    }

    /*
    |--------------------------------------------------------------------------
    | Website Template Invoice Association Validation
    |--------------------------------------------------------------------------
    */

    protected function ensureWebsiteTemplateInvoiceAssociation(
        WebsiteTemplatePurchase $purchase,
        PlatformInvoice $invoice
    ): void {
        if (
            (int) $purchase->platform_invoice_id
                !== (int) $invoice->id
            || (int) $invoice->store_id
                !== $purchase->store_id
            || $invoice->store_subscription_id !== null
            || $invoice->stripe_invoice_id !== null
            || $invoice->type
                !== self::WEBSITE_TEMPLATE_INVOICE_TYPE
            || $invoice->currency
                !== $purchase->currency
            || $invoice->livemode
                !== $purchase->livemode
        ) {
            throw ValidationException::withMessages([
                'invoice' =>
                    'The invoice does not belong to this website template purchase.',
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
                    'The invoice is linked to multiple website template purchases.',
            ]);
        }

        if (
            $invoice->payments()->exists()
            || $invoice->creditNotes()->exists()
        ) {
            throw ValidationException::withMessages([
                'invoice' =>
                    'The invoice contains existing payment or credit records requiring reconciliation.',
            ]);
        }
    }

    /*
    |--------------------------------------------------------------------------
    | Website Template Invoice Amount Validation
    |--------------------------------------------------------------------------
    */

    protected function ensureWebsiteTemplateInvoiceAmounts(
        WebsiteTemplatePurchase $purchase,
        PlatformInvoice $invoice
    ): void {
        if (
            $invoice->subtotal_minor
                !== $purchase->subtotal_minor
            || $invoice->discount_minor
                !== $purchase->discount_minor
            || $invoice->tax_minor
                !== $purchase->tax_minor
            || $invoice->total_minor
                !== $purchase->total_minor
        ) {
            throw ValidationException::withMessages([
                'invoice' =>
                    'The invoice amounts do not match the original purchase.',
            ]);
        }

        $items = $invoice->items()->get();

        if ($items->count() !== 1) {
            throw ValidationException::withMessages([
                'invoice_items' =>
                    'A website template invoice must contain exactly one purchase item.',
            ]);
        }

        $item = $items->first();

        if (
            $item->type
                !== self::WEBSITE_TEMPLATE_INVOICE_TYPE
            || (int) $item->quantity !== 1
            || (int) $item->unit_price_minor
                !== $purchase->subtotal_minor
            || (int) $item->subtotal_minor
                !== $purchase->subtotal_minor
            || (int) $item->discount_minor
                !== $purchase->discount_minor
            || (int) $item->tax_minor
                !== $purchase->tax_minor
            || (int) $item->total_minor
                !== $purchase->total_minor
            || $item->platform_tax_rate_id !== null
        ) {
            throw ValidationException::withMessages([
                'invoice_items' =>
                    'The invoice item does not match the website template purchase.',
            ]);
        }
    }

    /*
    |--------------------------------------------------------------------------
    | Internal Website Template Invoice Preparation
    |--------------------------------------------------------------------------
    |
    | This method is deliberately protected.
    |
    | It must only be integrated into a trusted settlement
    | workflow after independent payment verification.
    |
    | It creates a draft, not a paid invoice.
    |
    */

    protected function prepareWebsiteTemplateInvoice(
        int $purchaseId
    ): PlatformInvoice {
        $existing = WebsiteTemplatePurchase::query()
            ->findOrFail($purchaseId);

        return DB::transaction(function () use (
            $purchaseId,
            $existing
        ) {
            WebsiteTemplate::query()
                ->lockForUpdate()
                ->findOrFail(
                    $existing->website_template_id
                );

            Store::query()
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

            $this->ensureWebsiteTemplatePurchaseIntegrity(
                $purchase
            );

            if ($purchase->platform_invoice_id !== null) {
                $invoice = PlatformInvoice::query()
                    ->lockForUpdate()
                    ->findOrFail(
                        $purchase->platform_invoice_id
                    );

                $this->ensureWebsiteTemplateInvoiceAssociation(
                    $purchase,
                    $invoice
                );

                $this->ensureWebsiteTemplateInvoiceAmounts(
                    $purchase,
                    $invoice
                );

                if (
                    $invoice->status !== 'draft'
                    || $invoice->amount_paid_minor !== 0
                    || $invoice->amount_due_minor
                        !== $invoice->total_minor
                ) {
                    throw ValidationException::withMessages([
                        'invoice' =>
                            'The existing invoice requires settlement reconciliation.',
                    ]);
                }

                return $invoice->load('items');
            }

            if (
                $purchase->status
                    === WebsiteTemplatePurchase::STATUS_PAID
                || $purchase->amount_paid_minor !== 0
            ) {
                throw ValidationException::withMessages([
                    'purchase' =>
                        'An already paid purchase requires manual invoice reconciliation.',
                ]);
            }

            $invoice = $this->createDraft(
                $this->buildWebsiteTemplateInvoiceData(
                    $purchase
                )
            );

            $invoice = $this->addItem(
                $invoice->id,
                $this->buildWebsiteTemplateInvoiceItemData(
                    $purchase
                )
            );

            $purchase->update([
                'platform_invoice_id' =>
                    $invoice->id,
            ]);

            $purchase->refresh();

            $this->ensureWebsiteTemplateInvoiceAssociation(
                $purchase,
                $invoice
            );

            $this->ensureWebsiteTemplateInvoiceAmounts(
                $purchase,
                $invoice
            );

            return $invoice->refresh()->load('items');

        }, 3);
    }

    /*
    |--------------------------------------------------------------------------
    | Administrative Website Template Invoice Preview
    |--------------------------------------------------------------------------
    |
    | Read-only operation.
    |
    | No invoice, payment, revenue or licence is created.
    |
    */

    public function getWebsiteTemplateInvoicePreview(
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

        $this->ensureWebsiteTemplatePurchaseIntegrity(
            $purchase
        );

        $invoice = null;

        if ($purchase->platform_invoice_id !== null) {
            $invoice = PlatformInvoice::query()
                ->findOrFail(
                    $purchase->platform_invoice_id
                );

            $this->ensureWebsiteTemplateInvoiceAssociation(
                $purchase,
                $invoice
            );

            $this->ensureWebsiteTemplateInvoiceAmounts(
                $purchase,
                $invoice
            );
        }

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

            'invoice_type' =>
                self::WEBSITE_TEMPLATE_INVOICE_TYPE,

            'source_type' =>
                self::WEBSITE_TEMPLATE_SOURCE,

            'currency' =>
                $purchase->currency,

            'subtotal_minor' =>
                $purchase->subtotal_minor,

            'discount_minor' =>
                $purchase->discount_minor,

            'tax_minor' =>
                $purchase->tax_minor,

            'total_minor' =>
                $purchase->total_minor,

            'invoice_data' =>
                $this->buildWebsiteTemplateInvoiceData(
                    $purchase
                ),

            'invoice_item' =>
                $this->buildWebsiteTemplateInvoiceItemData(
                    $purchase
                ),

            'existing_invoice_id' =>
                $invoice?->id,

            'existing_invoice_number' =>
                $invoice?->invoice_number,

            'existing_invoice_status' =>
                $invoice?->status,

            'livemode' =>
                false,

            'tax_calculation_pending' =>
                true,

            'billing_details_verified' =>
                false,

            'payment_verified' =>
                false,

            'invoice_creation_authorised' =>
                false,

            'settlement_authorised' =>
                false,

            'financial_records_modified' =>
                false,
        ];
    }

    /*
    |--------------------------------------------------------------------------
    | Website Template Invoice Settlement Safety Gate
    |--------------------------------------------------------------------------
    */

    public function isWebsiteTemplateInvoiceSettlementEnabled(): bool
    {
        return false;
    }

    /*
    |--------------------------------------------------------------------------
    | Website Template Invoice Integration Readiness
    |--------------------------------------------------------------------------
    */

    public function getWebsiteTemplateInvoiceReadiness(): array
    {
        return [
            'service' =>
                self::class,

            'invoice_type' =>
                self::WEBSITE_TEMPLATE_INVOICE_TYPE,

            'source_type' =>
                self::WEBSITE_TEMPLATE_SOURCE,

            'standalone_invoice_structure_implemented' =>
                true,

            'purchase_integrity_validation_implemented' =>
                true,

            'invoice_data_preparation_implemented' =>
                true,

            'invoice_item_preparation_implemented' =>
                true,

            'invoice_association_validation_implemented' =>
                true,

            'invoice_amount_validation_implemented' =>
                true,

            'duplicate_invoice_prevention_implemented' =>
                true,

            'database_transaction_protection_implemented' =>
                true,

            'administrative_invoice_preview_implemented' =>
                true,

            'payment_environment_validation_implemented' =>
                true,

            'verified_payment_integration_complete' =>
                false,

            'standalone_payment_recording_complete' =>
                false,

            'platform_revenue_integration_complete' =>
                false,

            'processing_fee_integration_complete' =>
                false,

            'financial_reconciliation_complete' =>
                false,

            'billing_details_integration_complete' =>
                false,

            'tax_integration_complete' =>
                false,

            'refund_integration_complete' =>
                false,

            'automated_integration_tests_passed' =>
                false,

            'invoice_settlement_enabled' =>
                $this->isWebsiteTemplateInvoiceSettlementEnabled(),

            'live_payments_enabled' =>
                false,

            'production_ready' =>
                false,
        ];
    }



    /*
    |--------------------------------------------------------------------------
    | Purchase-Linked Invoice Protection
    |--------------------------------------------------------------------------
    |
    | Ordinary invoice editing, issuance and cancellation
    | must not modify website template purchase invoices.
    |
    | These invoices are managed through the dedicated
    | purchase settlement and reconciliation workflows.
    |
    */

    protected function ensureInvoiceNotLinkedToTemplatePurchase(
        PlatformInvoice $invoice
    ): void {
        $linkedPurchase = WebsiteTemplatePurchase::query()
            ->where(
                'platform_invoice_id',
                $invoice->id
            )
            ->exists();

        if ($linkedPurchase) {
            throw ValidationException::withMessages([
                'invoice' =>
                    'This invoice belongs to a website template purchase and must be managed through its dedicated financial workflow.',
            ]);
        }
    }

    /*
    |--------------------------------------------------------------------------
    | Internal Invoice Settlement Transaction Requirement
    |--------------------------------------------------------------------------
    */

    protected function ensureWebsiteTemplateSettlementTransaction(): void
    {
        if (DB::transactionLevel() < 1) {
            throw new \LogicException(
                'Website template invoice settlement requires an active database transaction.'
            );
        }
    }

    /*
    |--------------------------------------------------------------------------
    | Internal Invoice Payment Evidence Validation
    |--------------------------------------------------------------------------
    |
    | This validates the structure and consistency of
    | payment evidence.
    |
    | It is not independent proof of payment.
    |
    | Evidence must eventually originate from the
    | trusted Stripe verification workflow.
    |
    */

    protected function ensureWebsiteTemplateInvoicePaymentEvidence(
        WebsiteTemplatePurchase $purchase,
        array $evidence
    ): void {
        $this->ensureWebsiteTemplatePurchaseIntegrity(
            $purchase
        );

        if (
            $purchase->currency !== 'gbp'
            || ($evidence['currency'] ?? null)
                !== $purchase->currency
            || ($evidence['livemode'] ?? null)
                !== false
            || ($evidence['amount_paid_minor'] ?? null)
                !== (int) $purchase->total_minor
        ) {
            throw ValidationException::withMessages([
                'payment' =>
                    'The payment evidence does not match the invoice currency, amount or environment.',
            ]);
        }

        $references = [
            'stripe_checkout_session_id' => 'cs_test_',
            'stripe_payment_intent_id' => 'pi_',
            'stripe_charge_id' => 'ch_',
        ];

        foreach ($references as $field => $prefix) {
            $value = $evidence[$field] ?? null;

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
                        'The Stripe payment reference is invalid.',
                ]);
            }

            $storedReference = $purchase->{$field};

            if (
                $storedReference !== null
                && $storedReference !== $value
            ) {
                throw ValidationException::withMessages([
                    $field =>
                        'The payment reference conflicts with the original purchase.',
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
                    'The purchase does not contain the matching Stripe checkout session.',
            ]);
        }

        if (
            $purchase->status
                === WebsiteTemplatePurchase::STATUS_PAID
            && (
                !$purchase->isFullyPaid()
                || $purchase->paid_at === null
                || $purchase->stripe_payment_intent_id
                    !== $evidence['stripe_payment_intent_id']
                || $purchase->stripe_charge_id
                    !== $evidence['stripe_charge_id']
            )
        ) {
            throw ValidationException::withMessages([
                'purchase' =>
                    'The existing paid purchase requires financial reconciliation.',
            ]);
        }

        if (
            $purchase->status
                !== WebsiteTemplatePurchase::STATUS_PAID
            && $purchase->amount_paid_minor !== 0
        ) {
            throw ValidationException::withMessages([
                'purchase' =>
                    'The unsettled purchase contains unexpected payment amounts.',
            ]);
        }
    }

    /*
    |--------------------------------------------------------------------------
    | Paid Invoice Consistency Validation
    |--------------------------------------------------------------------------
    */

    protected function ensureSettledWebsiteTemplateInvoice(
        WebsiteTemplatePurchase $purchase,
        PlatformInvoice $invoice
    ): void {
        $this->ensureWebsiteTemplateInvoiceAssociation(
            $purchase,
            $invoice
        );

        $this->ensureWebsiteTemplateInvoiceAmounts(
            $purchase,
            $invoice
        );

        if (
            $invoice->status !== 'paid'
            || $invoice->amount_paid_minor
                !== $purchase->total_minor
            || $invoice->amount_due_minor !== 0
            || $invoice->issued_at === null
            || $invoice->paid_at === null
            || $invoice->voided_at !== null
        ) {
            throw ValidationException::withMessages([
                'invoice' =>
                    'The settled invoice contains inconsistent payment information.',
            ]);
        }
    }

    /*
    |--------------------------------------------------------------------------
    | Internal Website Template Invoice Settlement
    |--------------------------------------------------------------------------
    |
    | This method must only be called by the future
    | trusted atomic settlement orchestrator.
    |
    | It must not be exposed through a controller,
    | seller endpoint or ordinary invoice action.
    |
    | The settlement safety gate remains disabled.
    |
    */

    protected function settleWebsiteTemplateInvoice(
        int $purchaseId,
        array $evidence,
        \Carbon\CarbonInterface $paidAt
    ): PlatformInvoice {
        if (
            !$this->isWebsiteTemplateInvoiceSettlementEnabled()
        ) {
            throw ValidationException::withMessages([
                'settlement' =>
                    'Website template invoice settlement is not enabled.',
            ]);
        }

        $this->ensureWebsiteTemplateSettlementTransaction();

        $existing = WebsiteTemplatePurchase::query()
            ->findOrFail($purchaseId);

        WebsiteTemplate::query()
            ->lockForUpdate()
            ->findOrFail(
                $existing->website_template_id
            );

        Store::query()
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

        $this->ensureWebsiteTemplateInvoicePaymentEvidence(
            $purchase,
            $evidence
        );

        if (
            $paidAt->gt(now())
            || $purchase->created_at === null
            || $paidAt->lt($purchase->created_at)
        ) {
            throw ValidationException::withMessages([
                'paid_at' =>
                    'The verified payment timestamp is inconsistent.',
            ]);
        }

        /*
        |--------------------------------------------------------------------------
        | Existing Paid Invoice
        |--------------------------------------------------------------------------
        */

        if ($purchase->platform_invoice_id !== null) {
            $invoice = PlatformInvoice::query()
                ->lockForUpdate()
                ->findOrFail(
                    $purchase->platform_invoice_id
                );

            if ($invoice->status === 'paid') {
                $this->ensureSettledWebsiteTemplateInvoice(
                    $purchase,
                    $invoice
                );

                if (
                    !$purchase->isFullyPaid()
                    || $purchase->paid_at === null
                    || $invoice->paid_at->getTimestamp()
                        !== $paidAt->getTimestamp()
                    || $purchase->paid_at->getTimestamp()
                        !== $paidAt->getTimestamp()
                ) {
                    throw ValidationException::withMessages([
                        'invoice' =>
                            'The existing paid invoice requires settlement reconciliation.',
                    ]);
                }

                return $invoice->load('items');
            }
        }

        /*
        |--------------------------------------------------------------------------
        | Prepare Standalone Invoice
        |--------------------------------------------------------------------------
        */

        if (
            $purchase->status
                === WebsiteTemplatePurchase::STATUS_PAID
        ) {
            throw ValidationException::withMessages([
                'purchase' =>
                    'An already paid purchase requires manual reconciliation.',
            ]);
        }

        $invoice = $this->prepareWebsiteTemplateInvoice(
            $purchase->id
        );

        $purchase->refresh();

        $invoice = PlatformInvoice::query()
            ->lockForUpdate()
            ->findOrFail($invoice->id);

        $this->ensureWebsiteTemplateInvoiceAssociation(
            $purchase,
            $invoice
        );

        $this->ensureWebsiteTemplateInvoiceAmounts(
            $purchase,
            $invoice
        );

        if (
            $invoice->status !== 'draft'
            || $invoice->amount_paid_minor !== 0
            || $invoice->amount_due_minor
                !== $invoice->total_minor
            || $invoice->issued_at !== null
            || $invoice->paid_at !== null
            || $invoice->voided_at !== null
        ) {
            throw ValidationException::withMessages([
                'invoice' =>
                    'The invoice is not in a valid settlement state.',
            ]);
        }

        /*
        |--------------------------------------------------------------------------
        | Internal Invoice Issuance
        |--------------------------------------------------------------------------
        |
        | The ordinary issue() method is intentionally
        | not used because purchase-linked invoices
        | are protected from manual issuance.
        |
        */

        $invoice->update([
            'status' =>
                'open',

            'issued_at' =>
                now(),

            'due_at' =>
                now(),
        ]);

        /*
        |--------------------------------------------------------------------------
        | Record Verified Invoice Payment
        |--------------------------------------------------------------------------
        */

        $invoice->update([
            'status' =>
                'paid',

            'amount_paid_minor' =>
                $evidence['amount_paid_minor'],

            'amount_due_minor' =>
                0,

            'paid_at' =>
                $paidAt,
        ]);

        $invoice->refresh();

        $this->ensureSettledWebsiteTemplateInvoice(
            $purchase,
            $invoice
        );

        return $invoice->load('items');
    }

    /*
    |--------------------------------------------------------------------------
    | Invoice Settlement Integration Status
    |--------------------------------------------------------------------------
    */

    public function getWebsiteTemplateInvoiceSettlementStatus(): array
    {
        return [
            'service' =>
                self::class,

            'purchase_linked_invoice_edit_protection' =>
                true,

            'purchase_linked_invoice_issue_protection' =>
                true,

            'purchase_linked_invoice_void_protection' =>
                true,

            'internal_settlement_method_implemented' =>
                true,

            'payment_evidence_validation_implemented' =>
                true,

            'payment_timestamp_validation_implemented' =>
                true,

            'database_transaction_required' =>
                true,

            'paid_invoice_consistency_validation' =>
                true,

            'existing_paid_invoice_validation' =>
                true,

            'trusted_settlement_orchestrator_connected' =>
                false,

            'independent_stripe_verification_connected' =>
                false,

            'financial_reconciliation_complete' =>
                false,

            'financial_audit_integration_complete' =>
                false,

            'automated_integration_tests_passed' =>
                false,

            'settlement_enabled' =>
                $this->isWebsiteTemplateInvoiceSettlementEnabled(),

            'live_payments_enabled' =>
                false,

            'production_ready' =>
                false,
        ];
    }



    /*
    |--------------------------------------------------------------------------
    | IVISION Website Template Settlement Context Validation
    |--------------------------------------------------------------------------
    |
    | The settlement context represents the original purchase
    | and independently retrieved payment evidence.
    |
    | The context itself is not an authorisation token.
    |
    */

    protected function ensureInvoiceSettlementContext(
        WebsiteTemplateSettlementContext $context
    ): void {
        if (
            $context->livemode !== false
            || $context->currency !== 'gbp'
            || $context->purchaseId <= 0
            || $context->storeId <= 0
            || $context->templateId <= 0
            || $context->versionId <= 0
            || $context->priceId <= 0
            || $context->totalMinor <= 0
            || $context->taxMinor !== 0
            || $context->amountPaidMinor()
                !== $context->totalMinor
        ) {
            throw ValidationException::withMessages([
                'settlement' =>
                    'The invoice settlement context is invalid.',
            ]);
        }

        if (
            config(
                'website_templates.livemode',
                false
            ) !== false
        ) {
            throw new \LogicException(
                'Website template invoice settlement requires test mode.'
            );
        }

        $context->ensureActiveTransaction();

        $this->ensureWebsiteTemplateSettlementTransaction();

        $connection = DB::connection()->getName();

        $models = [
            new WebsiteTemplatePurchase(),
            new WebsiteTemplate(),
            new Store(),
            new PlatformInvoice(),
            new \App\Models\PlatformInvoiceItem(),
        ];

        foreach ($models as $model) {
            if (
                $model->getConnection()->getName()
                    !== $connection
            ) {
                throw new \LogicException(
                    'Invoice settlement models must share the same database connection.'
                );
            }
        }
    }

    /*
    |--------------------------------------------------------------------------
    | Lock Original Invoice Settlement Purchase
    |--------------------------------------------------------------------------
    |
    | Preserve the common settlement lock ordering:
    |
    | 1. Website template.
    | 2. Purchasing business.
    | 3. Original purchase.
    | 4. Platform invoice.
    |
    */

    protected function lockInvoiceSettlementPurchase(
        WebsiteTemplateSettlementContext $context
    ): WebsiteTemplatePurchase {
        $this->ensureInvoiceSettlementContext(
            $context
        );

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
                    'The original invoice purchase association has changed.',
            ]);
        }

        $context->assertMatchesPurchase(
            $purchase
        );

        $this->ensureWebsiteTemplatePurchaseIntegrity(
            $purchase
        );

        $this->ensureWebsiteTemplateInvoicePaymentEvidence(
            $purchase,
            $context->paymentEvidence()
        );

        if (
            $purchase->status
                !== WebsiteTemplatePurchase::STATUS_PAID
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
    | Invoice Settlement Interface Safety Gate
    |--------------------------------------------------------------------------
    |
    | Keep this interface disabled independently of the
    | existing invoice settlement safety gate.
    |
    | Do not enable until the trusted payment verification
    | and atomic settlement coordinator are fully connected.
    |
    */

    public function isInvoiceSettlementInterfaceEnabled(): bool
    {
        return false;
    }

    /*
    |--------------------------------------------------------------------------
    | Context-Based Invoice Settlement Interface
    |--------------------------------------------------------------------------
    |
    | This is an internal application service interface.
    |
    | Never expose it directly as a controller action
    | or accept a settlement context from HTTP input.
    |
    | Both settlement safety gates remain disabled.
    |
    */

    public function settleFromVerifiedContext(
        WebsiteTemplateSettlementContext $context
    ): PlatformInvoice {

        /*
        |--------------------------------------------------------------------------
        | Mandatory Trusted Payment Provenance
        |--------------------------------------------------------------------------
        |
        | Matching amounts, Stripe references and fingerprints
        | are not sufficient to authorise invoice settlement.
        |
        | The context must have been independently verified
        | and registered by WebsiteTemplatePurchaseService.
        |
        */

        $this->ensureTrustedInvoiceSettlementContext(
            $context
        );

        if (
            !$this->isInvoiceSettlementInterfaceEnabled()
            || !$this->isWebsiteTemplateInvoiceSettlementEnabled()
        ) {
            throw ValidationException::withMessages([
                'settlement' =>
                    'The website template invoice settlement interface is not enabled.',
            ]);
        }

        $purchase = $this->lockInvoiceSettlementPurchase(
            $context
        );

        /*
        |--------------------------------------------------------------------------
        | Revalidate Trusted Context After Locking
        |--------------------------------------------------------------------------
        */

        $this->ensureTrustedInvoiceSettlementContext(
            $context
        );

        $context->assertMatchesPurchase(
            $purchase
        );


        /*
        |--------------------------------------------------------------------------
        | Reuse Existing Invoice Settlement Logic
        |--------------------------------------------------------------------------
        */

        $invoice = $this->settleWebsiteTemplateInvoice(
            $purchase->id,
            $context->paymentEvidence(),
            $context->settlementAt
        );

        /*
        |--------------------------------------------------------------------------
        | Refresh Original Purchase Association
        |--------------------------------------------------------------------------
        */

        $purchase->refresh();

        $context->assertMatchesPurchase(
            $purchase
        );

        $invoice = PlatformInvoice::query()
            ->lockForUpdate()
            ->findOrFail(
                $invoice->id
            );

        /*
        |--------------------------------------------------------------------------
        | Verify Final Invoice Association
        |--------------------------------------------------------------------------
        */

        if (
            (int) $purchase->platform_invoice_id
                !== (int) $invoice->id

            || (int) $invoice->store_id
                !== $context->storeId

            || $invoice->store_subscription_id !== null

            || $invoice->stripe_invoice_id !== null

            || $invoice->currency !== $context->currency

            || $invoice->livemode !== $context->livemode
        ) {
            throw ValidationException::withMessages([
                'invoice' =>
                    'The settled invoice does not match the original purchase.',
            ]);
        }

        $this->ensureSettledWebsiteTemplateInvoice(
            $purchase,
            $invoice
        );

        /*
        |--------------------------------------------------------------------------
        | Verify Final Settlement Amounts
        |--------------------------------------------------------------------------
        */

        if (
            $invoice->subtotal_minor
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

            || $invoice->status !== 'paid'

            || $invoice->paid_at === null

            || $invoice->paid_at->getTimestamp()
                !== $context->settlementAt->getTimestamp()
        ) {
            throw ValidationException::withMessages([
                'invoice' =>
                    'The final invoice settlement amounts or timestamps are inconsistent.',
            ]);
        }

        /*
        |--------------------------------------------------------------------------
        | Return Invoice to Atomic Settlement Coordinator
        |--------------------------------------------------------------------------
        |
        | The outer settlement transaction remains
        | responsible for committing all financial records.
        |
        */

        return $invoice->load('items');
    }

    /*
    |--------------------------------------------------------------------------
    | Invoice Settlement Interface Readiness
    |--------------------------------------------------------------------------
    */

    public function getInvoiceSettlementInterfaceReadiness(): array
    {
        return [
            'service' =>
                self::class,

            'context_class_available' =>
                class_exists(
                    WebsiteTemplateSettlementContext::class
                ),

            'context_based_interface_implemented' =>
                true,

            'existing_invoice_settlement_method_reused' =>
                true,

            'existing_invoice_validation_preserved' =>
                true,

            'database_transaction_required' =>
                true,

            'database_connection_validation_implemented' =>
                true,

            'purchase_row_locking_implemented' =>
                true,

            'original_purchase_revalidation_implemented' =>
                true,

            'pricing_snapshot_revalidation_implemented' =>
                true,

            'final_invoice_association_validation_implemented' =>
                true,

            'final_invoice_amount_validation_implemented' =>
                true,

            'final_invoice_timestamp_validation_implemented' =>
                true,

            'subscription_invoice_separation_implemented' =>
                true,

            'test_mode_restriction_implemented' =>
                true,

            'trusted_payment_provenance_enforced' =>
                false,

            'trusted_coordinator_execution_connected' =>
                false,

            'financial_audit_integration_complete' =>
                false,

            'financial_reconciliation_complete' =>
                false,

            'automated_integration_tests_passed' =>
                false,

            'internal_invoice_settlement_enabled' =>
                $this->isWebsiteTemplateInvoiceSettlementEnabled(),

            'context_interface_enabled' =>
                $this->isInvoiceSettlementInterfaceEnabled(),

            'live_payments_enabled' =>
                false,

            'production_ready' =>
                false,
        ];
    }



    /*
    |--------------------------------------------------------------------------
    | Trusted Invoice Settlement Provenance
    |--------------------------------------------------------------------------
    |
    | Reuse the existing purchase service registry.
    |
    | Never register, reconstruct or independently approve
    | caller-supplied payment evidence in the invoice service.
    |
    */

    protected function ensureTrustedInvoiceSettlementContext(
        WebsiteTemplateSettlementContext $context
    ): void {
        $purchaseService = app(
            \App\Services\WebsiteTemplatePurchaseService::class
        );

        /*
        |--------------------------------------------------------------------------
        | Validate Registered Object Identity
        |--------------------------------------------------------------------------
        */

        $purchaseService
            ->assertTrustedSettlementContext(
                $context
            );

        /*
        |--------------------------------------------------------------------------
        | Require An Active Settlement Transaction
        |--------------------------------------------------------------------------
        */

        $context->ensureActiveTransaction();

        /*
        |--------------------------------------------------------------------------
        | Enforce Test Mode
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
                    'Invoice settlement requires a consistent test payment environment.',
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
                    'The invoice settlement currency is not supported.',
            ]);
        }

        /*
        |--------------------------------------------------------------------------
        | Validate Settlement Payment Amount
        |--------------------------------------------------------------------------
        */

        if (
            $context->totalMinor <= 0

            || $context->amountPaidMinor()
                !== $context->totalMinor

            || $context->taxMinor !== 0
        ) {
            throw \Illuminate\Validation\ValidationException::withMessages([
                'settlement' =>
                    'The verified invoice payment amount is inconsistent.',
            ]);
        }

        /*
        |--------------------------------------------------------------------------
        | Validate Settlement Database Connections
        |--------------------------------------------------------------------------
        */

        $connection =
            \Illuminate\Support\Facades\DB::connection();

        $models = [
            new \App\Models\Store(),
            new \App\Models\User(),
            new \App\Models\WebsiteTemplate(),
            new \App\Models\WebsiteTemplatePurchase(),
            new \App\Models\PlatformInvoice(),
            new \App\Models\PlatformInvoiceItem(),
        ];

        foreach ($models as $model) {
            if (
                $model->getConnection() !== $connection
            ) {
                throw new \LogicException(
                    'Invoice settlement requires a shared database connection.'
                );
            }
        }
    }

    /*
    |--------------------------------------------------------------------------
    | Invoice Settlement Provenance Readiness
    |--------------------------------------------------------------------------
    */

    public function getInvoiceSettlementProvenanceStatus(): array
    {
        return [
            'service' =>
                self::class,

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

            'post_lock_provenance_validation_connected' =>
                true,

            'locked_purchase_validation_connected' =>
                true,

            'database_connection_validation_connected' =>
                true,

            'test_mode_required' =>
                true,

            'currency' =>
                'gbp',

            'caller_supplied_payment_evidence_accepted' =>
                false,

            'invoice_settlement_interface_enabled' =>
                $this->isInvoiceSettlementInterfaceEnabled(),

            'invoice_settlement_enabled' =>
                $this->isWebsiteTemplateInvoiceSettlementEnabled(),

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
