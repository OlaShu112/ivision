<?php

namespace App\Services;

use App\Models\Store;
use App\Models\User;
use App\Models\WebsiteTemplate;
use App\Models\WebsiteTemplatePurchase;
use App\Models\WebsiteTemplateVersion;

use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

use Stripe\Checkout\Session;
use Stripe\StripeClient;

use RuntimeException;

class WebsiteTemplatePurchaseService
{
    /*
    |--------------------------------------------------------------------------
    | Purchase Configuration
    |--------------------------------------------------------------------------
    */

    public const PROVIDER = 'stripe';

    public const PERMISSION_VIEW =
        'website_templates.purchases.view';

    public const PERMISSION_MANAGE =
        'website_templates.purchases.manage';

    public const PERMISSION_RECONCILE =
        'website_templates.purchases.reconcile';

    public const PERMISSION_REFUND =
        'website_templates.purchases.refund';

    public const PURCHASE_TYPE = 'website_template_purchase';

    public const STATUS_PENDING = 'pending';

    public const STATUS_PROCESSING = 'processing';

    public const STATUS_PAID = 'paid';

    public const STATUS_FAILED = 'failed';

    public const STATUS_CANCELLED = 'cancelled';

    public const STATUS_PARTIALLY_REFUNDED = 'partially_refunded';

    public const STATUS_REFUNDED = 'refunded';

    public const CHECKOUT_EXPIRY_MINUTES = 60;

    /*
    |--------------------------------------------------------------------------
    | Dependencies
    |--------------------------------------------------------------------------
    */

    public function __construct(
        private WebsiteTemplatePricingService $pricingService,
        private WebsiteTemplateVersionService $versionService,
        private WebsiteTemplateEntitlementService $entitlementService,
        private StripeFinancialService $stripeFinancialService
    ) {
    }

    /*
    |--------------------------------------------------------------------------
    | Checkout Availability
    |--------------------------------------------------------------------------
    */

    public function isCheckoutEnabled(): bool
    {
        return config(
            'website_templates.checkout_enabled',
            false
        ) === true;
    }

    protected function ensureCheckoutEnabled(): void
    {
        if (!$this->isCheckoutEnabled()) {
            throw ValidationException::withMessages([
                'checkout' =>
                    'Website template checkout is not currently available.',
            ]);
        }

        /*
         * Do not enable payment collection until
         * verified settlement, invoicing and licence
         * issuance have been integrated.
         */

        throw ValidationException::withMessages([
            'checkout' =>
                'Website template payment settlement is awaiting integration.',
        ]);
    }

    /*
    |--------------------------------------------------------------------------
    | Stripe Payment Environment
    |--------------------------------------------------------------------------
    */

    public function getPaymentMode(): bool
    {
        $secret = app(\App\Services\Payments\PlatformStripeCredentialService::class)->secretKey();

        if (
            !is_string($secret)
            || trim($secret) === ''
        ) {
            throw new RuntimeException(
                'Stripe credentials are not configured.'
            );
        }

        if (str_starts_with($secret, 'sk_test_')) {
            if (
                $this->entitlementService
                    ->getPaymentMode() !== false
            ) {
                throw new RuntimeException(
                    'Website template and Stripe payment environments do not match.'
                );
            }

            return false;
        }

        /*
         * Live payments remain disabled during
         * development and integration testing.
         */

        throw new RuntimeException(
            'Website template purchases require Stripe test credentials.'
        );
    }

    protected function stripeClient(): StripeClient
    {
        $this->getPaymentMode();

        return $this->stripeFinancialService->client();
    }

    /*
    |--------------------------------------------------------------------------
    | Currency Validation
    |--------------------------------------------------------------------------
    */

    protected function normaliseCurrency(
        string $currency
    ): string {
        $currency = strtolower(trim($currency));

        if (!preg_match('/^[a-z]{3}$/', $currency)) {
            throw ValidationException::withMessages([
                'currency' =>
                    'A valid three-letter currency code is required.',
            ]);
        }

        $configuredCurrency = strtolower(
            (string) config('stripe.currency', 'gbp')
        );

        if ($currency !== $configuredCurrency) {
            throw ValidationException::withMessages([
                'currency' =>
                    'The selected currency is not currently supported.',
            ]);
        }

        return $currency;
    }

    /*
    |--------------------------------------------------------------------------
    | Business Ownership
    |--------------------------------------------------------------------------
    */

    protected function ensureStoreOwnership(
        Store $store,
        User $user
    ): void {
        abort_unless(
            $user->exists
            && (int) $store->user_id === (int) $user->id
            && $store->status === 'active',
            403,
            'You are not authorised to purchase templates for this business.'
        );
    }

    protected function requireOwnedStore(
        int $storeId,
        User $user
    ): Store {
        $store = Store::query()->findOrFail($storeId);

        $this->ensureStoreOwnership($store, $user);

        return $store;
    }

    /*
    |--------------------------------------------------------------------------
    | Template Availability
    |--------------------------------------------------------------------------
    */

    protected function requireAvailableTemplate(
        int $templateId,
        Store $store
    ): WebsiteTemplate {
        $template = WebsiteTemplate::query()
            ->findOrFail($templateId);

        if (
            !$template->is_active
            || !$template->is_public
            || $template->status !== 'published'
            || $template->published_at === null
            || $template->published_at->isFuture()
            || $template->archived_at !== null
        ) {
            throw ValidationException::withMessages([
                'template' =>
                    'The selected website template is not available for purchase.',
            ]);
        }

        $businessType = strtolower(
            trim(
                $store->businessCategory?->slug
                    ?? $store->type
                    ?? 'general'
            )
        );

        if (!$template->supportsBusinessType($businessType)) {
            throw ValidationException::withMessages([
                'template' =>
                    'This template is not compatible with your business type.',
            ]);
        }

        return $template;
    }

    protected function requireCurrentVersion(
        int $templateId
    ): WebsiteTemplateVersion {
        $version = $this->versionService
            ->getCurrentVersion($templateId);

        if (
            $version === null
            || !$this->versionService->isRendererReady(
                $version->renderer_key
            )
        ) {
            throw ValidationException::withMessages([
                'version' =>
                    'A supported website template version is not available.',
            ]);
        }

        return $version;
    }

    /*
    |--------------------------------------------------------------------------
    | Purchase Eligibility
    |--------------------------------------------------------------------------
    */

    protected function ensurePurchaseEligibility(
        int $storeId,
        int $templateId,
        User $user,
        string $currency
    ): void {
        $entitlement = $this->entitlementService
            ->getEntitlementStatus(
                $storeId,
                $templateId,
                $user,
                $currency
            );

        if ($entitlement['has_license'] ?? false) {
            throw ValidationException::withMessages([
                'template' =>
                    'Your business already has a licence for this template.',
            ]);
        }

        if ($entitlement['can_claim_subscription'] ?? false) {
            throw ValidationException::withMessages([
                'template' =>
                    'This template is available through your subscription plan.',
            ]);
        }

        if ($entitlement['can_claim_free'] ?? false) {
            throw ValidationException::withMessages([
                'template' =>
                    'This template can be claimed without payment.',
            ]);
        }

        if (!($entitlement['can_purchase'] ?? false)) {
            throw ValidationException::withMessages([
                'template' =>
                    'Your business is not eligible to purchase this template.',
            ]);
        }
    }

    /*
    |--------------------------------------------------------------------------
    | Server-Side Purchase Quote
    |--------------------------------------------------------------------------
    */

    public function getPurchaseQuote(
        int $storeId,
        int $templateId,
        User $user,
        string $currency = 'gbp'
    ): array {
        $currency = $this->normaliseCurrency($currency);

        $livemode = $this->getPaymentMode();

        $store = $this->requireOwnedStore(
            $storeId,
            $user
        );

        $template = $this->requireAvailableTemplate(
            $templateId,
            $store
        );

        $version = $this->requireCurrentVersion(
            $templateId
        );

        $this->ensurePurchaseEligibility(
            $storeId,
            $templateId,
            $user,
            $currency
        );

        $pricing = $this->pricingService
            ->getCheckoutPricingSnapshot(
                $templateId,
                $currency,
                $livemode
            );

        $subtotal = (int) $pricing['original_price_minor'];

        $discount = (int) $pricing['discount_minor'];

        $effectivePrice = (int) $pricing['effective_price_minor'];

        if (
            $subtotal <= 0
            || $discount < 0
            || $discount > $subtotal
            || $effectivePrice <= 0
            || $effectivePrice !== $subtotal - $discount
        ) {
            throw ValidationException::withMessages([
                'price' =>
                    'The website template purchase price is invalid.',
            ]);
        }

        return [
            'store_id' => $store->id,

            'website_template_id' => $template->id,

            'website_template_version_id' => $version->id,

            'website_template_price_id' =>
                $pricing['website_template_price_id'],

            'template_name' => $template->name,

            'template_slug' => $template->slug,

            'version' => $version->version,

            'currency' => $currency,

            'livemode' => $livemode,

            'subtotal_minor' => $subtotal,

            'discount_minor' => $discount,

            /*
             * Tax calculation is not yet integrated.
             * These are provisional test-mode amounts.
             */

            'tax_minor' => 0,

            'total_minor' => $effectivePrice,

            'tax_calculation_pending' => true,

            'checkout_available' => false,

            'pricing_snapshot' => $pricing,

            'quoted_at' => now()->toIso8601String(),
        ];
    }

    /*
    |--------------------------------------------------------------------------
    | Purchase References
    |--------------------------------------------------------------------------
    */

    protected function generateReference(): string
    {
        return 'WTP-'
            . now()->format('Ymd')
            . '-'
            . strtoupper((string) Str::ulid());
    }

    protected function generateIdempotencyKey(
        int $storeId,
        string $requestIdentifier
    ): string {
        return 'ivision-template-'
            . hash(
                'sha256',
                implode(':', [
                    $storeId,
                    $requestIdentifier,
                    'test',
                ])
            );
    }

    /*
    |--------------------------------------------------------------------------
    | Purchase Preparation
    |--------------------------------------------------------------------------
    |
    | This method remains protected until checkout
    | and verified settlement are fully integrated.
    |
    */

    protected function preparePurchase(
        int $storeId,
        int $templateId,
        User $user,
        string $requestIdentifier,
        string $currency = 'gbp'
    ): WebsiteTemplatePurchase {
        Validator::make(
            [
                'request_identifier' => $requestIdentifier,
            ],
            [
                'request_identifier' => [
                    'required',
                    'string',
                    'min:16',
                    'max:100',
                    'regex:/^[a-zA-Z0-9_-]+$/',
                ],
            ]
        )->validate();

        $currency = $this->normaliseCurrency($currency);

        $livemode = $this->getPaymentMode();

        $idempotencyKey = $this->generateIdempotencyKey(
            $storeId,
            $requestIdentifier
        );

        return DB::transaction(function () use (
            $storeId,
            $templateId,
            $user,
            $currency,
            $livemode,
            $idempotencyKey
        ) {
            /*
             * Follow the existing entitlement service
             * locking order: template before store.
             */

            WebsiteTemplate::query()
                ->lockForUpdate()
                ->findOrFail($templateId);

            $store = Store::query()
                ->lockForUpdate()
                ->findOrFail($storeId);

            $this->ensureStoreOwnership($store, $user);

            $existing = WebsiteTemplatePurchase::query()
                ->where('idempotency_key', $idempotencyKey)
                ->lockForUpdate()
                ->first();

            if ($existing !== null) {
                if (
                    (int) $existing->store_id !== $storeId
                    || (int) $existing->website_template_id !== $templateId
                    || (int) $existing->purchased_by !== (int) $user->id
                    || $existing->currency !== $currency
                    || (bool) $existing->livemode !== $livemode
                ) {
                    throw ValidationException::withMessages([
                        'purchase' =>
                            'This request identifier belongs to another purchase.',
                    ]);
                }

                return $existing;
            }

            /*
             * Prevent concurrent unpaid checkout attempts.
             */

            $pendingPurchase = WebsiteTemplatePurchase::query()
                ->where('store_id', $storeId)
                ->where('website_template_id', $templateId)
                ->where('livemode', $livemode)
                ->whereIn('status', [
                    self::STATUS_PENDING,
                    self::STATUS_PROCESSING,
                ])
                ->lockForUpdate()
                ->first();

            if ($pendingPurchase !== null) {
                throw ValidationException::withMessages([
                    'purchase' =>
                        'An existing purchase requires completion or reconciliation.',
                ]);
            }

            $quote = $this->getPurchaseQuote(
                $storeId,
                $templateId,
                $user,
                $currency
            );

            return WebsiteTemplatePurchase::create([
                'store_id' => $storeId,

                'website_template_id' => $templateId,

                'website_template_version_id' =>
                    $quote['website_template_version_id'],

                'website_template_price_id' =>
                    $quote['website_template_price_id'],

                'purchased_by' => $user->id,

                'reference' => $this->generateReference(),

                'idempotency_key' => $idempotencyKey,

                'provider' => self::PROVIDER,

                'currency' => $currency,

                'subtotal_minor' => $quote['subtotal_minor'],

                'discount_minor' => $quote['discount_minor'],

                'tax_minor' => $quote['tax_minor'],

                'total_minor' => $quote['total_minor'],

                'amount_paid_minor' => 0,

                'fee_minor' => 0,

                'refunded_minor' => 0,

                'status' => self::STATUS_PENDING,

                'livemode' => $livemode,

                'pricing_snapshot' =>
                    $quote['pricing_snapshot'],

                'metadata' => [
                    'purchase_type' => self::PURCHASE_TYPE,

                    'template_name' => $quote['template_name'],

                    'template_slug' => $quote['template_slug'],

                    'version' => $quote['version'],

                    'customer_email' => $user->email,

                    'tax_calculation_pending' => true,

                    'checkout_expires_at' =>
                        now()
                            ->addMinutes(
                                self::CHECKOUT_EXPIRY_MINUTES
                            )
                            ->timestamp,
                ],
            ]);
        }, 3);
    }

    /*
    |--------------------------------------------------------------------------
    | Stripe Price Verification
    |--------------------------------------------------------------------------
    */

    protected function verifyStripePrice(
        WebsiteTemplatePurchase $purchase
    ): void {
        $snapshot = $purchase->pricing_snapshot ?? [];

        $stripePriceId = $snapshot['stripe_price_id'] ?? null;

        $stripeProductId = $snapshot['stripe_product_id'] ?? null;

        if (
            !is_string($stripePriceId)
            || $stripePriceId === ''
            || !is_string($stripeProductId)
            || $stripeProductId === ''
        ) {
            throw new RuntimeException(
                'Stripe pricing information is incomplete.'
            );
        }

        $price = $this->stripeClient()
            ->prices
            ->retrieve($stripePriceId);

        if (
            $price->active !== true
            || $price->type !== 'one_time'
            || $price->billing_scheme !== 'per_unit'
            || $price->custom_unit_amount !== null
            || $price->transform_quantity !== null
            || $price->product !== $stripeProductId
            || $price->unit_amount !== $purchase->total_minor
            || strtolower((string) $price->currency)
                !== $purchase->currency
            || (bool) $price->livemode
                !== (bool) $purchase->livemode
        ) {
            throw new RuntimeException(
                'Stripe price verification failed.'
            );
        }

        $product = $this->stripeClient()
            ->products
            ->retrieve($stripeProductId);

        if (
            $product->active !== true
            || (bool) $product->livemode
                !== (bool) $purchase->livemode
        ) {
            throw new RuntimeException(
                'The Stripe product is unavailable.'
            );
        }
    }

    /*
    |--------------------------------------------------------------------------
    | Checkout Metadata
    |--------------------------------------------------------------------------
    */

    protected function buildCheckoutMetadata(
        WebsiteTemplatePurchase $purchase
    ): array {
        return [
            'purchase_type' => self::PURCHASE_TYPE,

            'purchase_id' => (string) $purchase->id,

            'purchase_reference' => $purchase->reference,

            'store_id' => (string) $purchase->store_id,

            'website_template_id' =>
                (string) $purchase->website_template_id,

            'website_template_version_id' =>
                (string) $purchase->website_template_version_id,

            'website_template_price_id' =>
                (string) $purchase->website_template_price_id,
        ];
    }

    /*
    |--------------------------------------------------------------------------
    | Checkout URLs
    |--------------------------------------------------------------------------
    */

    protected function getFrontendUrl(): string
    {
        $url = rtrim(
            (string) config('stripe.frontend_url'),
            '/'
        );

        if (
            $url === ''
            || !filter_var($url, FILTER_VALIDATE_URL)
            || !in_array(
                parse_url($url, PHP_URL_SCHEME),
                ['http', 'https'],
                true
            )
            || parse_url($url, PHP_URL_USER) !== null
            || parse_url($url, PHP_URL_PASS) !== null
            || parse_url($url, PHP_URL_QUERY) !== null
            || parse_url($url, PHP_URL_FRAGMENT) !== null
        ) {
            throw new RuntimeException(
                'The IVISION frontend URL is not configured correctly.'
            );
        }

        return $url;
    }

    /*
    |--------------------------------------------------------------------------
    | Stripe Checkout Session Parameters
    |--------------------------------------------------------------------------
    */

    protected function buildCheckoutParameters(
        WebsiteTemplatePurchase $purchase
    ): array {
        $snapshot = $purchase->pricing_snapshot ?? [];

        $metadata = $purchase->metadata ?? [];

        $frontendUrl = $this->getFrontendUrl();

        $checkoutMetadata = $this->buildCheckoutMetadata(
            $purchase
        );

        $expiresAt = (int) (
            $metadata['checkout_expires_at'] ?? 0
        );

        if (
            $expiresAt <= now()->addMinutes(30)->timestamp
        ) {
            throw new RuntimeException(
                'The purchase requires checkout expiry reconciliation.'
            );
        }

        return [
            'mode' => 'payment',

            'payment_method_types' => ['card'],

            'customer_email' =>
                $metadata['customer_email'],

            'client_reference_id' =>
                $purchase->reference,

            'line_items' => [
                [
                    'price' => $snapshot['stripe_price_id'],

                    'quantity' => 1,
                ],
            ],

            'metadata' => $checkoutMetadata,

            'payment_intent_data' => [
                'metadata' => $checkoutMetadata,
            ],

            'allow_promotion_codes' => false,

            'automatic_tax' => [
                'enabled' => false,
            ],

            'success_url' =>
                $frontendUrl
                . '/seller/website/templates/purchase-success'
                . '?session_id={CHECKOUT_SESSION_ID}',

            'cancel_url' =>
                $frontendUrl
                . '/seller/website/templates'
                . '?cancelled=1',

            'expires_at' => $expiresAt,
        ];
    }

    /*
    |--------------------------------------------------------------------------
    | Checkout Session Creation
    |--------------------------------------------------------------------------
    */

    public function createCheckout(
        int $storeId,
        int $templateId,
        User $user,
        string $requestIdentifier,
        string $currency = 'gbp'
    ): array {
        /*
         * Mandatory integration safety gate.
         */

        $this->ensureCheckoutEnabled();

        $purchase = $this->preparePurchase(
            $storeId,
            $templateId,
            $user,
            $requestIdentifier,
            $currency
        );

        if (!in_array($purchase->status, [
            self::STATUS_PENDING,
            self::STATUS_PROCESSING,
        ], true)) {
            throw ValidationException::withMessages([
                'purchase' =>
                    'This purchase is no longer awaiting payment.',
            ]);
        }

        if ($purchase->stripe_checkout_session_id) {
            $session = $this->stripeClient()
                ->checkout
                ->sessions
                ->retrieve(
                    $purchase->stripe_checkout_session_id
                );

            $this->verifySessionOwnership(
                $purchase,
                $session
            );

            return $this->formatCheckoutResponse(
                $purchase,
                $session
            );
        }

        $this->verifyStripePrice($purchase);

        /*
         * Do not hold database locks during
         * external Stripe network requests.
         */

        $session = $this->stripeClient()
            ->checkout
            ->sessions
            ->create(
                $this->buildCheckoutParameters($purchase),
                [
                    'idempotency_key' =>
                        $purchase->idempotency_key,
                ]
            );

        $this->verifySessionOwnership(
            $purchase,
            $session
        );

        $purchase = DB::transaction(function () use (
            $purchase,
            $session
        ) {
            $record = WebsiteTemplatePurchase::query()
                ->lockForUpdate()
                ->findOrFail($purchase->id);

            if (
                $record->stripe_checkout_session_id !== null
                && $record->stripe_checkout_session_id !== $session->id
            ) {
                throw new RuntimeException(
                    'Conflicting Stripe checkout sessions detected.'
                );
            }

            if (!in_array($record->status, [
                self::STATUS_PENDING,
                self::STATUS_PROCESSING,
            ], true)) {
                throw new RuntimeException(
                    'Purchase status requires reconciliation.'
                );
            }

            $record->update([
                'stripe_checkout_session_id' => $session->id,

                'stripe_customer_id' =>
                    is_string($session->customer)
                        ? $session->customer
                        : null,

                'status' => self::STATUS_PROCESSING,
            ]);

            return $record->refresh();
        }, 3);

        return $this->formatCheckoutResponse(
            $purchase,
            $session
        );
    }

    /*
    |--------------------------------------------------------------------------
    | Stripe Session Ownership Verification
    |--------------------------------------------------------------------------
    */

    protected function verifySessionOwnership(
        WebsiteTemplatePurchase $purchase,
        Session $session
    ): void {
        if (
            empty($session->id)
            || $session->mode !== 'payment'
            || $session->client_reference_id !== $purchase->reference
            || (bool) $session->livemode !== (bool) $purchase->livemode
            || strtolower((string) $session->currency)
                !== $purchase->currency
            || $session->amount_total !== $purchase->total_minor
        ) {
            throw new RuntimeException(
                'Stripe checkout verification failed.'
            );
        }

        if (
            $purchase->stripe_checkout_session_id !== null
            && $purchase->stripe_checkout_session_id !== $session->id
        ) {
            throw new RuntimeException(
                'Stripe checkout session mismatch.'
            );
        }

        foreach (
            $this->buildCheckoutMetadata($purchase)
            as $key => $expectedValue
        ) {
            if (
                (string) ($session->metadata->{$key} ?? '')
                !== (string) $expectedValue
            ) {
                throw new RuntimeException(
                    'Stripe checkout metadata mismatch.'
                );
            }
        }
    }

    /*
    |--------------------------------------------------------------------------
    | Checkout Response
    |--------------------------------------------------------------------------
    */

    protected function formatCheckoutResponse(
        WebsiteTemplatePurchase $purchase,
        Session $session
    ): array {
        return [
            'purchase_id' => $purchase->id,

            'reference' => $purchase->reference,

            'status' => $purchase->status,

            'currency' => $purchase->currency,

            'total_minor' => $purchase->total_minor,

            'livemode' => (bool) $purchase->livemode,

            'checkout_status' => $session->status,

            'payment_status' => $session->payment_status,

            'checkout_url' =>
                $session->status === 'open'
                    ? $session->url
                    : null,

            'expires_at' => $session->expires_at,
        ];
    }

    /*
    |--------------------------------------------------------------------------
    | Verified Payment Evidence
    |--------------------------------------------------------------------------
    |
    | Retrieve payment information directly from Stripe.
    |
    | Never trust a frontend success redirect or a
    | client-supplied payment status.
    |
    | This method verifies payment evidence only.
    | It does not issue licences or mark purchases paid.
    |
    */

    protected function verifyPaidSession(
        WebsiteTemplatePurchase $purchase,
        string $sessionId
    ): array {
        $this->ensurePurchaseVerificationIntegrity(
            $purchase
        );

        if (
            !str_starts_with($sessionId, 'cs_test_')
        ) {
            throw new RuntimeException(
                'An invalid Stripe test session was supplied.'
            );
        }

        $session = $this->stripeClient()
            ->checkout
            ->sessions
            ->retrieve($sessionId);

        $this->verifySessionOwnership(
            $purchase,
            $session
        );

        if (
            $session->status !== 'complete'
            || $session->payment_status !== 'paid'
            || !is_string($session->payment_intent)
            || $session->payment_intent === ''
        ) {
            throw new RuntimeException(
                'The Stripe payment has not been completed.'
            );
        }

        $intent = $this->stripeClient()
            ->paymentIntents
            ->retrieve($session->payment_intent);

        if (
            $intent->status !== 'succeeded'
            || $intent->amount !== $purchase->total_minor
            || $intent->amount_received !== $purchase->total_minor
            || strtolower((string) $intent->currency)
                !== $purchase->currency
            || (bool) $intent->livemode
                !== (bool) $purchase->livemode
            || !is_string($intent->latest_charge)
            || $intent->latest_charge === ''
        ) {
            throw new RuntimeException(
                'Stripe payment intent verification failed.'
            );
        }

        if (
            $purchase->stripe_payment_intent_id !== null
            && $purchase->stripe_payment_intent_id !== $intent->id
        ) {
            throw new RuntimeException(
                'Stripe payment intent mismatch.'
            );
        }

        foreach (
            $this->buildCheckoutMetadata($purchase)
            as $key => $expectedValue
        ) {
            if (
                (string) ($intent->metadata->{$key} ?? '')
                !== (string) $expectedValue
            ) {
                throw new RuntimeException(
                    'Stripe payment metadata mismatch.'
                );
            }
        }

        $charge = $this->stripeClient()
            ->charges
            ->retrieve($intent->latest_charge);

        if (
            $charge->id !== $intent->latest_charge
            || $charge->payment_intent !== $intent->id
            || $charge->amount !== $purchase->total_minor
            || $charge->paid !== true
            || $charge->captured !== true
            || $charge->status !== 'succeeded'
            || $charge->amount_captured !== $purchase->total_minor
            || $charge->amount_refunded !== 0
            || $charge->refunded === true
            || $charge->disputed === true
            || strtolower((string) $charge->currency)
                !== $purchase->currency
            || (bool) $charge->livemode
                !== (bool) $purchase->livemode
        ) {
            throw new RuntimeException(
                'Stripe charge verification failed.'
            );
        }

        /*
         * Verify that the actual purchased Stripe
         * line item matches the stored price snapshot.
         */

        $lineItems = $this->stripeClient()
            ->checkout
            ->sessions
            ->allLineItems(
                $session->id,
                ['limit' => 2]
            );

        $snapshot = $purchase->pricing_snapshot ?? [];

        if (
            count($lineItems->data) !== 1
            || $lineItems->has_more
        ) {
            throw new RuntimeException(
                'Unexpected Stripe checkout line items.'
            );
        }

        $lineItem = $lineItems->data[0];

        if (
            $lineItem->quantity !== 1
            || $lineItem->price?->id
                !== ($snapshot['stripe_price_id'] ?? null)
            || $lineItem->price?->product
                !== ($snapshot['stripe_product_id'] ?? null)
            || $lineItem->price?->unit_amount
                !== $purchase->total_minor
            || strtolower((string) $lineItem->currency)
                !== $purchase->currency
            || $lineItem->amount_subtotal
                !== $purchase->total_minor
            || $lineItem->amount_discount !== 0
            || $lineItem->amount_tax !== 0
            || $lineItem->amount_total !== $purchase->total_minor
        ) {
            throw new RuntimeException(
                'Stripe checkout line item mismatch.'
            );
        }

        /*
         * Stripe processing fees may become available
         * after payment confirmation.
         *
         * A missing fee must not be treated as zero.
         */

        $feeMinor = null;

        if (
            is_string($charge->balance_transaction)
            && $charge->balance_transaction !== ''
        ) {
            $balanceTransaction = $this->stripeClient()
                ->balanceTransactions
                ->retrieve($charge->balance_transaction);

            if (
                strtolower((string) $balanceTransaction->currency)
                === $purchase->currency
            ) {
                if (
                    $balanceTransaction->source === $charge->id
                    && $balanceTransaction->amount
                        === $purchase->total_minor
                    && is_int($balanceTransaction->fee)
                    && $balanceTransaction->fee >= 0
                    && $balanceTransaction->fee
                        <= $purchase->total_minor
                    && $balanceTransaction->net
                        === $balanceTransaction->amount
                            - $balanceTransaction->fee
                ) {
                    $feeMinor = $balanceTransaction->fee;
                }
            }
        }

        return [
            'purchase_id' => $purchase->id,

            'purchase_reference' => $purchase->reference,

            'stripe_checkout_session_id' => $session->id,

            'stripe_payment_intent_id' => $intent->id,

            'stripe_charge_id' => $charge->id,

            'stripe_customer_id' =>
                is_string($session->customer)
                    ? $session->customer
                    : null,

            'currency' => $purchase->currency,

            'amount_paid_minor' => $intent->amount_received,

            'fee_minor' => $feeMinor,

            'fee_reconciliation_required' => $feeMinor === null,

            'livemode' => (bool) $intent->livemode,

            'payment_method' =>
                $charge->payment_method_details?->type,

            'verified_at' => now()->toIso8601String(),
        ];
    }

    /*
    |--------------------------------------------------------------------------
    | Seller Purchase History
    |--------------------------------------------------------------------------
    */

    public function getPurchaseHistory(
        int $storeId,
        User $user,
        array $filters = []
    ): LengthAwarePaginator {
        $this->requireOwnedStore(
            $storeId,
            $user
        );

        $livemode = $this->getPaymentMode();

        $validated = Validator::make($filters, [
            'status' => [
                'nullable',
                'in:pending,processing,paid,failed,cancelled,partially_refunded,refunded',
            ],

            'website_template_id' => [
                'nullable',
                'integer',
                'min:1',
            ],

            'currency' => [
                'nullable',
                'regex:/^[a-zA-Z]{3}$/',
            ],

            'per_page' => [
                'nullable',
                'integer',
                'min:1',
                'max:100',
            ],
        ])->validate();

        $query = WebsiteTemplatePurchase::query()
            ->where('store_id', $storeId)
            ->where('livemode', $livemode)
            ->with([
                'template',
                'templateVersion',
            ]);

        if (!empty($validated['status'])) {
            $query->where(
                'status',
                $validated['status']
            );
        }

        if (!empty($validated['website_template_id'])) {
            $query->where(
                'website_template_id',
                $validated['website_template_id']
            );
        }

        if (!empty($validated['currency'])) {
            $query->where(
                'currency',
                strtolower($validated['currency'])
            );
        }

        return $query
            ->latest('id')
            ->paginate($validated['per_page'] ?? 15)
            ->through(
                fn (WebsiteTemplatePurchase $purchase) =>
                    $this->formatPurchase($purchase)
            );
    }

    /*
    |--------------------------------------------------------------------------
    | Individual Seller Purchase
    |--------------------------------------------------------------------------
    */

    public function getPurchase(
        int $storeId,
        int $purchaseId,
        User $user
    ): array {
        $this->requireOwnedStore(
            $storeId,
            $user
        );

        $purchase = WebsiteTemplatePurchase::query()
            ->where('store_id', $storeId)
            ->where('livemode', $this->getPaymentMode())
            ->with([
                'template',
                'templateVersion',
            ])
            ->findOrFail($purchaseId);

        return $this->formatPurchase($purchase);
    }

    /*
    |--------------------------------------------------------------------------
    | Purchase Lookup by Reference
    |--------------------------------------------------------------------------
    */

    public function getPurchaseByReference(
        int $storeId,
        string $reference,
        User $user
    ): array {
        $this->requireOwnedStore(
            $storeId,
            $user
        );

        $purchase = WebsiteTemplatePurchase::query()
            ->where('store_id', $storeId)
            ->where('livemode', $this->getPaymentMode())
            ->where('reference', $reference)
            ->with([
                'template',
                'templateVersion',
            ])
            ->firstOrFail();

        return $this->formatPurchase($purchase);
    }

    /*
    |--------------------------------------------------------------------------
    | Seller-Safe Purchase Response
    |--------------------------------------------------------------------------
    */

    protected function formatPurchase(
        WebsiteTemplatePurchase $purchase
    ): array {
        return [
            'id' => $purchase->id,

            'reference' => $purchase->reference,

            'store_id' => $purchase->store_id,

            'website_template_id' =>
                $purchase->website_template_id,

            'website_template_version_id' =>
                $purchase->website_template_version_id,

            'platform_invoice_id' =>
                $purchase->platform_invoice_id,

            'template' => [
                'name' => $purchase->template?->name,

                'slug' => $purchase->template?->slug,

                'preview_image' =>
                    $purchase->template?->preview_image,

                'version' =>
                    $purchase->templateVersion?->version,
            ],

            'provider' => $purchase->provider,

            'currency' => $purchase->currency,

            'subtotal_minor' => $purchase->subtotal_minor,

            'discount_minor' => $purchase->discount_minor,

            'tax_minor' => $purchase->tax_minor,

            'total_minor' => $purchase->total_minor,

            'amount_paid_minor' =>
                $purchase->amount_paid_minor,

            'refunded_minor' =>
                $purchase->refunded_minor,

            'status' => $purchase->status,

            'payment_method' => $purchase->payment_method,

            'livemode' => (bool) $purchase->livemode,

            'paid_at' =>
                $purchase->paid_at?->toIso8601String(),

            'failed_at' =>
                $purchase->failed_at?->toIso8601String(),

            'cancelled_at' =>
                $purchase->cancelled_at?->toIso8601String(),

            'refunded_at' =>
                $purchase->refunded_at?->toIso8601String(),

            'created_at' =>
                $purchase->created_at?->toIso8601String(),

            'updated_at' =>
                $purchase->updated_at?->toIso8601String(),
        ];
    }

    /*
    |--------------------------------------------------------------------------
    | Seller Purchase Statistics
    |--------------------------------------------------------------------------
    */

    public function getPurchaseStatistics(
        int $storeId,
        User $user,
        string $currency = 'gbp'
    ): array {
        $this->requireOwnedStore(
            $storeId,
            $user
        );

        $currency = $this->normaliseCurrency($currency);

        $livemode = $this->getPaymentMode();

        $query = WebsiteTemplatePurchase::query()
            ->where('store_id', $storeId)
            ->where('currency', $currency)
            ->where('livemode', $livemode);

        $paid = (int) (clone $query)
            ->sum('amount_paid_minor');

        $refunded = (int) (clone $query)
            ->sum('refunded_minor');

        return [
            'store_id' => $storeId,

            'currency' => $currency,

            'livemode' => $livemode,

            'total_purchases' =>
                (clone $query)->count(),

            'pending_purchases' =>
                (clone $query)
                    ->where('status', self::STATUS_PENDING)
                    ->count(),

            'processing_purchases' =>
                (clone $query)
                    ->where('status', self::STATUS_PROCESSING)
                    ->count(),

            'paid_purchases' =>
                (clone $query)
                    ->where('status', self::STATUS_PAID)
                    ->count(),

            'failed_purchases' =>
                (clone $query)
                    ->where('status', self::STATUS_FAILED)
                    ->count(),

            'cancelled_purchases' =>
                (clone $query)
                    ->where('status', self::STATUS_CANCELLED)
                    ->count(),

            'partially_refunded_purchases' =>
                (clone $query)
                    ->where(
                        'status',
                        self::STATUS_PARTIALLY_REFUNDED
                    )
                    ->count(),

            'refunded_purchases' =>
                (clone $query)
                    ->where('status', self::STATUS_REFUNDED)
                    ->count(),

            'total_paid_minor' => $paid,

            'total_refunded_minor' => $refunded,

            'net_spending_minor' => $paid - $refunded,
        ];
    }

    /*
    |--------------------------------------------------------------------------
    | Integration Readiness
    |--------------------------------------------------------------------------
    */

    public function getIntegrationReadiness(): array
    {
        return [
            'service' => self::class,

            'provider' => self::PROVIDER,

            'purchase_quote_implemented' => true,

            'purchase_preparation_implemented' => true,

            'stripe_price_verification_implemented' => true,

            'checkout_creation_implemented' => true,

            'payment_verification_implemented' => true,

            'purchase_integrity_validation_implemented' =>
                true,

            'payment_environment_consistency_implemented' =>
                true,

            'stripe_product_verification_implemented' =>
                true,

            'processing_fee_validation_implemented' =>
                true,

            'administrative_payment_inspection_implemented' =>
                true,

            'payment_evidence_fingerprinting_implemented' =>
                true,

            'settlement_integration_tests_passed' =>
                false,

            'seller_purchase_history_implemented' => true,

            'seller_purchase_statistics_implemented' => true,

            'tenant_ownership_validation_implemented' => true,

            'idempotency_implemented' => true,

            'webhook_integration_complete' => false,

            'financial_settlement_complete' => false,

            'invoice_integration_complete' => false,

            'financial_reconciliation_complete' => false,

            'tax_integration_complete' => false,

            'purchased_license_issuance_complete' => false,

            'refund_integration_complete' => false,

            'checkout_enabled' => false,

            'live_payments_enabled' => false,

            'production_ready' => false,
        ];
    }


    /*
    |--------------------------------------------------------------------------
    | Local Purchase Verification Integrity
    |--------------------------------------------------------------------------
    |
    | Validate local purchase records before accepting
    | independently retrieved Stripe payment evidence.
    |
    | This operation does not settle payments.
    |
    */

    protected function ensurePurchaseVerificationIntegrity(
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
            || $purchase->refunded_minor !== 0
            || (bool) $purchase->livemode
                !== $this->getPaymentMode()
        ) {
            throw new RuntimeException(
                'The local website template purchase is inconsistent.'
            );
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
            throw new RuntimeException(
                'The purchase requires manual reconciliation.'
            );
        }

        if (
            $purchase->status === self::STATUS_PAID
            && !$purchase->isFullyPaid()
        ) {
            throw new RuntimeException(
                'The paid purchase has inconsistent payment amounts.'
            );
        }

        if (
            $purchase->status !== self::STATUS_PAID
            && $purchase->amount_paid_minor !== 0
        ) {
            throw new RuntimeException(
                'An unsettled purchase contains unexpected payment amounts.'
            );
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
                !== (bool) $purchase->livemode
            || ($snapshot['pricing_type'] ?? null)
                !== 'one_time'
            || ($snapshot['original_price_minor'] ?? null)
                !== (int) $purchase->subtotal_minor
            || ($snapshot['discount_minor'] ?? null)
                !== (int) $purchase->discount_minor
            || ($snapshot['effective_price_minor'] ?? null)
                !== (int) $purchase->total_minor
        ) {
            throw new RuntimeException(
                'The stored purchase pricing snapshot is inconsistent.'
            );
        }

        foreach (
            [
                'stripe_price_id' => 'price_',
                'stripe_product_id' => 'prod_',
            ] as $key => $prefix
        ) {
            $value = $snapshot[$key] ?? null;

            if (
                !is_string($value)
                || !str_starts_with($value, $prefix)
                || strlen($value) <= strlen($prefix)
            ) {
                throw new RuntimeException(
                    'The purchase contains invalid Stripe pricing references.'
                );
            }
        }
    }

    /*
    |--------------------------------------------------------------------------
    | Payment Evidence Fingerprint
    |--------------------------------------------------------------------------
    |
    | This fingerprint identifies verified payment evidence.
    |
    | It is not a digital signature, authorisation token,
    | or substitute for independent Stripe verification.
    |
    */

    protected function getPaymentEvidenceFingerprint(
        WebsiteTemplatePurchase $purchase,
        array $evidence
    ): string {
        return hash(
            'sha256',
            json_encode(
                [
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
                ],
                JSON_THROW_ON_ERROR
            )
        );
    }

    /*
    |--------------------------------------------------------------------------
    | Administrative Payment Verification
    |--------------------------------------------------------------------------
    |
    | Independently retrieve and inspect Stripe payment
    | evidence without modifying financial records.
    |
    | This method does not:
    |
    | - Mark purchases as paid.
    | - Issue website template licences.
    | - Generate invoices.
    | - Record revenue.
    | - Initiate refunds.
    |
    */

    public function inspectVerifiedPayment(
        int $purchaseId,
        User $administrator
    ): array {
        Gate::forUser($administrator)
            ->authorize(
                self::PERMISSION_RECONCILE
            );

        $purchase = WebsiteTemplatePurchase::query()
            ->where(
                'livemode',
                $this->getPaymentMode()
            )
            ->findOrFail($purchaseId);

        $sessionId =
            $purchase->stripe_checkout_session_id;

        if (
            !is_string($sessionId)
            || $sessionId === ''
        ) {
            throw ValidationException::withMessages([
                'purchase' =>
                    'The purchase has no recorded Stripe checkout session.',
            ]);
        }

        $evidence = $this->verifyPaidSession(
            $purchase,
            $sessionId
        );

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

            'local_purchase_status' =>
                $purchase->status,

            'currency' =>
                $purchase->currency,

            'expected_amount_minor' =>
                $purchase->total_minor,

            'verified_amount_minor' =>
                $evidence['amount_paid_minor'],

            'verified_fee_minor' =>
                $evidence['fee_minor'],

            'fee_reconciliation_required' =>
                $evidence['fee_reconciliation_required'],

            'payment_method' =>
                $evidence['payment_method'],

            'payment_verified' =>
                true,

            'payment_evidence_fingerprint' =>
                $this->getPaymentEvidenceFingerprint(
                    $purchase,
                    $evidence
                ),

            'verified_at' =>
                $evidence['verified_at'],

            'livemode' =>
                $evidence['livemode'],

            'local_invoice_exists' =>
                $purchase->hasInvoice(),

            'local_licence_exists' =>
                $purchase->hasLicenses(),

            'settlement_authorised' =>
                false,

            'financial_records_modified' =>
                false,

            'licence_issued' =>
                false,
        ];
    }



    /*
    |--------------------------------------------------------------------------
    | IVISION Trusted Settlement Context Registry
    |--------------------------------------------------------------------------
    |
    | Only contexts created after independent Stripe verification
    | are registered here.
    |
    | A context constructed from arbitrary application data
    | must not be accepted as independently verified.
    |
    | WeakMap entries exist only in the current PHP process
    | and are removed when their context objects are released.
    |
    */

    private static ?\WeakMap $verifiedSettlementContexts = null;

    protected function settlementContextRegistry(): \WeakMap
    {
        return self::$verifiedSettlementContexts
            ??= new \WeakMap();
    }

    /*
    |--------------------------------------------------------------------------
    | Administrative Settlement Verification Authorisation
    |--------------------------------------------------------------------------
    */

    protected function ensureSettlementVerificationAuthorised(
        User $administrator
    ): void {
        if (
            !$administrator->exists
            || $administrator->getKey() === null
        ) {
            throw ValidationException::withMessages([
                'administrator' =>
                    'A valid administrator is required.',
            ]);
        }

        Gate::forUser($administrator)
            ->authorize(
                self::PERMISSION_RECONCILE
            );
    }

    /*
    |--------------------------------------------------------------------------
    | Trusted Settlement Verification Environment
    |--------------------------------------------------------------------------
    */

    protected function ensureSettlementVerificationEnvironment(): void
    {
        if (
            $this->getPaymentMode() !== false

            || config(
                'website_templates.livemode',
                false
            ) !== false
        ) {
            throw new \LogicException(
                'Website template settlement requires Stripe test mode.'
            );
        }

        if (DB::transactionLevel() !== 0) {
            throw new \LogicException(
                'Independent Stripe verification must run outside the settlement transaction.'
            );
        }
    }

    /*
    |--------------------------------------------------------------------------
    | Settlement Model Connection Validation
    |--------------------------------------------------------------------------
    */

    protected function ensurePurchaseSettlementConnections(): void
    {
        $connection = DB::connection()->getName();

        $models = [
            new WebsiteTemplatePurchase(),
            new \App\Models\WebsiteTemplate(),
            new \App\Models\Store(),
            new \App\Models\PlatformInvoice(),
            new \App\Models\PlatformInvoiceItem(),
            new \App\Models\PlatformTransaction(),
            new \App\Models\WebsiteTemplateLicense(),
        ];

        foreach ($models as $model) {
            if (
                $model->getConnection()->getName()
                    !== $connection
            ) {
                throw new \LogicException(
                    'Purchase settlement models must share the same database connection.'
                );
            }
        }
    }

    /*
    |--------------------------------------------------------------------------
    | Resolve Local Settlement Timestamp
    |--------------------------------------------------------------------------
    |
    | For a new settlement, use the local verification timestamp.
    |
    | This is the local accounting settlement timestamp,
    | not an independently established Stripe capture timestamp.
    |
    | Existing paid purchases retain their original timestamp.
    |
    */

    protected function resolveLocalSettlementTimestamp(
        WebsiteTemplatePurchase $purchase,
        array $evidence
    ): \Carbon\CarbonImmutable {
        if (
            $purchase->status
                === WebsiteTemplatePurchase::STATUS_PAID
        ) {
            if ($purchase->paid_at === null) {
                throw ValidationException::withMessages([
                    'paid_at' =>
                        'The existing paid purchase has no settlement timestamp.',
                ]);
            }

            return \Carbon\CarbonImmutable::instance(
                $purchase->paid_at
            );
        }

        $verifiedAt = $evidence['verified_at'] ?? null;

        if (!is_string($verifiedAt)) {
            throw ValidationException::withMessages([
                'verified_at' =>
                    'The payment verification timestamp is missing.',
            ]);
        }

        return \Carbon\CarbonImmutable::parse(
            $verifiedAt
        );
    }

    /*
    |--------------------------------------------------------------------------
    | Create Independently Verified Settlement Context
    |--------------------------------------------------------------------------
    |
    | Payment evidence is retrieved directly from Stripe.
    |
    | No payment evidence, amount, payment status,
    | charge reference or fee is accepted from the caller.
    |
    | This operation does not modify financial records.
    |
    */

    public function createVerifiedSettlementContext(
        int $purchaseId,
        User $administrator
    ): \App\Services\Finance\WebsiteTemplateSettlementContext {
        $this->ensureSettlementVerificationAuthorised(
            $administrator
        );

        $this->ensureSettlementVerificationEnvironment();

        $this->ensurePurchaseSettlementConnections();

        if ($purchaseId <= 0) {
            throw ValidationException::withMessages([
                'purchase_id' =>
                    'A valid purchase identifier is required.',
            ]);
        }

        /*
        |--------------------------------------------------------------------------
        | Retrieve Original Purchase
        |--------------------------------------------------------------------------
        */

        $purchase = WebsiteTemplatePurchase::query()
            ->where('livemode', false)
            ->findOrFail($purchaseId);

        $this->ensurePurchaseVerificationIntegrity(
            $purchase
        );

        $sessionId =
            $purchase->stripe_checkout_session_id;

        if (
            !is_string($sessionId)
            || !str_starts_with(
                $sessionId,
                'cs_test_'
            )
        ) {
            throw ValidationException::withMessages([
                'checkout_session' =>
                    'A recorded Stripe test checkout session is required.',
            ]);
        }

        /*
        |--------------------------------------------------------------------------
        | Independently Retrieve Stripe Payment Evidence
        |--------------------------------------------------------------------------
        */

        $evidence = $this->verifyPaidSession(
            $purchase,
            $sessionId
        );

        /*
        |--------------------------------------------------------------------------
        | Resolve Consistent Settlement Timestamp
        |--------------------------------------------------------------------------
        */

        $settlementAt =
            $this->resolveLocalSettlementTimestamp(
                $purchase,
                $evidence
            );

        /*
        |--------------------------------------------------------------------------
        | Construct Immutable Settlement Context
        |--------------------------------------------------------------------------
        */

        $context =
            \App\Services\Finance\WebsiteTemplateSettlementContext::fromVerifiedEvidence(
                $purchase,
                $evidence,
                $settlementAt
            );

        /*
        |--------------------------------------------------------------------------
        | Register Independently Verified Context
        |--------------------------------------------------------------------------
        */

        $registry = $this->settlementContextRegistry();

        $registry[$context] = [
            'purchase_id' =>
                $context->purchaseId,

            'administrator_id' =>
                (int) $administrator->getKey(),

            'payment_fingerprint' =>
                $context->paymentFingerprint,

            'pricing_fingerprint' =>
                $context->pricingFingerprint,

            'verified_at' =>
                $context->verifiedAt->getTimestamp(),

            'settlement_at' =>
                $context->settlementAt->getTimestamp(),
        ];

        return $context;
    }

    /*
    |--------------------------------------------------------------------------
    | Assert Trusted Payment Context Provenance
    |--------------------------------------------------------------------------
    |
    | Object identity must match an independently verified
    | context registered by the purchase service.
    |
    | A matching fingerprint alone is not sufficient.
    |
    */

    public function assertTrustedSettlementContext(
        \App\Services\Finance\WebsiteTemplateSettlementContext $context
    ): void {
        $registry = $this->settlementContextRegistry();

        if (!isset($registry[$context])) {
            throw ValidationException::withMessages([
                'settlement' =>
                    'The settlement context was not created through trusted Stripe verification.',
            ]);
        }

        $registration = $registry[$context];

        if (
            $registration['purchase_id']
                !== $context->purchaseId

            || !hash_equals(
                $registration['payment_fingerprint'],
                $context->paymentFingerprint
            )

            || !hash_equals(
                $registration['pricing_fingerprint'],
                $context->pricingFingerprint
            )

            || $registration['verified_at']
                !== $context->verifiedAt->getTimestamp()

            || $registration['settlement_at']
                !== $context->settlementAt->getTimestamp()

            || $context->verifiedAt->isFuture()

            || $context->verifiedAt->lt(
                now()->subMinutes(5)
            )

            || $context->livemode !== false

            || $context->currency !== 'gbp'
        ) {
            throw ValidationException::withMessages([
                'settlement' =>
                    'The trusted settlement context is inconsistent or expired.',
            ]);
        }

        /*
        |--------------------------------------------------------------------------
        | Revalidate Administrative Permission
        |--------------------------------------------------------------------------
        */

        $administrator = User::query()
            ->findOrFail(
                $registration['administrator_id']
            );

        $this->ensureSettlementVerificationAuthorised(
            $administrator
        );
    }

    /*
    |--------------------------------------------------------------------------
    | Release Trusted Settlement Context
    |--------------------------------------------------------------------------
    |
    | The settlement coordinator should release the context
    | in a finally block after the outer transaction finishes.
    |
    */

    public function releaseTrustedSettlementContext(
        \App\Services\Finance\WebsiteTemplateSettlementContext $context
    ): void {
        $registry = $this->settlementContextRegistry();

        unset($registry[$context]);
    }

    /*
    |--------------------------------------------------------------------------
    | Purchase Payment Update Safety Gate
    |--------------------------------------------------------------------------
    */

    public function isPurchaseSettlementUpdateEnabled(): bool
    {
        return false;
    }

    /*
    |--------------------------------------------------------------------------
    | Lock Original Settlement Purchase
    |--------------------------------------------------------------------------
    */

    protected function lockPurchaseForSettlementUpdate(
        \App\Services\Finance\WebsiteTemplateSettlementContext $context
    ): WebsiteTemplatePurchase {
        $this->assertTrustedSettlementContext(
            $context
        );

        $context->ensureActiveTransaction();

        $this->ensurePurchaseSettlementConnections();

        if (
            $this->getPaymentMode() !== false

            || config(
                'website_templates.livemode',
                false
            ) !== false
        ) {
            throw new \LogicException(
                'Purchase settlement requires test mode.'
            );
        }

        /*
        |--------------------------------------------------------------------------
        | Consistent Parent Lock Ordering
        |--------------------------------------------------------------------------
        */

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
                    'The original settlement purchase association has changed.',
            ]);
        }

        $context->assertMatchesPurchase(
            $purchase
        );

        $this->ensurePurchaseVerificationIntegrity(
            $purchase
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
    | Detect Conflicting Stripe Payment References
    |--------------------------------------------------------------------------
    */

    protected function ensureSettlementPaymentReferencesAvailable(
        \App\Services\Finance\WebsiteTemplateSettlementContext $context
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
                    'The verified Stripe payment belongs to another purchase.',
            ]);
        }
    }

    /*
    |--------------------------------------------------------------------------
    | Require Associated Settled Platform Invoice
    |--------------------------------------------------------------------------
    */

    protected function requirePurchaseSettlementInvoice(
        \App\Services\Finance\WebsiteTemplateSettlementContext $context,
        WebsiteTemplatePurchase $purchase
    ): \App\Models\PlatformInvoice {
        if ($purchase->platform_invoice_id === null) {
            throw ValidationException::withMessages([
                'invoice' =>
                    'A settled platform invoice is required.',
            ]);
        }

        $invoice = \App\Models\PlatformInvoice::query()
            ->lockForUpdate()
            ->findOrFail(
                $purchase->platform_invoice_id
            );

        if (
            (int) $invoice->store_id
                !== $context->storeId

            || $invoice->store_subscription_id !== null

            || $invoice->stripe_invoice_id !== null

            || $invoice->type !== 'service'

            || $invoice->status !== 'paid'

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
                    'The settled platform invoice is inconsistent.',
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
                    'The platform invoice belongs to another purchase.',
            ]);
        }

        return $invoice;
    }

    /*
    |--------------------------------------------------------------------------
    | Validate Existing Settled Purchase
    |--------------------------------------------------------------------------
    |
    | Repeated payment notifications must not overwrite
    | existing financial information.
    |
    | Changes to processing fees require a separate
    | reconciliation operation.
    |
    */

    protected function ensureFinalSettledPurchase(
        \App\Services\Finance\WebsiteTemplateSettlementContext $context,
        WebsiteTemplatePurchase $purchase
    ): void {
        $context->assertMatchesPurchase(
            $purchase
        );

        $metadata = $purchase->metadata ?? [];

        if (
            $purchase->status
                !== WebsiteTemplatePurchase::STATUS_PAID

            || !$purchase->isFullyPaid()

            || $purchase->hasRefunds()

            || $purchase->amount_paid_minor
                !== $context->amountPaidMinor()

            || $purchase->stripe_checkout_session_id
                !== $context->checkoutSessionId()

            || $purchase->stripe_payment_intent_id
                !== $context->paymentIntentId()

            || $purchase->stripe_charge_id
                !== $context->chargeId()

            || $purchase->stripe_customer_id
                !== $context->customerId()

            || $purchase->payment_method
                !== $context->paymentMethod()

            || $purchase->paid_at === null

            || $purchase->paid_at->getTimestamp()
                !== $context->settlementAt->getTimestamp()

            || $purchase->fee_minor
                !== ($context->feeMinor() ?? 0)

            || ($metadata['fee_reconciliation_required'] ?? null)
                !== $context->requiresFeeReconciliation()

            || ($metadata['settlement_key'] ?? null)
                !== $context->settlementKey()

            || ($metadata['settlement_context_fingerprint'] ?? null)
                !== $context->paymentFingerprint

            || ($metadata['pricing_fingerprint'] ?? null)
                !== $context->pricingFingerprint

            || ($metadata['financial_owner'] ?? null)
                !== 'platform'
        ) {
            throw ValidationException::withMessages([
                'purchase' =>
                    'The existing purchase settlement requires reconciliation.',
            ]);
        }

        $this->requirePurchaseSettlementInvoice(
            $context,
            $purchase
        );
    }

    /*
    |--------------------------------------------------------------------------
    | Mark Purchase Paid From Trusted Settlement Context
    |--------------------------------------------------------------------------
    |
    | This operation must execute after invoice settlement
    | and before platform financial recording and licence
    | issuance.
    |
    | The outer settlement coordinator owns the transaction.
    |
    | Never expose this method directly through HTTP routes.
    |
    */

    public function markPaidFromVerifiedContext(
        \App\Services\Finance\WebsiteTemplateSettlementContext $context
    ): WebsiteTemplatePurchase {
        if (!$this->isPurchaseSettlementUpdateEnabled()) {
            throw ValidationException::withMessages([
                'settlement' =>
                    'Website template purchase settlement updates are not enabled.',
            ]);
        }

        /*
        |--------------------------------------------------------------------------
        | Validate Trusted Payment Provenance
        |--------------------------------------------------------------------------
        */

        $this->assertTrustedSettlementContext(
            $context
        );

        /*
        |--------------------------------------------------------------------------
        | Lock Original Purchase
        |--------------------------------------------------------------------------
        */

        $purchase =
            $this->lockPurchaseForSettlementUpdate(
                $context
            );

        $this->ensureSettlementPaymentReferencesAvailable(
            $context
        );

        /*
        |--------------------------------------------------------------------------
        | Require Associated Paid Invoice
        |--------------------------------------------------------------------------
        */

        $invoice = $this->requirePurchaseSettlementInvoice(
            $context,
            $purchase
        );

        /*
        |--------------------------------------------------------------------------
        | Idempotent Paid Purchase Reuse
        |--------------------------------------------------------------------------
        */

        if (
            $purchase->status
                === WebsiteTemplatePurchase::STATUS_PAID
        ) {
            $this->ensureFinalSettledPurchase(
                $context,
                $purchase
            );

            return $purchase;
        }

        /*
        |--------------------------------------------------------------------------
        | Validate Purchase State Transition
        |--------------------------------------------------------------------------
        */

        if (
            !in_array(
                $purchase->status,
                [
                    WebsiteTemplatePurchase::STATUS_PENDING,
                    WebsiteTemplatePurchase::STATUS_PROCESSING,
                ],
                true
            )

            || $purchase->amount_paid_minor !== 0

            || $purchase->fee_minor !== 0

            || $purchase->paid_at !== null

            || $purchase->hasRefunds()

            || $purchase->failed_at !== null

            || $purchase->cancelled_at !== null

            || $purchase->refunded_at !== null
        ) {
            throw ValidationException::withMessages([
                'purchase' =>
                    'The purchase cannot transition to the paid state.',
            ]);
        }

        /*
        |--------------------------------------------------------------------------
        | Preserve Existing Purchase Metadata
        |--------------------------------------------------------------------------
        */

        $metadata = array_merge(
            $purchase->metadata ?? [],
            $context->settlementMetadata(),
            [
                'platform_invoice_id' =>
                    $invoice->id,

                'payment_verification_source' =>
                    'stripe_api',

                'payment_timestamp_source' =>
                    'local_verification',

                'payment_verified' =>
                    true,

                'gross_revenue_minor' =>
                    $context->amountPaidMinor(),

                'verified_processing_fee_minor' =>
                    $context->feeMinor(),

                'verified_net_revenue_minor' =>
                    $context->netRevenueMinor(),

                'fee_reconciliation_required' =>
                    $context->requiresFeeReconciliation(),
            ]
        );

        /*
        |--------------------------------------------------------------------------
        | Record Verified Purchase Payment
        |--------------------------------------------------------------------------
        |
        | The existing fee column is non-nullable.
        |
        | Unknown fees retain zero as a storage placeholder
        | and must carry the reconciliation flag.
        |
        */

        $purchase->forceFill([
            'platform_invoice_id' =>
                $invoice->id,

            'stripe_checkout_session_id' =>
                $context->checkoutSessionId(),

            'stripe_payment_intent_id' =>
                $context->paymentIntentId(),

            'stripe_charge_id' =>
                $context->chargeId(),

            'stripe_customer_id' =>
                $context->customerId(),

            'amount_paid_minor' =>
                $context->amountPaidMinor(),

            'fee_minor' =>
                $context->feeMinor() ?? 0,

            'payment_method' =>
                $context->paymentMethod(),

            'status' =>
                WebsiteTemplatePurchase::STATUS_PAID,

            'paid_at' =>
                $context->settlementAt,

            'metadata' =>
                $metadata,
        ]);

        if (!$purchase->save()) {
            throw new \RuntimeException(
                'The verified purchase payment could not be saved.'
            );
        }

        /*
        |--------------------------------------------------------------------------
        | Revalidate Persisted Purchase
        |--------------------------------------------------------------------------
        */

        $purchase->refresh();

        $this->ensurePurchaseVerificationIntegrity(
            $purchase
        );

        $this->ensureFinalSettledPurchase(
            $context,
            $purchase
        );

        /*
        |--------------------------------------------------------------------------
        | Return Updated Purchase
        |--------------------------------------------------------------------------
        |
        | Financial recording, licence issuance and audit
        | logging must still complete before the outer
        | transaction can be committed.
        |
        */

        return $purchase;
    }

    /*
    |--------------------------------------------------------------------------
    | Purchase Settlement Interface Readiness
    |--------------------------------------------------------------------------
    */

    public function getPurchaseSettlementInterfaceReadiness(): array
    {
        return [
            'service' =>
                self::class,

            'context_class_available' =>
                class_exists(
                    \App\Services\Finance\WebsiteTemplateSettlementContext::class
                ),

            'independent_stripe_verification_reused' =>
                true,

            'trusted_context_creation_implemented' =>
                true,

            'in_process_context_registry_implemented' =>
                true,

            'context_object_identity_validation_implemented' =>
                true,

            'context_freshness_validation_implemented' =>
                true,

            'administrator_permission_revalidation_implemented' =>
                true,

            'context_release_implemented' =>
                true,

            'external_verification_outside_transaction' =>
                true,

            'database_connection_validation_implemented' =>
                true,

            'purchase_row_locking_implemented' =>
                true,

            'payment_reference_conflict_check_implemented' =>
                true,

            'paid_invoice_validation_implemented' =>
                true,

            'purchase_payment_update_implemented' =>
                true,

            'purchase_state_transition_validation_implemented' =>
                true,

            'existing_metadata_preservation_implemented' =>
                true,

            'idempotent_paid_purchase_reuse_implemented' =>
                true,

            'unknown_processing_fee_handling_implemented' =>
                true,

            'local_settlement_timestamp_implemented' =>
                true,

            'authoritative_provider_capture_timestamp_implemented' =>
                false,

            'final_purchase_validation_implemented' =>
                true,

            'test_mode_restriction_implemented' =>
                true,

            'database_transaction_required_for_update' =>
                true,

            'all_settlement_interfaces_enforce_provenance' =>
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

            'webhook_integration_complete' =>
                false,

            'automated_integration_tests_passed' =>
                false,

            'purchase_settlement_update_enabled' =>
                $this->isPurchaseSettlementUpdateEnabled(),

            'live_payments_enabled' =>
                false,

            'production_ready' =>
                false,
        ];
    }

}
