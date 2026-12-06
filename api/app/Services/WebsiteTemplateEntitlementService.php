<?php

namespace App\Services;

use App\Models\User;
use App\Models\Store;
use App\Models\StoreSubscription;
use App\Models\SubscriptionPlanTemplate;
use App\Models\WebsiteTemplate;
use App\Models\WebsiteTemplateVersion;
use App\Models\WebsiteTemplatePurchase;
use App\Models\WebsiteTemplateLicense;
use Carbon\CarbonInterface;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class WebsiteTemplateEntitlementService
{
    /*
    |--------------------------------------------------------------------------
    | Administrative Permissions
    |--------------------------------------------------------------------------
    */

    public const PERMISSION_VIEW =
        'website_templates.licenses.view';

    public const PERMISSION_GRANT =
        'website_templates.licenses.grant';

    public const PERMISSION_MANAGE =
        'website_templates.licenses.manage';

    public const PERMISSION_REVOKE =
        'website_templates.licenses.revoke';

    public const PERMISSION_LEGACY =
        'website_templates.licenses.legacy';

    /*
    |--------------------------------------------------------------------------
    | Licence Sources
    |--------------------------------------------------------------------------
    */

    public const SOURCE_LEGACY = 'legacy';

    public const SOURCE_FREE = 'free';

    public const SOURCE_PURCHASE = 'purchase';

    public const SOURCE_SUBSCRIPTION = 'subscription';

    public const SOURCE_ADMINISTRATOR = 'administrator';

    /*
    |--------------------------------------------------------------------------
    | Licence Statuses
    |--------------------------------------------------------------------------
    */

    public const STATUS_PENDING = 'pending';

    public const STATUS_ACTIVE = 'active';

    public const STATUS_SUSPENDED = 'suspended';

    public const STATUS_EXPIRED = 'expired';

    public const STATUS_REVOKED = 'revoked';

    /*
    |--------------------------------------------------------------------------
    | Entitlement Results
    |--------------------------------------------------------------------------
    */

    public const ENTITLEMENT_AVAILABLE = 'available';

    public const ENTITLEMENT_REQUIRED = 'license_required';

    public const ENTITLEMENT_UNAVAILABLE = 'unavailable';

    public const ENTITLEMENT_PURCHASE_REQUIRED = 'purchase_required';

    public const ENTITLEMENT_FREE_AVAILABLE = 'free_available';

    public const ENTITLEMENT_SUBSCRIPTION_AVAILABLE =
        'subscription_available';

    /*
    |--------------------------------------------------------------------------
    | Pagination
    |--------------------------------------------------------------------------
    */

    public const DEFAULT_PER_PAGE = 20;

    public const MAX_PER_PAGE = 100;

    /*
    |--------------------------------------------------------------------------
    | Dependencies
    |--------------------------------------------------------------------------
    */

    public function __construct(
        protected WebsiteTemplatePricingService $pricingService,
        protected WebsiteTemplateVersionService $versionService
    ) {
    }

    /*
    |--------------------------------------------------------------------------
    | Administrative Authorisation
    |--------------------------------------------------------------------------
    */

    protected function authorise(
        User $administrator,
        string $permission
    ): void {
        Gate::forUser($administrator)
            ->authorize($permission);
    }

    /*
    |--------------------------------------------------------------------------
    | Business Ownership Verification
    |--------------------------------------------------------------------------
    |
    | A business owner cannot access licences belonging
    | to another business.
    |
    | Future delegated business staff permissions must
    | be integrated through the platform authorisation layer.
    |
    */

    protected function ensureStoreOwnership(
        Store $store,
        User $user
    ): void {
        if (
            !$user->exists
            || !$store->exists
            || (int) $store->user_id !== (int) $user->id
        ) {
            abort(
                403,
                'You are not authorised to manage this business.'
            );
        }

        if ($store->status !== 'active') {
            throw ValidationException::withMessages([
                'store' =>
                    'The business must be active to manage website template licences.',
            ]);
        }
    }

    /*
    |--------------------------------------------------------------------------
    | Payment Environment Protection
    |--------------------------------------------------------------------------
    |
    | The payment environment must be determined by
    | trusted server-side configuration.
    |
    | It must never be accepted directly from an
    | untrusted seller request.
    |
    */

    public function getPaymentMode(): bool
    {
        $mode = config(
            'website_templates.livemode'
        );

        if (!is_bool($mode)) {
            throw ValidationException::withMessages([
                'payment_environment' =>
                    'The website template payment environment has not been configured.',
            ]);
        }

        return $mode;
    }

    protected function ensurePaymentMode(
        bool $livemode
    ): void {
        if ($livemode !== $this->getPaymentMode()) {
            throw ValidationException::withMessages([
                'payment_environment' =>
                    'The selected licence belongs to a different payment environment.',
            ]);
        }
    }

    /*
    |--------------------------------------------------------------------------
    | Database Locking
    |--------------------------------------------------------------------------
    |
    | Template records are locked before business and
    | licence records.
    |
    | All future entitlement writers must follow the
    | same locking convention.
    |
    */

    protected function lockTemplate(
        int $templateId
    ): WebsiteTemplate {
        return WebsiteTemplate::query()
            ->whereKey($templateId)
            ->lockForUpdate()
            ->firstOrFail();
    }

    protected function lockStore(
        int $storeId
    ): Store {
        return Store::query()
            ->whereKey($storeId)
            ->lockForUpdate()
            ->firstOrFail();
    }

    protected function lockLicense(
        int $templateId,
        int $licenseId
    ): WebsiteTemplateLicense {
        return WebsiteTemplateLicense::query()
            ->where(
                'website_template_id',
                $templateId
            )
            ->whereKey($licenseId)
            ->lockForUpdate()
            ->firstOrFail();
    }

    /*
    |--------------------------------------------------------------------------
    | Business Category Resolution
    |--------------------------------------------------------------------------
    */

    protected function getBusinessType(
        Store $store
    ): string {
        $category = $store->businessCategory;

        return strtolower(
            trim(
                $category?->slug
                    ?? $store->type
                    ?? 'general'
            )
        );
    }

    /*
    |--------------------------------------------------------------------------
    | Template Availability
    |--------------------------------------------------------------------------
    */

    protected function ensureTemplateIsAvailable(
        WebsiteTemplate $template,
        Store $store,
        bool $requirePublic = false
    ): WebsiteTemplateVersion {
        if (
            !$template->is_active
            || $template->status
                !== WebsiteTemplate::STATUS_PUBLISHED
            || $template->published_at === null
            || $template->published_at->isFuture()
            || $template->archived_at !== null
        ) {
            throw ValidationException::withMessages([
                'template' =>
                    'The selected website template is not currently available.',
            ]);
        }

        if (
            $requirePublic
            && !$template->is_public
        ) {
            throw ValidationException::withMessages([
                'template' =>
                    'The selected template is not publicly available.',
            ]);
        }

        if (
            !$template->supportsBusinessType(
                $this->getBusinessType($store)
            )
        ) {
            throw ValidationException::withMessages([
                'template' =>
                    'The selected template does not support this business category.',
            ]);
        }

        $version = $this->versionService
            ->getCurrentVersion($template->id);

        if ($version === null) {
            throw ValidationException::withMessages([
                'template_version' =>
                    'A valid published template version is required.',
            ]);
        }

        if (
            !$this->versionService->isRendererReady(
                $version->renderer_key
            )
        ) {
            throw ValidationException::withMessages([
                'renderer' =>
                    'The selected website renderer is not ready.',
            ]);
        }

        return $version;
    }

    /*
    |--------------------------------------------------------------------------
    | Administrative Reason Validation
    |--------------------------------------------------------------------------
    */

    protected function validateReason(
        string $reason
    ): string {
        $reason = trim($reason);

        Validator::make(
            ['reason' => $reason],
            [
                'reason' => [
                    'required',
                    'string',
                    'min:3',
                    'max:2000',
                ],
            ]
        )->validate();

        return $reason;
    }

    /*
    |--------------------------------------------------------------------------
    | Licence Reference Generation
    |--------------------------------------------------------------------------
    */

    protected function generateReference(): string
    {
        return 'IVL-' . strtoupper(
            (string) Str::ulid()
        );
    }

    /*
    |--------------------------------------------------------------------------
    | Deterministic Licence Source Key
    |--------------------------------------------------------------------------
    |
    | Source keys prevent the same entitlement event
    | from issuing duplicate licences.
    |
    | The database unique constraint provides an
    | additional layer of protection.
    |
    */

    protected function generateSourceKey(
        string $source,
        int $storeId,
        int $templateId,
        bool $livemode,
        string $identifier
    ): string {
        $mode = $livemode
            ? 'live'
            : 'test';

        return implode(
            ':',
            [
                'ivision',
                'template',
                $source,
                $mode,
                $storeId,
                $templateId,
                hash('sha256', $identifier),
            ]
        );
    }

    /*
    |--------------------------------------------------------------------------
    | Licence Period Validation
    |--------------------------------------------------------------------------
    */

    protected function validateLicensePeriod(
        ?CarbonInterface $startsAt,
        ?CarbonInterface $expiresAt,
        CarbonInterface $grantedAt
    ): void {
        if (
            $startsAt !== null
            && $expiresAt !== null
            && $expiresAt->lte($startsAt)
        ) {
            throw ValidationException::withMessages([
                'expires_at' =>
                    'The licence expiration date must be after its start date.',
            ]);
        }

        if (
            $expiresAt !== null
            && $expiresAt->lte($grantedAt)
        ) {
            throw ValidationException::withMessages([
                'expires_at' =>
                    'A new licence cannot already be expired.',
            ]);
        }
    }

    /*
    |--------------------------------------------------------------------------
    | Internal Licence Creation
    |--------------------------------------------------------------------------
    |
    | This method is intentionally protected.
    |
    | Controllers cannot directly issue licences by
    | supplying arbitrary source types or payment data.
    |
    | Each public grant operation must independently
    | establish the corresponding entitlement.
    |
    */

    protected function createLicense(
        Store $store,
        WebsiteTemplate $template,
        string $source,
        string $sourceKey,
        bool $livemode,
        array $options = []
    ): WebsiteTemplateLicense {
        if (
            !in_array(
                $source,
                [
                    self::SOURCE_LEGACY,
                    self::SOURCE_FREE,
                    self::SOURCE_PURCHASE,
                    self::SOURCE_SUBSCRIPTION,
                    self::SOURCE_ADMINISTRATOR,
                ],
                true
            )
        ) {
            throw ValidationException::withMessages([
                'source_type' =>
                    'The selected licence source is invalid.',
            ]);
        }

        $existing = WebsiteTemplateLicense::query()
            ->where('source_key', $sourceKey)
            ->lockForUpdate()
            ->first();

        if ($existing !== null) {
            if (
                (int) $existing->store_id
                    !== (int) $store->id
                || (int) $existing->website_template_id
                    !== (int) $template->id
                || $existing->source_type !== $source
                || (bool) $existing->livemode
                    !== $livemode
            ) {
                throw ValidationException::withMessages([
                    'license' =>
                        'An inconsistent licence source record was detected.',
                ]);
            }

            /*
             * Repeated requests return the original
             * licence without reactivating it.
             */

            return $existing;
        }

        $grantedAt = now();

        $startsAt =
            $options['starts_at']
                ?? $grantedAt;

        $expiresAt =
            $options['expires_at']
                ?? null;

        $this->validateLicensePeriod(
            $startsAt,
            $expiresAt,
            $grantedAt
        );

        $license = new WebsiteTemplateLicense();

        $license->fill([
            'store_id' =>
                $store->id,

            'website_template_id' =>
                $template->id,

            'website_template_purchase_id' =>
                $options['website_template_purchase_id']
                    ?? null,

            'store_subscription_id' =>
                $options['store_subscription_id']
                    ?? null,

            'subscription_plan_template_id' =>
                $options['subscription_plan_template_id']
                    ?? null,

            'reference' =>
                $this->generateReference(),

            'source_key' =>
                $sourceKey,

            'source_type' =>
                $source,

            'status' =>
                self::STATUS_ACTIVE,

            'livemode' =>
                $livemode,

            'includes_updates' =>
                (bool) (
                    $options['includes_updates']
                        ?? false
                ),

            'granted_at' =>
                $grantedAt,

            'starts_at' =>
                $startsAt,

            'expires_at' =>
                $expiresAt,

            'suspended_at' =>
                null,

            'revoked_at' =>
                null,

            'revocation_reason' =>
                null,

            'granted_by' =>
                $options['granted_by']
                    ?? null,

            'revoked_by' =>
                null,

            'metadata' =>
                $options['metadata']
                    ?? [],
        ]);

        if (!$license->hasValidSourceReferences()) {
            throw ValidationException::withMessages([
                'license' =>
                    'The licence source references are inconsistent.',
            ]);
        }

        if (!$license->hasValidPeriod()) {
            throw ValidationException::withMessages([
                'license' =>
                    'The licence validity period is inconsistent.',
            ]);
        }

        $license->save();

        return $license->refresh();
    }

    /*
    |--------------------------------------------------------------------------
    | Subscription Entitlement Validation
    |--------------------------------------------------------------------------
    |
    | Subscription status and billing periods must
    | be synchronised with the payment provider.
    |
    | A local subscription record alone is not
    | sufficient proof of a verified paid subscription.
    |
    */

    protected function isSubscriptionEligible(
        StoreSubscription $subscription,
        Store $store,
        bool $livemode,
        ?CarbonInterface $at = null
    ): bool {
        $at ??= now();

        if (
            !$subscription->exists
            || (int) $subscription->store_id
                !== (int) $store->id
        ) {
            return false;
        }

        if (
            !in_array(
                $subscription->status,
                ['active', 'trialing'],
                true
            )
        ) {
            return false;
        }

        $periodEnd =
            $subscription->current_period_end;

        if ($subscription->status === 'trialing') {
            $periodEnd =
                $subscription->trial_ends_at
                    ?? $periodEnd;
        }

        if ($periodEnd === null) {
            return false;
        }

        if (
            \Illuminate\Support\Carbon::parse(
                $periodEnd
            )->lte($at)
        ) {
            return false;
        }

        /*
        |--------------------------------------------------------------------------
        | Subscription Verification Integration
        |--------------------------------------------------------------------------
        |
        | The existing subscription service must provide
        | authoritative payment-mode and provider verification.
        |
        | Until that integration is implemented,
        | subscription entitlement fails closed.
        |
        */

        return false;
    }

    /*
    |--------------------------------------------------------------------------
    | Subscription Template Inclusion
    |--------------------------------------------------------------------------
    */

    protected function findSubscriptionInclusion(
        StoreSubscription $subscription,
        WebsiteTemplate $template,
        ?CarbonInterface $at = null
    ): ?SubscriptionPlanTemplate {
        $at ??= now();

        $inclusion = SubscriptionPlanTemplate::query()
            ->where(
                'subscription_plan_id',
                $subscription->subscription_plan_id
            )
            ->where(
                'website_template_id',
                $template->id
            )
            ->first();

        if ($inclusion === null) {
            return null;
        }

        if (!$inclusion->isAvailable($at)) {
            return null;
        }

        return $inclusion;
    }

    /*
    |--------------------------------------------------------------------------
    | Effective Licence Query
    |--------------------------------------------------------------------------
    */

    protected function effectiveLicensesQuery(
        int $storeId,
        int $templateId,
        bool $livemode,
        ?CarbonInterface $at = null
    ): Builder {
        $at ??= now();

        return WebsiteTemplateLicense::query()
            ->where('store_id', $storeId)
            ->where(
                'website_template_id',
                $templateId
            )
            ->where('livemode', $livemode)
            ->where(
                'status',
                self::STATUS_ACTIVE
            )
            ->whereNotNull('granted_at')
            ->where('granted_at', '<=', $at)
            ->whereNull('suspended_at')
            ->whereNull('revoked_at')
            ->where(
                function (
                    Builder $query
                ) use ($at) {
                    $query
                        ->whereNull('starts_at')
                        ->orWhere(
                            'starts_at',
                            '<=',
                            $at
                        );
                }
            )
            ->where(
                function (
                    Builder $query
                ) use ($at) {
                    $query
                        ->whereNull('expires_at')
                        ->orWhere(
                            'expires_at',
                            '>',
                            $at
                        );
                }
            );
    }

    /*
    |--------------------------------------------------------------------------
    | Purchased Licence Source Verification
    |--------------------------------------------------------------------------
    |
    | Purchase verification must be performed by the
    | dedicated purchase service using authenticated
    | Stripe payment information.
    |
    | This method must not treat a local paid status
    | as independent proof of payment.
    |
    */

    protected function isPurchasedLicenseEligible(
        WebsiteTemplateLicense $license
    ): bool {
        $purchase = $license->purchase;

        if ($purchase === null) {
            return false;
        }

        if (
            (int) $purchase->store_id
                !== (int) $license->store_id
            || (int) $purchase->website_template_id
                !== (int) $license->website_template_id
            || (bool) $purchase->livemode
                !== (bool) $license->livemode
        ) {
            return false;
        }

        if (!$purchase->isFullyPaid()) {
            return false;
        }

        if ($purchase->hasRefunds()) {
            return false;
        }

        /*
         * Fail closed until the verified purchase
         * lifecycle has been integrated.
         */

        return false;
    }

    /*
    |--------------------------------------------------------------------------
    | Complete Licence Entitlement Verification
    |--------------------------------------------------------------------------
    */

    protected function isLicenseUsable(
        WebsiteTemplateLicense $license,
        Store $store,
        WebsiteTemplate $template,
        bool $livemode,
        ?CarbonInterface $at = null
    ): bool {
        $at ??= now();

        if (
            !$license->meetsLocalUsageRequirements(
                $store->id,
                $template->id,
                $livemode,
                $at
            )
        ) {
            return false;
        }

        switch ($license->source_type) {
            case self::SOURCE_FREE:
            case self::SOURCE_LEGACY:
            case self::SOURCE_ADMINISTRATOR:
                return true;

            case self::SOURCE_PURCHASE:
                return $this->isPurchasedLicenseEligible(
                    $license
                );

            case self::SOURCE_SUBSCRIPTION:
                $subscription =
                    $license->subscription;

                $inclusion =
                    $license->subscriptionPlanTemplate;

                if (
                    $subscription === null
                    || $inclusion === null
                ) {
                    return false;
                }

                if (
                    !$this->isSubscriptionEligible(
                        $subscription,
                        $store,
                        $livemode,
                        $at
                    )
                ) {
                    return false;
                }

                return $inclusion->isAvailable($at);

            default:
                return false;
        }
    }

    /*
    |--------------------------------------------------------------------------
    | Retrieve Effective Business Licence
    |--------------------------------------------------------------------------
    |
    | Permanent licences are preferred over
    | time-limited licences.
    |
    | Where multiple valid licences exist, the service
    | prefers licences that include template updates.
    |
    */

    public function findEffectiveLicense(
        int $storeId,
        int $templateId,
        User $user,
        ?CarbonInterface $at = null
    ): ?WebsiteTemplateLicense {
        $at ??= now();

        $livemode = $this->getPaymentMode();

        $store = Store::query()
            ->findOrFail($storeId);

        $this->ensureStoreOwnership(
            $store,
            $user
        );

        $template = WebsiteTemplate::query()
            ->findOrFail($templateId);

        $licenses = $this
            ->effectiveLicensesQuery(
                $storeId,
                $templateId,
                $livemode,
                $at
            )
            ->with([
                'purchase',
                'subscription',
                'subscriptionPlanTemplate',
            ])
            ->orderByRaw(
                'CASE WHEN expires_at IS NULL THEN 0 ELSE 1 END'
            )
            ->orderByDesc('includes_updates')
            ->orderByDesc('expires_at')
            ->orderByDesc('id')
            ->cursor();

        foreach ($licenses as $license) {
            if (
                $this->isLicenseUsable(
                    $license,
                    $store,
                    $template,
                    $livemode,
                    $at
                )
            ) {
                return $license;
            }
        }

        return null;
    }

    /*
    |--------------------------------------------------------------------------
    | Require Effective Licence
    |--------------------------------------------------------------------------
    */

    public function requireEffectiveLicense(
        int $storeId,
        int $templateId,
        User $user,
        ?CarbonInterface $at = null
    ): WebsiteTemplateLicense {
        $license = $this->findEffectiveLicense(
            $storeId,
            $templateId,
            $user,
            $at
        );

        if ($license === null) {
            throw ValidationException::withMessages([
                'license' =>
                    'This business does not have a valid licence for the selected website template.',
            ]);
        }

        return $license;
    }

    /*
    |--------------------------------------------------------------------------
    | Grant Free Template Licence
    |--------------------------------------------------------------------------
    |
    | The effective price is resolved by the server.
    |
    | A seller cannot declare a premium template free
    | by submitting a zero price from the frontend.
    |
    */

    public function grantFreeLicense(
        int $storeId,
        int $templateId,
        User $user,
        string $currency = 'gbp'
    ): WebsiteTemplateLicense {
        $livemode = $this->getPaymentMode();

        return DB::transaction(
            function () use (
                $storeId,
                $templateId,
                $user,
                $currency,
                $livemode
            ) {
                $template = $this->lockTemplate(
                    $templateId
                );

                $store = $this->lockStore(
                    $storeId
                );

                $this->ensureStoreOwnership(
                    $store,
                    $user
                );

                $version =
                    $this->ensureTemplateIsAvailable(
                        $template,
                        $store,
                        true
                    );

                $at = now();

                $price =
                    $this->pricingService
                        ->requireCurrentPrice(
                            $templateId,
                            $currency,
                            $livemode,
                            $at
                        );

                if (
                    $price->getEffectivePriceMinor($at)
                        !== 0
                ) {
                    throw ValidationException::withMessages([
                        'price' =>
                            'The selected template requires payment.',
                    ]);
                }

                $sourceKey =
                    $this->generateSourceKey(
                        self::SOURCE_FREE,
                        $storeId,
                        $templateId,
                        $livemode,
                        'free-template'
                    );

                return $this->createLicense(
                    $store,
                    $template,
                    self::SOURCE_FREE,
                    $sourceKey,
                    $livemode,
                    [
                        'includes_updates' =>
                            false,

                        'metadata' => [
                            'website_template_price_id' =>
                                $price->id,

                            'granted_version_id' =>
                                $version->id,

                            'granted_version' =>
                                $version->version,

                            'currency' =>
                                $price->currency,

                            'effective_price_minor' =>
                                0,

                            'is_promotional_grant' =>
                                $price->price_minor > 0,

                            'claimed_by' =>
                                $user->id,

                            'claimed_at' =>
                                $at->toIso8601String(),
                        ],
                    ]
                );
            },
            3
        );
    }

    /*
    |--------------------------------------------------------------------------
    | Purchased Template Licence
    |--------------------------------------------------------------------------
    |
    | This operation remains unavailable until the
    | dedicated Stripe purchase service is integrated.
    |
    | Neither a checkout redirect nor a client-supplied
    | payment status can issue a purchased licence.
    |
    */

    public function grantPurchasedLicense(
        int $purchaseId
    ): WebsiteTemplateLicense {
        throw ValidationException::withMessages([
            'purchase' =>
                'Purchased licence issuance requires the verified payment service integration.',
        ]);
    }

    /*
    |--------------------------------------------------------------------------
    | Subscription-Based Template Licence
    |--------------------------------------------------------------------------
    */

    public function grantSubscriptionLicense(
        int $storeId,
        int $templateId,
        int $subscriptionId,
        User $user
    ): WebsiteTemplateLicense {
        $livemode = $this->getPaymentMode();

        return DB::transaction(
            function () use (
                $storeId,
                $templateId,
                $subscriptionId,
                $user,
                $livemode
            ) {
                $template = $this->lockTemplate(
                    $templateId
                );

                $store = $this->lockStore(
                    $storeId
                );

                $this->ensureStoreOwnership(
                    $store,
                    $user
                );

                $version =
                    $this->ensureTemplateIsAvailable(
                        $template,
                        $store
                    );

                $subscription =
                    StoreSubscription::query()
                        ->where(
                            'store_id',
                            $storeId
                        )
                        ->whereKey($subscriptionId)
                        ->lockForUpdate()
                        ->firstOrFail();

                $at = now();

                if (
                    !$this->isSubscriptionEligible(
                        $subscription,
                        $store,
                        $livemode,
                        $at
                    )
                ) {
                    throw ValidationException::withMessages([
                        'subscription' =>
                            'A verified eligible subscription is required.',
                    ]);
                }

                $inclusion =
                    $this->findSubscriptionInclusion(
                        $subscription,
                        $template,
                        $at
                    );

                if ($inclusion === null) {
                    throw ValidationException::withMessages([
                        'template' =>
                            'The selected template is not included in this subscription plan.',
                    ]);
                }

                $periodEnd =
                    $subscription->status === 'trialing'
                        ? (
                            $subscription->trial_ends_at
                                ?? $subscription->current_period_end
                        )
                        : $subscription->current_period_end;

                $expiresAt =
                    \Illuminate\Support\Carbon::parse(
                        $periodEnd
                    );

                if (
                    $inclusion->ends_at !== null
                    && $inclusion->ends_at->lt(
                        $expiresAt
                    )
                ) {
                    $expiresAt =
                        $inclusion->ends_at->copy();
                }

                $sourceKey =
                    $this->generateSourceKey(
                        self::SOURCE_SUBSCRIPTION,
                        $storeId,
                        $templateId,
                        $livemode,
                        implode(
                            ':',
                            [
                                $subscription->id,
                                $inclusion->id,
                                $expiresAt->toIso8601String(),
                            ]
                        )
                    );

                return $this->createLicense(
                    $store,
                    $template,
                    self::SOURCE_SUBSCRIPTION,
                    $sourceKey,
                    $livemode,
                    [
                        'store_subscription_id' =>
                            $subscription->id,

                        'subscription_plan_template_id' =>
                            $inclusion->id,

                        'expires_at' =>
                            $expiresAt,

                        'includes_updates' =>
                            true,

                        'metadata' => [
                            'subscription_plan_id' =>
                                $subscription->subscription_plan_id,

                            'granted_version_id' =>
                                $version->id,

                            'granted_version' =>
                                $version->version,

                            'claimed_by' =>
                                $user->id,

                            'claimed_at' =>
                                $at->toIso8601String(),
                        ],
                    ]
                );
            },
            3
        );
    }

    /*
    |--------------------------------------------------------------------------
    | Administrator-Granted Licence
    |--------------------------------------------------------------------------
    |
    | Used for complimentary access, business
    | partnerships and authorised customer support.
    |
    | Administrative grants require a unique request
    | identifier and an explicit reason.
    |
    */

    public function grantAdministratorLicense(
        int $storeId,
        int $templateId,
        User $administrator,
        string $reason,
        string $requestIdentifier,
        bool $includesUpdates = false,
        ?CarbonInterface $startsAt = null,
        ?CarbonInterface $expiresAt = null
    ): WebsiteTemplateLicense {
        $this->authorise(
            $administrator,
            self::PERMISSION_GRANT
        );

        $reason = $this->validateReason(
            $reason
        );

        Validator::make(
            [
                'request_identifier' =>
                    $requestIdentifier,
            ],
            [
                'request_identifier' => [
                    'required',
                    'string',
                    'max:100',
                    'regex:/^[a-zA-Z0-9_-]+$/D',
                ],
            ]
        )->validate();

        $livemode = $this->getPaymentMode();

        return DB::transaction(
            function () use (
                $storeId,
                $templateId,
                $administrator,
                $reason,
                $requestIdentifier,
                $includesUpdates,
                $startsAt,
                $expiresAt,
                $livemode
            ) {
                $template = $this->lockTemplate(
                    $templateId
                );

                $store = $this->lockStore(
                    $storeId
                );

                if ($store->status !== 'active') {
                    throw ValidationException::withMessages([
                        'store' =>
                            'Only active businesses can receive new licences.',
                    ]);
                }

                $version =
                    $this->ensureTemplateIsAvailable(
                        $template,
                        $store
                    );

                $sourceKey =
                    $this->generateSourceKey(
                        self::SOURCE_ADMINISTRATOR,
                        $storeId,
                        $templateId,
                        $livemode,
                        $requestIdentifier
                    );

                $existing = WebsiteTemplateLicense::query()
                    ->where('source_key', $sourceKey)
                    ->lockForUpdate()
                    ->first();

                if ($existing !== null) {
                    $metadata =
                        $existing->metadata ?? [];

                    if (
                        ($metadata['grant_reason'] ?? null)
                            !== $reason
                        || (bool) $existing->includes_updates
                            !== $includesUpdates
                        || ($metadata['requested_starts_at'] ?? null)
                            !== $startsAt?->toIso8601String()
                        || ($metadata['requested_expires_at'] ?? null)
                            !== $expiresAt?->toIso8601String()
                    ) {
                        throw ValidationException::withMessages([
                            'request_identifier' =>
                                'This request identifier has already been used with different grant details.',
                        ]);
                    }
                }

                return $this->createLicense(
                    $store,
                    $template,
                    self::SOURCE_ADMINISTRATOR,
                    $sourceKey,
                    $livemode,
                    [
                        'granted_by' =>
                            $administrator->id,

                        'includes_updates' =>
                            $includesUpdates,

                        'starts_at' =>
                            $startsAt,

                        'expires_at' =>
                            $expiresAt,

                        'metadata' => [
                            'grant_reason' =>
                                $reason,

                            'request_identifier' =>
                                $requestIdentifier,

                            'requested_starts_at' =>
                                $startsAt?->toIso8601String(),

                            'requested_expires_at' =>
                                $expiresAt?->toIso8601String(),

                            'granted_version_id' =>
                                $version->id,

                            'granted_version' =>
                                $version->version,
                        ],
                    ]
                );
            },
            3
        );
    }

    /*
    |--------------------------------------------------------------------------
    | Legacy Template Licence
    |--------------------------------------------------------------------------
    |
    | Existing businesses must not be charged
    | retrospectively for their existing website design.
    |
    | Legacy migration requires verification of the
    | original website and its renderer mapping.
    |
    | This operation remains disabled until the legacy
    | website mapping has been reviewed.
    |
    */

    public function grantLegacyLicense(
        int $storeId,
        int $templateId,
        User $administrator,
        string $reason
    ): WebsiteTemplateLicense {
        $this->authorise(
            $administrator,
            self::PERMISSION_LEGACY
        );

        $this->validateReason(
            $reason
        );

        throw ValidationException::withMessages([
            'legacy_license' =>
                'Legacy licence issuance requires the approved existing website mapping.',
        ]);
    }

    /*
    |--------------------------------------------------------------------------
    | Licence Lifecycle Metadata
    |--------------------------------------------------------------------------
    |
    | Stores lifecycle events within the existing
    | licence metadata field.
    |
    | A dedicated platform audit log integration will
    | provide additional administrative accountability.
    |
    */

    protected function appendLifecycleEvent(
        WebsiteTemplateLicense $license,
        string $action,
        User $administrator,
        string $reason,
        string $previousStatus,
        string $newStatus
    ): void {
        $metadata = $license->metadata ?? [];

        $events =
            $metadata['lifecycle_events']
                ?? [];

        if (!is_array($events)) {
            throw ValidationException::withMessages([
                'metadata' =>
                    'The licence lifecycle metadata is inconsistent.',
            ]);
        }

        $events[] = [
            'action' =>
                $action,

            'previous_status' =>
                $previousStatus,

            'new_status' =>
                $newStatus,

            'administrator_id' =>
                $administrator->id,

            'reason' =>
                $reason,

            'occurred_at' =>
                now()->toIso8601String(),
        ];

        $metadata['lifecycle_events'] =
            $events;

        $license->metadata =
            $metadata;
    }

    /*
    |--------------------------------------------------------------------------
    | Activate Pending Licence
    |--------------------------------------------------------------------------
    |
    | Activation is limited to administrator-granted
    | licences that already have validated grant data.
    |
    | Purchased and subscription licences must follow
    | their dedicated verification workflows.
    |
    */

    public function activateLicense(
        int $templateId,
        int $licenseId,
        User $administrator,
        string $reason
    ): WebsiteTemplateLicense {
        $this->authorise(
            $administrator,
            self::PERMISSION_MANAGE
        );

        $reason = $this->validateReason(
            $reason
        );

        return DB::transaction(
            function () use (
                $templateId,
                $licenseId,
                $administrator,
                $reason
            ) {
                $template = $this->lockTemplate(
                    $templateId
                );

                $license = $this->lockLicense(
                    $templateId,
                    $licenseId
                );

                $this->ensurePaymentMode(
                    (bool) $license->livemode
                );

                if (
                    $license->source_type
                        !== self::SOURCE_ADMINISTRATOR
                ) {
                    throw ValidationException::withMessages([
                        'license' =>
                            'This licence must be activated through its original entitlement workflow.',
                    ]);
                }

                if (
                    $license->status
                        !== self::STATUS_PENDING
                    || $license->revoked_at !== null
                    || $license->suspended_at !== null
                    || !$license->hasValidSourceReferences()
                    || !$license->hasValidPeriod()
                    || $license->granted_at === null
                    || $license->granted_at->isFuture()
                    || $license->granted_by === null
                    || empty(
                        $license->metadata['grant_reason']
                    )
                    || empty(
                        $license->metadata['granted_version_id']
                    )
                    || $license->isExpired()
                ) {
                    throw ValidationException::withMessages([
                        'license' =>
                            'The selected pending licence cannot be activated.',
                    ]);
                }

                $store = Store::query()
                    ->findOrFail($license->store_id);

                if ($store->status !== 'active') {
                    throw ValidationException::withMessages([
                        'store' =>
                            'The business must be active.',
                    ]);
                }

                $this->ensureTemplateIsAvailable(
                    $template,
                    $store
                );

                $this->appendLifecycleEvent(
                    $license,
                    'activated',
                    $administrator,
                    $reason,
                    $license->status,
                    self::STATUS_ACTIVE
                );

                $license->status =
                    self::STATUS_ACTIVE;

                $license->save();

                return $license->refresh();
            },
            3
        );
    }

    /*
    |--------------------------------------------------------------------------
    | Suspend Licence
    |--------------------------------------------------------------------------
    |
    | Suspension prevents new authorised usage.
    |
    | Existing website assignments are not deleted
    | or automatically replaced.
    |
    */

    public function suspendLicense(
        int $templateId,
        int $licenseId,
        User $administrator,
        string $reason
    ): WebsiteTemplateLicense {
        $this->authorise(
            $administrator,
            self::PERMISSION_MANAGE
        );

        $reason = $this->validateReason(
            $reason
        );

        return DB::transaction(
            function () use (
                $templateId,
                $licenseId,
                $administrator,
                $reason
            ) {
                $this->lockTemplate(
                    $templateId
                );

                $license = $this->lockLicense(
                    $templateId,
                    $licenseId
                );

                $this->ensurePaymentMode(
                    (bool) $license->livemode
                );

                if (
                    $license->status
                        === self::STATUS_SUSPENDED
                    && $license->suspended_at !== null
                ) {
                    return $license;
                }

                if (
                    $license->status
                        !== self::STATUS_ACTIVE
                    || $license->revoked_at !== null
                    || $license->isExpired()
                ) {
                    throw ValidationException::withMessages([
                        'license' =>
                            'Only valid active licences can be suspended.',
                    ]);
                }

                $this->appendLifecycleEvent(
                    $license,
                    'suspended',
                    $administrator,
                    $reason,
                    $license->status,
                    self::STATUS_SUSPENDED
                );

                $license->forceFill([
                    'status' =>
                        self::STATUS_SUSPENDED,

                    'suspended_at' =>
                        now(),
                ]);

                $license->save();

                return $license->refresh();
            },
            3
        );
    }

    /*
    |--------------------------------------------------------------------------
    | Reactivate Suspended Licence
    |--------------------------------------------------------------------------
    |
    | Reactivation does not extend the original
    | licence expiration date.
    |
    | Paid and subscription-based licences require
    | their original entitlement verification.
    |
    */

    public function reactivateLicense(
        int $templateId,
        int $licenseId,
        User $administrator,
        string $reason
    ): WebsiteTemplateLicense {
        $this->authorise(
            $administrator,
            self::PERMISSION_MANAGE
        );

        $reason = $this->validateReason(
            $reason
        );

        return DB::transaction(
            function () use (
                $templateId,
                $licenseId,
                $administrator,
                $reason
            ) {
                $template = $this->lockTemplate(
                    $templateId
                );

                $license = $this->lockLicense(
                    $templateId,
                    $licenseId
                );

                $this->ensurePaymentMode(
                    (bool) $license->livemode
                );

                if (
                    $license->status
                        !== self::STATUS_SUSPENDED
                    || $license->suspended_at === null
                    || $license->revoked_at !== null
                    || $license->isExpired()
                    || !$license->hasValidPeriod()
                    || !$license->hasValidSourceReferences()
                    || !$license->hasConsistentSource()
                    || $license->granted_at === null
                    || $license->granted_at->isFuture()
                ) {
                    throw ValidationException::withMessages([
                        'license' =>
                            'The selected licence cannot be reactivated.',
                    ]);
                }

                if (
                    in_array(
                        $license->source_type,
                        [
                            self::SOURCE_PURCHASE,
                            self::SOURCE_SUBSCRIPTION,
                        ],
                        true
                    )
                ) {
                    throw ValidationException::withMessages([
                        'license' =>
                            'The original payment or subscription entitlement must be verified before reactivation.',
                    ]);
                }

                $store = Store::query()
                    ->findOrFail($license->store_id);

                if ($store->status !== 'active') {
                    throw ValidationException::withMessages([
                        'store' =>
                            'The business must be active.',
                    ]);
                }

                $this->ensureTemplateIsAvailable(
                    $template,
                    $store
                );

                $this->appendLifecycleEvent(
                    $license,
                    'reactivated',
                    $administrator,
                    $reason,
                    $license->status,
                    self::STATUS_ACTIVE
                );

                $license->forceFill([
                    'status' =>
                        self::STATUS_ACTIVE,

                    'suspended_at' =>
                        null,
                ]);

                $license->save();

                return $license->refresh();
            },
            3
        );
    }

    /*
    |--------------------------------------------------------------------------
    | Revoke Licence
    |--------------------------------------------------------------------------
    |
    | Revocation is permanent for the selected
    | licence record.
    |
    | The licence and its historical references
    | remain in the database.
    |
    | Revocation does not automatically issue refunds
    | or delete existing websites.
    |
    */

    public function revokeLicense(
        int $templateId,
        int $licenseId,
        User $administrator,
        string $reason
    ): WebsiteTemplateLicense {
        $this->authorise(
            $administrator,
            self::PERMISSION_REVOKE
        );

        $reason = $this->validateReason(
            $reason
        );

        return DB::transaction(
            function () use (
                $templateId,
                $licenseId,
                $administrator,
                $reason
            ) {
                $this->lockTemplate(
                    $templateId
                );

                $license = $this->lockLicense(
                    $templateId,
                    $licenseId
                );

                $this->ensurePaymentMode(
                    (bool) $license->livemode
                );

                if (
                    $license->status
                        === self::STATUS_REVOKED
                    && $license->revoked_at !== null
                ) {
                    return $license;
                }

                if ($license->revoked_at !== null) {
                    throw ValidationException::withMessages([
                        'license' =>
                            'The licence has an inconsistent revocation state.',
                    ]);
                }

                if (
                    !in_array(
                        $license->status,
                        [
                            self::STATUS_PENDING,
                            self::STATUS_ACTIVE,
                            self::STATUS_SUSPENDED,
                            self::STATUS_EXPIRED,
                        ],
                        true
                    )
                ) {
                    throw ValidationException::withMessages([
                        'license' =>
                            'The licence has an invalid lifecycle status.',
                    ]);
                }

                $this->appendLifecycleEvent(
                    $license,
                    'revoked',
                    $administrator,
                    $reason,
                    $license->status,
                    self::STATUS_REVOKED
                );

                $license->forceFill([
                    'status' =>
                        self::STATUS_REVOKED,

                    'revoked_at' =>
                        now(),

                    'revoked_by' =>
                        $administrator->id,

                    'revocation_reason' =>
                        $reason,
                ]);

                $license->save();

                return $license->refresh();
            },
            3
        );
    }

    /*
    |--------------------------------------------------------------------------
    | Synchronise Expired Licence Statuses
    |--------------------------------------------------------------------------
    |
    | Intended for a future scheduled Laravel command.
    |
    | Expiration is already enforced through the
    | effective licence query, even before this
    | maintenance operation runs.
    |
    */

    public function expireDueLicenses(
        User $administrator,
        int $limit = 100
    ): int {
        $this->authorise(
            $administrator,
            self::PERMISSION_MANAGE
        );

        $livemode = $this->getPaymentMode();

        $limit = max(
            1,
            min($limit, 1000)
        );

        $at = now();

        $records = WebsiteTemplateLicense::query()
            ->where('livemode', $livemode)
            ->whereIn(
                'status',
                [
                    self::STATUS_ACTIVE,
                    self::STATUS_PENDING,
                    self::STATUS_SUSPENDED,
                ]
            )
            ->whereNotNull('expires_at')
            ->where('expires_at', '<=', $at)
            ->whereNull('revoked_at')
            ->orderBy('expires_at')
            ->orderBy('id')
            ->limit($limit)
            ->get([
                'id',
                'website_template_id',
            ]);

        $expired = 0;

        foreach ($records as $record) {
            $changed = DB::transaction(
                function () use (
                    $record,
                    $administrator,
                    $at,
                    $livemode
                ) {
                    $this->lockTemplate(
                        $record->website_template_id
                    );

                    $license = $this->lockLicense(
                        $record->website_template_id,
                        $record->id
                    );

                    if (
                        (bool) $license->livemode
                            !== $livemode
                        || !in_array(
                            $license->status,
                            [
                                self::STATUS_ACTIVE,
                                self::STATUS_PENDING,
                                self::STATUS_SUSPENDED,
                            ],
                            true
                        )
                        || $license->revoked_at !== null
                        || $license->expires_at === null
                        || $license->expires_at->gt($at)
                    ) {
                        return false;
                    }

                    $this->appendLifecycleEvent(
                        $license,
                        'expired',
                        $administrator,
                        'The configured licence validity period has ended.',
                        $license->status,
                        self::STATUS_EXPIRED
                    );

                    $license->status =
                        self::STATUS_EXPIRED;

                    $license->save();

                    return true;
                },
                3
            );

            if ($changed) {
                $expired++;
            }
        }

        return $expired;
    }

    /*
    |--------------------------------------------------------------------------
    | Licence Version Eligibility
    |--------------------------------------------------------------------------
    |
    | Licences without update entitlement are pinned
    | to the originally granted template version.
    |
    | Update-enabled licences may use the granted
    | version or an eligible newer current version.
    |
    */

    protected function licenseAllowsVersion(
        WebsiteTemplateLicense $license,
        WebsiteTemplateVersion $version
    ): bool {
        if (
            (int) $license->website_template_id
                !== (int) $version->website_template_id
        ) {
            return false;
        }

        $metadata =
            $license->metadata ?? [];

        $grantedVersionId =
            $metadata['granted_version_id']
                ?? null;

        if ($license->source_type === self::SOURCE_PURCHASE) {
            $grantedVersionId =
                $license->purchase
                    ?->website_template_version_id;
        }

        if ($grantedVersionId === null) {
            return false;
        }

        $grantedVersion =
            WebsiteTemplateVersion::query()
                ->where(
                    'website_template_id',
                    $license->website_template_id
                )
                ->find($grantedVersionId);

        if ($grantedVersion === null) {
            return false;
        }

        if (
            (int) $grantedVersion->id
                === (int) $version->id
        ) {
            return true;
        }

        if (!$license->includes_updates) {
            return false;
        }

        if (!$version->is_current) {
            return false;
        }

        return $this->versionService
            ->isNewerVersion(
                $version->version,
                $grantedVersion->version
            );
    }

    /*
    |--------------------------------------------------------------------------
    | Authorise New Website Assignment
    |--------------------------------------------------------------------------
    |
    | This method validates entitlement only.
    |
    | The assignment service must repeat validation
    | within its own transaction before saving.
    |
    */

    public function requireAssignmentLicense(
        int $storeId,
        int $templateId,
        int $versionId,
        User $user
    ): WebsiteTemplateLicense {
        $livemode = $this->getPaymentMode();

        $store = Store::query()
            ->findOrFail($storeId);

        $this->ensureStoreOwnership(
            $store,
            $user
        );

        $template = WebsiteTemplate::query()
            ->findOrFail($templateId);

        $currentVersion =
            $this->ensureTemplateIsAvailable(
                $template,
                $store
            );

        $version =
            WebsiteTemplateVersion::query()
                ->where(
                    'website_template_id',
                    $templateId
                )
                ->findOrFail($versionId);

        if (
            $version->status
                !== WebsiteTemplateVersion::STATUS_PUBLISHED
            || $version->published_at === null
            || $version->published_at->isFuture()
            || $version->deprecated_at !== null
            || !$this->versionService->isRendererReady(
                $version->renderer_key
            )
        ) {
            throw ValidationException::withMessages([
                'version' =>
                    'The selected template version is not available for assignment.',
            ]);
        }

        $at = now();

        $licenses = $this
            ->effectiveLicensesQuery(
                $storeId,
                $templateId,
                $livemode,
                $at
            )
            ->orderByDesc('includes_updates')
            ->orderByDesc('id')
            ->cursor();

        foreach ($licenses as $license) {
            if (
                !$this->isLicenseUsable(
                    $license,
                    $store,
                    $template,
                    $livemode,
                    $at
                )
            ) {
                continue;
            }

            if (
                !$this->licenseAllowsVersion(
                    $license,
                    $version
                )
            ) {
                continue;
            }

            return $license;
        }

        throw ValidationException::withMessages([
            'license' =>
                'No valid business licence permits the selected template version.',
        ]);
    }

    /*
    |--------------------------------------------------------------------------
    | Template Upgrade Eligibility
    |--------------------------------------------------------------------------
    */

    public function canUpgradeTemplate(
        int $storeId,
        int $templateId,
        int $installedVersionId,
        User $user
    ): bool {
        $store = Store::query()
            ->findOrFail($storeId);

        $this->ensureStoreOwnership(
            $store,
            $user
        );

        $installedAssignment =
            \App\Models\WebsiteTemplateAssignment::query()
                ->where('store_id', $storeId)
                ->where(
                    'website_template_id',
                    $templateId
                )
                ->where(
                    'website_template_version_id',
                    $installedVersionId
                )
                ->whereHas(
                    'license',
                    function (Builder $query) {
                        $query->where(
                            'livemode',
                            $this->getPaymentMode()
                        );
                    }
                )
                ->exists();

        if (!$installedAssignment) {
            return false;
        }

        $upgrade =
            $this->versionService
                ->getAvailableUpgrade(
                    $templateId,
                    $installedVersionId
                );

        if ($upgrade === null) {
            return false;
        }

        try {
            $license =
                $this->requireAssignmentLicense(
                    $storeId,
                    $templateId,
                    $upgrade['available_version_id'],
                    $user
                );

            return (bool) $license->includes_updates;
        } catch (ValidationException $exception) {
            return false;
        }
    }

    /*
    |--------------------------------------------------------------------------
    | Seller Licence Summary
    |--------------------------------------------------------------------------
    |
    | Internal source keys, administrative metadata
    | and sensitive revocation information are excluded.
    |
    */

    public function getSellerLicenseSummary(
        WebsiteTemplateLicense $license
    ): array {
        return [
            'id' =>
                $license->id,

            'reference' =>
                $license->reference,

            'store_id' =>
                $license->store_id,

            'website_template_id' =>
                $license->website_template_id,

            'source_type' =>
                $license->source_type,

            'status' =>
                $license->status,

            'effective_status' =>
                $license->getEffectiveStatus(),

            'includes_updates' =>
                (bool) $license->includes_updates,

            'livemode' =>
                (bool) $license->livemode,

            'is_permanent' =>
                $license->expires_at === null,

            'granted_at' =>
                $license->granted_at?->toIso8601String(),

            'starts_at' =>
                $license->starts_at?->toIso8601String(),

            'expires_at' =>
                $license->expires_at?->toIso8601String(),
        ];
    }

    /*
    |--------------------------------------------------------------------------
    | Seller Entitlement Status
    |--------------------------------------------------------------------------
    |
    | Used by the template marketplace to determine
    | whether the seller can claim, purchase or use
    | a particular website template.
    |
    */

    public function getEntitlementStatus(
        int $storeId,
        int $templateId,
        User $user,
        string $currency = 'gbp'
    ): array {
        $livemode = $this->getPaymentMode();

        $store = Store::query()
            ->findOrFail($storeId);

        $this->ensureStoreOwnership(
            $store,
            $user
        );

        $template = WebsiteTemplate::query()
            ->findOrFail($templateId);

        $license =
            $this->findEffectiveLicense(
                $storeId,
                $templateId,
                $user
            );

        $result = [
            'store_id' =>
                $storeId,

            'website_template_id' =>
                $templateId,

            'livemode' =>
                $livemode,

            'has_license' =>
                $license !== null,

            'can_use' =>
                false,

            'can_claim_free' =>
                false,

            'can_purchase' =>
                false,

            'can_claim_subscription' =>
                false,

            'status' =>
                self::ENTITLEMENT_UNAVAILABLE,

            'license' =>
                $license !== null
                    ? $this->getSellerLicenseSummary(
                        $license
                    )
                    : null,
        ];

        try {
            $currentVersion =
                $this->ensureTemplateIsAvailable(
                    $template,
                    $store,
                    $license === null
                );
        } catch (ValidationException $exception) {
            return $result;
        }

        if ($license !== null) {
            try {
                $assignmentLicense =
                    $this->requireAssignmentLicense(
                        $storeId,
                        $templateId,
                        $currentVersion->id,
                        $user
                    );

                $result['can_use'] = true;

                $result['status'] =
                    self::ENTITLEMENT_AVAILABLE;

                $result['license'] =
                    $this->getSellerLicenseSummary(
                        $assignmentLicense
                    );
            } catch (ValidationException $exception) {
                $result['status'] =
                    'version_entitlement_required';
            }

            return $result;
        }

        $price =
            $this->pricingService
                ->getCurrentPrice(
                    $templateId,
                    $currency,
                    $livemode
                );

        if ($price === null) {
            return $result;
        }

        $effectivePrice =
            $price->getEffectivePriceMinor();

        $result['currency'] =
            $price->currency;

        $result['effective_price_minor'] =
            $effectivePrice;

        $result['formatted_price'] =
            $price->getFormattedEffectivePrice();

        if ($effectivePrice === 0) {
            $sourceKey =
                $this->generateSourceKey(
                    self::SOURCE_FREE,
                    $storeId,
                    $templateId,
                    $livemode,
                    'free-template'
                );

            $previousGrant =
                WebsiteTemplateLicense::query()
                    ->where(
                        'source_key',
                        $sourceKey
                    )
                    ->exists();

            if ($previousGrant) {
                $result['status'] =
                    'previous_license_requires_review';

                return $result;
            }

            $result['can_claim_free'] = true;

            $result['status'] =
                self::ENTITLEMENT_FREE_AVAILABLE;

            return $result;
        }

        /*
         * Premium checkout is not enabled until
         * the verified purchase service is ready.
         */

        $result['can_purchase'] = false;

        $result['status'] =
            self::ENTITLEMENT_PURCHASE_REQUIRED;

        $result['checkout_available'] =
            false;

        return $result;
    }

    /*
    |--------------------------------------------------------------------------
    | Seller Licence Listing
    |--------------------------------------------------------------------------
    */

    public function getStoreLicenses(
        int $storeId,
        User $user,
        int $perPage = self::DEFAULT_PER_PAGE
    ): LengthAwarePaginator {
        $store = Store::query()
            ->findOrFail($storeId);

        $this->ensureStoreOwnership(
            $store,
            $user
        );

        $livemode = $this->getPaymentMode();

        $perPage = max(
            1,
            min(
                $perPage,
                self::MAX_PER_PAGE
            )
        );

        $licenses = WebsiteTemplateLicense::query()
            ->where('store_id', $storeId)
            ->where('livemode', $livemode)
            ->orderByDesc('granted_at')
            ->orderByDesc('id')
            ->paginate($perPage);

        return $licenses->through(
            fn (WebsiteTemplateLicense $license) =>
                $this->getSellerLicenseSummary(
                    $license
                )
        );
    }

    /*
    |--------------------------------------------------------------------------
    | Administrative Licence Listing
    |--------------------------------------------------------------------------
    */

    public function getLicenses(
        User $administrator,
        array $filters = []
    ): LengthAwarePaginator {
        $this->authorise(
            $administrator,
            self::PERMISSION_VIEW
        );

        $filters = Validator::make(
            $filters,
            [
                'store_id' => [
                    'nullable',
                    'integer',
                    'min:1',
                ],

                'website_template_id' => [
                    'nullable',
                    'integer',
                    'min:1',
                ],

                'source_type' => [
                    'nullable',
                    'in:legacy,free,purchase,subscription,administrator',
                ],

                'status' => [
                    'nullable',
                    'in:pending,active,suspended,expired,revoked',
                ],

                'livemode' => [
                    'nullable',
                    'boolean',
                ],

                'includes_updates' => [
                    'nullable',
                    'boolean',
                ],

                'reference' => [
                    'nullable',
                    'string',
                    'max:255',
                ],

                'per_page' => [
                    'nullable',
                    'integer',
                    'min:1',
                    'max:' . self::MAX_PER_PAGE,
                ],
            ]
        )->validate();

        $query =
            WebsiteTemplateLicense::query()
                ->withCount([
                    'assignments',
                ]);

        foreach (
            [
                'store_id',
                'website_template_id',
                'source_type',
                'status',
                'livemode',
                'includes_updates',
                'reference',
            ] as $field
        ) {
            if (isset($filters[$field])) {
                $query->where(
                    $field,
                    $filters[$field]
                );
            }
        }

        if (!isset($filters['livemode'])) {
            $query->where(
                'livemode',
                $this->getPaymentMode()
            );
        }

        return $query
            ->orderByDesc('granted_at')
            ->orderByDesc('id')
            ->paginate(
                (int) (
                    $filters['per_page']
                        ?? self::DEFAULT_PER_PAGE
                )
            );
    }

    /*
    |--------------------------------------------------------------------------
    | Administrative Licence Details
    |--------------------------------------------------------------------------
    */

    public function getLicense(
        int $licenseId,
        User $administrator
    ): array {
        $this->authorise(
            $administrator,
            self::PERMISSION_VIEW
        );

        $license =
            WebsiteTemplateLicense::query()
                ->findOrFail($licenseId);

        return array_merge(
            $this->getSellerLicenseSummary(
                $license
            ),
            [
                'website_template_purchase_id' =>
                    $license->website_template_purchase_id,

                'store_subscription_id' =>
                    $license->store_subscription_id,

                'subscription_plan_template_id' =>
                    $license->subscription_plan_template_id,

                'granted_by' =>
                    $license->granted_by,

                'revoked_by' =>
                    $license->revoked_by,

                'suspended_at' =>
                    $license->suspended_at?->toIso8601String(),

                'revoked_at' =>
                    $license->revoked_at?->toIso8601String(),

                'revocation_reason' =>
                    $license->revocation_reason,

                'metadata' =>
                    $license->metadata ?? [],

                'assignment_count' =>
                    $license->assignments()->count(),

                'draft_website_count' =>
                    $license->assignments()
                        ->where('environment', 'draft')
                        ->count(),

                'published_website_count' =>
                    $license->assignments()
                        ->where('environment', 'published')
                        ->count(),

                'created_at' =>
                    $license->created_at?->toIso8601String(),

                'updated_at' =>
                    $license->updated_at?->toIso8601String(),
            ]
        );
    }

    /*
    |--------------------------------------------------------------------------
    | Administrative Licence Statistics
    |--------------------------------------------------------------------------
    |
    | Statistics distinguish recorded lifecycle
    | statuses from locally effective licence periods.
    |
    | Local effectiveness is not independent proof
    | of payment-provider entitlement.
    |
    */

    public function getLicenseStatistics(
        User $administrator,
        bool $livemode,
        ?int $templateId = null
    ): array {
        $this->authorise(
            $administrator,
            self::PERMISSION_VIEW
        );

        $at = now();

        $query =
            WebsiteTemplateLicense::query()
                ->where('livemode', $livemode);

        if ($templateId !== null) {
            $query->where(
                'website_template_id',
                $templateId
            );
        }

        $statuses = [];

        foreach (
            [
                self::STATUS_PENDING,
                self::STATUS_ACTIVE,
                self::STATUS_SUSPENDED,
                self::STATUS_EXPIRED,
                self::STATUS_REVOKED,
            ] as $status
        ) {
            $statuses[$status] =
                (clone $query)
                    ->where('status', $status)
                    ->count();
        }

        $sources = [];

        foreach (
            [
                self::SOURCE_LEGACY,
                self::SOURCE_FREE,
                self::SOURCE_PURCHASE,
                self::SOURCE_SUBSCRIPTION,
                self::SOURCE_ADMINISTRATOR,
            ] as $source
        ) {
            $sources[$source] =
                (clone $query)
                    ->where(
                        'source_type',
                        $source
                    )
                    ->count();
        }

        $locallyEffective =
            (clone $query)
                ->where(
                    'status',
                    self::STATUS_ACTIVE
                )
                ->whereNotNull('granted_at')
                ->where('granted_at', '<=', $at)
                ->whereNull('suspended_at')
                ->whereNull('revoked_at')
                ->where(
                    function (
                        Builder $query
                    ) use ($at) {
                        $query
                            ->whereNull('starts_at')
                            ->orWhere(
                                'starts_at',
                                '<=',
                                $at
                            );
                    }
                )
                ->where(
                    function (
                        Builder $query
                    ) use ($at) {
                        $query
                            ->whereNull('expires_at')
                            ->orWhere(
                                'expires_at',
                                '>',
                                $at
                            );
                    }
                )
                ->count();

        return [
            'website_template_id' =>
                $templateId,

            'livemode' =>
                $livemode,

            'total_licenses' =>
                (clone $query)->count(),

            'locally_effective_licenses' =>
                $locallyEffective,

            'permanent_licenses' =>
                (clone $query)
                    ->whereNull('expires_at')
                    ->count(),

            'time_limited_licenses' =>
                (clone $query)
                    ->whereNotNull('expires_at')
                    ->count(),

            'expiring_within_30_days' =>
                (clone $query)
                    ->where(
                        'status',
                        self::STATUS_ACTIVE
                    )
                    ->whereNull('revoked_at')
                    ->whereNull('suspended_at')
                    ->where(
                        'expires_at',
                        '>',
                        $at
                    )
                    ->where(
                        'expires_at',
                        '<=',
                        $at->copy()->addDays(30)
                    )
                    ->count(),

            'businesses_with_license_records' =>
                (clone $query)
                    ->distinct()
                    ->count('store_id'),

            'statuses' =>
                $statuses,

            'sources' =>
                $sources,

            'calculated_at' =>
                $at->toIso8601String(),
        ];
    }

    /*
    |--------------------------------------------------------------------------
    | Licence Assignment Impact
    |--------------------------------------------------------------------------
    |
    | Allows administrators to review affected
    | websites before suspending or revoking a licence.
    |
    */

    public function getLicenseImpact(
        int $licenseId,
        User $administrator
    ): array {
        $this->authorise(
            $administrator,
            self::PERMISSION_VIEW
        );

        $license =
            WebsiteTemplateLicense::query()
                ->findOrFail($licenseId);

        $draftCount =
            $license->assignments()
                ->where(
                    'environment',
                    'draft'
                )
                ->count();

        $publishedCount =
            $license->assignments()
                ->where(
                    'environment',
                    'published'
                )
                ->count();

        return [
            'license_id' =>
                $license->id,

            'reference' =>
                $license->reference,

            'store_id' =>
                $license->store_id,

            'website_template_id' =>
                $license->website_template_id,

            'status' =>
                $license->status,

            'draft_websites' =>
                $draftCount,

            'published_websites' =>
                $publishedCount,

            'total_assignments' =>
                $draftCount + $publishedCount,

            'has_published_website' =>
                $publishedCount > 0,

            'requires_impact_review' =>
                $publishedCount > 0,

            'automatic_website_deletion' =>
                false,

            'automatic_template_replacement' =>
                false,

            'automatic_refund' =>
                false,
        ];
    }


    /*
    |--------------------------------------------------------------------------
    | Purchased Licence Settlement Validation
    |--------------------------------------------------------------------------
    |
    | Local purchase validation is not independent
    | proof of a successful Stripe payment.
    |
    | Actual licence issuance remains disabled until
    | the trusted settlement workflow is connected.
    |
    */

    protected function ensurePurchasedLicenseIntegrity(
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
            || $purchase->hasRefunds()
        ) {
            throw ValidationException::withMessages([
                'purchase' =>
                    'The purchase contains inconsistent financial information.',
            ]);
        }

        if (
            $purchase->livemode !== false
            || $this->getPaymentMode() !== false
        ) {
            throw ValidationException::withMessages([
                'livemode' =>
                    'Purchased licence integration is restricted to test mode.',
            ]);
        }

        if ($purchase->currency !== 'gbp') {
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
                    'The purchase is not eligible for licence preparation.',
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
            || ($snapshot['pricing_type'] ?? null)
                !== 'one_time'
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

        if (
            $purchase->status
                === WebsiteTemplatePurchase::STATUS_PAID
            && (
                !$purchase->isFullyPaid()
                || $purchase->paid_at === null
            )
        ) {
            throw ValidationException::withMessages([
                'purchase' =>
                    'The paid purchase requires financial reconciliation.',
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
    | Purchased Licence Source Key
    |--------------------------------------------------------------------------
    |
    | Every purchase has a deterministic licence
    | source key.
    |
    | Repeated settlement must not generate another
    | licence for the same purchase.
    |
    */

    protected function getPurchasedLicenseSourceKey(
        WebsiteTemplatePurchase $purchase
    ): string {
        return $this->generateSourceKey(
            self::SOURCE_PURCHASE,
            (int) $purchase->store_id,
            (int) $purchase->website_template_id,
            (bool) $purchase->livemode,
            'purchase:' . $purchase->id
        );
    }

    /*
    |--------------------------------------------------------------------------
    | Purchased Template Version Validation
    |--------------------------------------------------------------------------
    |
    | A purchase must retain its original version.
    |
    | A later catalogue update must not silently
    | substitute a different purchased version.
    |
    */

    protected function requirePurchasedTemplateVersion(
        WebsiteTemplatePurchase $purchase
    ): WebsiteTemplateVersion {
        $version = WebsiteTemplateVersion::query()
            ->where(
                'website_template_id',
                $purchase->website_template_id
            )
            ->findOrFail(
                $purchase->website_template_version_id
            );

        if (
            !in_array(
                $version->status,
                ['published', 'deprecated'],
                true
            )
            || $version->published_at === null
            || $version->published_at->isFuture()
        ) {
            throw ValidationException::withMessages([
                'version' =>
                    'The purchased template version is inconsistent.',
            ]);
        }

        return $version;
    }

    /*
    |--------------------------------------------------------------------------
    | Purchased Licence Data Preparation
    |--------------------------------------------------------------------------
    |
    | This method prepares licence attributes only.
    |
    | It does not create or activate a licence.
    |
    */

    protected function buildPurchasedLicenseAttributes(
        WebsiteTemplatePurchase $purchase,
        WebsiteTemplateVersion $version
    ): array {
        $this->ensurePurchasedLicenseIntegrity(
            $purchase
        );

        if (
            (int) $version->id
                !== (int) $purchase->website_template_version_id
            || (int) $version->website_template_id
                !== (int) $purchase->website_template_id
        ) {
            throw ValidationException::withMessages([
                'version' =>
                    'The version does not belong to the original purchase.',
            ]);
        }

        return [
            'website_template_purchase_id' =>
                $purchase->id,

            'store_subscription_id' =>
                null,

            'subscription_plan_template_id' =>
                null,

            'expires_at' =>
                null,

            'includes_updates' =>
                false,

            'granted_by' =>
                null,

            'metadata' => [
                'purchase_reference' =>
                    $purchase->reference,

                'website_template_price_id' =>
                    $purchase->website_template_price_id,

                'granted_version_id' =>
                    $version->id,

                'granted_version' =>
                    $version->version,

                'currency' =>
                    $purchase->currency,

                'purchase_total_minor' =>
                    $purchase->total_minor,

                'licence_policy' =>
                    'purchased_version_only',

                'ownership_type' =>
                    'permanent',

                'payment_provider' =>
                    'stripe',
            ],
        ];
    }

    /*
    |--------------------------------------------------------------------------
    | Purchased Licence Association Validation
    |--------------------------------------------------------------------------
    */

    protected function ensurePurchasedLicenseAssociation(
        WebsiteTemplatePurchase $purchase,
        WebsiteTemplateLicense $license
    ): void {
        if (
            (int) $license->website_template_purchase_id
                !== (int) $purchase->id
            || (int) $license->store_id
                !== (int) $purchase->store_id
            || (int) $license->website_template_id
                !== (int) $purchase->website_template_id
            || $license->source_type
                !== self::SOURCE_PURCHASE
            || $license->source_key
                !== $this->getPurchasedLicenseSourceKey(
                    $purchase
                )
            || $license->livemode
                !== $purchase->livemode
            || $license->store_subscription_id !== null
            || $license->subscription_plan_template_id !== null
            || $license->expires_at !== null
        ) {
            throw ValidationException::withMessages([
                'license' =>
                    'The licence does not match the original purchase.',
            ]);
        }

        $metadata = $license->metadata ?? [];

        if (
            ($metadata['granted_version_id'] ?? null)
                !== (int) $purchase->website_template_version_id
            || ($metadata['purchase_reference'] ?? null)
                !== $purchase->reference
        ) {
            throw ValidationException::withMessages([
                'license' =>
                    'The purchased licence metadata is inconsistent.',
            ]);
        }
    }

    /*
    |--------------------------------------------------------------------------
    | Administrative Purchased Licence Preparation Report
    |--------------------------------------------------------------------------
    |
    | Read-only inspection.
    |
    | No licence is created, activated, suspended,
    | revoked or restored by this method.
    |
    */

    public function getPurchasedLicensePreparationReport(
        int $purchaseId,
        User $administrator
    ): array {
        Gate::forUser($administrator)
            ->authorize(
                'website_templates.purchases.reconcile'
            );

        $purchase = WebsiteTemplatePurchase::query()
            ->where('livemode', false)
            ->findOrFail($purchaseId);

        $this->ensurePurchasedLicenseIntegrity(
            $purchase
        );

        $version = $this->requirePurchasedTemplateVersion(
            $purchase
        );

        $attributes = $this->buildPurchasedLicenseAttributes(
            $purchase,
            $version
        );

        $sourceKey = $this->getPurchasedLicenseSourceKey(
            $purchase
        );

        $licenses = WebsiteTemplateLicense::query()
            ->where(function (Builder $query) use (
                $purchase,
                $sourceKey
            ) {
                $query
                    ->where(
                        'website_template_purchase_id',
                        $purchase->id
                    )
                    ->orWhere(
                        'source_key',
                        $sourceKey
                    );
            })
            ->get();

        $errors = [];

        if ($licenses->count() > 1) {
            $errors[] = [
                'license' =>
                    'Duplicate or conflicting purchased licences detected.',
            ];
        }

        foreach ($licenses as $license) {
            try {
                $this->ensurePurchasedLicenseAssociation(
                    $purchase,
                    $license
                );

            } catch (ValidationException $exception) {
                $errors[] = [
                    'license_id' =>
                        $license->id,

                    'errors' =>
                        $exception->errors(),
                ];
            }
        }

        $existingLicense = $licenses->count() === 1
            ? $licenses->first()
            : null;

        $locallyPaid = $purchase->isFullyPaid();

        if (
            !$locallyPaid
            && $licenses->isNotEmpty()
        ) {
            $errors[] = [
                'purchase' =>
                    'An unpaid purchase contains a licence.',
            ];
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
                $version->id,

            'purchased_version' =>
                $version->version,

            'renderer_key' =>
                $version->renderer_key,

            'renderer_ready' =>
                $this->versionService->isRendererReady(
                    $version->renderer_key
                ),

            'source_type' =>
                self::SOURCE_PURCHASE,

            'permanent_license' =>
                true,

            'includes_updates' =>
                false,

            'expires_at' =>
                null,

            'proposed_attributes' =>
                $attributes,

            'existing_license_count' =>
                $licenses->count(),

            'existing_license_id' =>
                $existingLicense?->id,

            'existing_license_status' =>
                $existingLicense?->status,

            'local_purchase_paid' =>
                $locallyPaid,

            'local_consistency_checks_passed' =>
                empty($errors),

            'stripe_payment_independently_verified' =>
                false,

            'financial_settlement_verified' =>
                false,

            'refund_lifecycle_verified' =>
                false,

            'licence_issuance_authorised' =>
                false,

            'licence_issued' =>
                false,

            'financial_records_modified' =>
                false,

            'published_website_affected' =>
                false,

            'errors' =>
                $errors,

            'livemode' =>
                false,
        ];
    }

    /*
    |--------------------------------------------------------------------------
    | Purchased Licence Issuance Safety Gate
    |--------------------------------------------------------------------------
    */

    public function isPurchasedLicenseIssuanceEnabled(): bool
    {
        return false;
    }

    /*
    |--------------------------------------------------------------------------
    | Purchased Licence Integration Readiness
    |--------------------------------------------------------------------------
    */

    public function getPurchasedLicenseReadiness(): array
    {
        return [
            'service' =>
                self::class,

            'source_type' =>
                self::SOURCE_PURCHASE,

            'purchase_integrity_validation_implemented' =>
                true,

            'pricing_snapshot_validation_implemented' =>
                true,

            'purchased_version_validation_implemented' =>
                true,

            'permanent_licence_preparation_implemented' =>
                true,

            'deterministic_source_key_implemented' =>
                true,

            'licence_association_validation_implemented' =>
                true,

            'duplicate_licence_detection_implemented' =>
                true,

            'administrative_preparation_report_implemented' =>
                true,

            'purchased_version_restriction_implemented' =>
                true,

            'automatic_future_upgrades_enabled' =>
                false,

            'test_mode_isolation_implemented' =>
                true,

            'independent_payment_verification_connected' =>
                false,

            'financial_settlement_integration_complete' =>
                false,

            'invoice_settlement_verified' =>
                false,

            'atomic_licence_issuance_complete' =>
                false,

            'refund_lifecycle_integration_complete' =>
                false,

            'dispute_lifecycle_integration_complete' =>
                false,

            'financial_audit_integration_complete' =>
                false,

            'automated_integration_tests_passed' =>
                false,

            'licence_issuance_enabled' =>
                $this->isPurchasedLicenseIssuanceEnabled(),

            'live_payments_enabled' =>
                false,

            'production_ready' =>
                false,
        ];
    }



    /*
    |--------------------------------------------------------------------------
    | Purchased Licence Transaction Requirement
    |--------------------------------------------------------------------------
    |
    | Purchased licences must be issued inside the same
    | database transaction as the verified purchase,
    | invoice and financial transaction records.
    |
    */

    protected function ensurePurchasedLicenseTransaction(): void
    {
        if (DB::transactionLevel() < 1) {
            throw new \LogicException(
                'Purchased licence issuance requires an active database transaction.'
            );
        }
    }

    /*
    |--------------------------------------------------------------------------
    | Settled Purchase Licence Validation
    |--------------------------------------------------------------------------
    |
    | Local settlement validation is not independent
    | Stripe payment verification.
    |
    | The trusted settlement orchestrator must obtain
    | payment evidence directly from Stripe.
    |
    */

    protected function ensureSettledPurchaseForLicense(
        WebsiteTemplatePurchase $purchase,
        array $evidence
    ): void {
        $this->ensurePurchasedLicenseIntegrity(
            $purchase
        );

        if (
            $purchase->status
                !== WebsiteTemplatePurchase::STATUS_PAID
            || !$purchase->isFullyPaid()
            || $purchase->amount_paid_minor
                !== $purchase->total_minor
            || $purchase->paid_at === null
            || $purchase->paid_at->isFuture()
            || $purchase->platform_invoice_id === null
            || $purchase->hasRefunds()
        ) {
            throw ValidationException::withMessages([
                'purchase' =>
                    'A consistent fully settled purchase is required before licence issuance.',
            ]);
        }

        if (
            ($evidence['livemode'] ?? null) !== false
            || ($evidence['currency'] ?? null)
                !== $purchase->currency
            || ($evidence['amount_paid_minor'] ?? null)
                !== (int) $purchase->total_minor
        ) {
            throw ValidationException::withMessages([
                'payment' =>
                    'The payment evidence does not match the original purchase.',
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
                || $purchase->{$key} !== $value
            ) {
                throw ValidationException::withMessages([
                    $key =>
                        'The Stripe payment reference does not match the settled purchase.',
                ]);
            }
        }

        if (!array_key_exists('fee_minor', $evidence)) {
            throw ValidationException::withMessages([
                'fee_minor' =>
                    'Processing fee evidence is required.',
            ]);
        }

        $fee = $evidence['fee_minor'];

        if ($fee === null) {
            if (
                $purchase->fee_minor !== 0
                || ($evidence['fee_reconciliation_required'] ?? null)
                    !== true
            ) {
                throw ValidationException::withMessages([
                    'fee_minor' =>
                        'The unknown processing fee requires reconciliation.',
                ]);
            }
        } elseif (
            !is_int($fee)
            || $fee < 0
            || $fee > $purchase->total_minor
            || $purchase->fee_minor !== $fee
            || ($evidence['fee_reconciliation_required'] ?? null)
                !== false
        ) {
            throw ValidationException::withMessages([
                'fee_minor' =>
                    'The processing fee evidence is inconsistent.',
            ]);
        }
    }

    /*
    |--------------------------------------------------------------------------
    | Purchased Licence Invoice Verification
    |--------------------------------------------------------------------------
    */

    protected function requirePurchasedLicenseInvoice(
        WebsiteTemplatePurchase $purchase
    ): \App\Models\PlatformInvoice {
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
                    'The purchased licence requires a consistent paid platform invoice.',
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

        return $invoice;
    }

    /*
    |--------------------------------------------------------------------------
    | Purchased Licence Financial Transaction Verification
    |--------------------------------------------------------------------------
    |
    | A purchased licence cannot be issued before the
    | associated platform revenue has been recorded.
    |
    */

    protected function requirePurchasedLicenseFinancialRecords(
        WebsiteTemplatePurchase $purchase,
        array $evidence
    ): array {
        $transactions = \App\Models\PlatformTransaction::query()
            ->where(
                'source_type',
                'website_template_purchase'
            )
            ->where(
                'source_id',
                $purchase->id
            )
            ->orderBy('id')
            ->lockForUpdate()
            ->get();

        $revenue = $transactions->where(
            'type',
            'service_payment'
        );

        $fees = $transactions->where(
            'type',
            'processing_fee'
        );

        $expectedFeeCount =
            $evidence['fee_minor'] !== null
            && $evidence['fee_minor'] > 0
                ? 1
                : 0;

        if (
            $revenue->count() !== 1
            || $fees->count() !== $expectedFeeCount
            || $transactions->count()
                !== 1 + $expectedFeeCount
        ) {
            throw ValidationException::withMessages([
                'transactions' =>
                    'The purchase financial transaction records are incomplete or inconsistent.',
            ]);
        }

        foreach ($transactions as $transaction) {
            $expectedKey = implode(':', [
                'ivision',
                'website-template',
                'test',
                (string) $purchase->id,
                $transaction->type,
            ]);

            if (
                (int) $transaction->store_id
                    !== (int) $purchase->store_id
                || $transaction->currency
                    !== $purchase->currency
                || $transaction->livemode !== false
                || $transaction->provider !== 'stripe'
                || $transaction->status !== 'completed'
                || $transaction->idempotency_key
                    !== $expectedKey
                || $transaction->occurred_at === null
                || $transaction->occurred_at->getTimestamp()
                    !== $purchase->paid_at->getTimestamp()
                || ($transaction->metadata['financial_owner'] ?? null)
                    !== 'platform'
                || (int) ($transaction->metadata['platform_invoice_id'] ?? 0)
                    !== (int) $purchase->platform_invoice_id
                || ($transaction->metadata['purchase_reference'] ?? null)
                    !== $purchase->reference
            ) {
                throw ValidationException::withMessages([
                    'transactions' =>
                        'A financial transaction does not match the original purchase.',
                ]);
            }
        }

        $revenueTransaction = $revenue->first();

        if (
            $revenueTransaction->direction !== 'credit'
            || $revenueTransaction->amount_minor
                !== $purchase->total_minor
            || $revenueTransaction->provider_reference
                !== $purchase->stripe_payment_intent_id
            || ($revenueTransaction->metadata['fee_reconciliation_required'] ?? null)
                !== ($evidence['fee_minor'] === null)
        ) {
            throw ValidationException::withMessages([
                'revenue' =>
                    'The platform revenue does not match the verified payment.',
            ]);
        }

        $feeTransaction = $fees->first();

        if (
            $feeTransaction !== null
            && (
                $feeTransaction->direction !== 'debit'
                || $feeTransaction->amount_minor
                    !== $evidence['fee_minor']
                || $feeTransaction->provider_reference
                    !== $purchase->stripe_charge_id
            )
        ) {
            throw ValidationException::withMessages([
                'processing_fee' =>
                    'The processing fee transaction does not match the verified payment.',
            ]);
        }

        return [
            'revenue_transaction_id' =>
                $revenueTransaction->id,

            'processing_fee_transaction_id' =>
                $feeTransaction?->id,

            'fee_reconciliation_required' =>
                $evidence['fee_minor'] === null,
        ];
    }

    /*
    |--------------------------------------------------------------------------
    | Existing Purchased Licence Detection
    |--------------------------------------------------------------------------
    */

    protected function findLockedPurchasedLicense(
        WebsiteTemplatePurchase $purchase
    ): ?WebsiteTemplateLicense {
        $sourceKey =
            $this->getPurchasedLicenseSourceKey(
                $purchase
            );

        $licenses = WebsiteTemplateLicense::query()
            ->where(function (Builder $query) use (
                $purchase,
                $sourceKey
            ) {
                $query->where(
                    'website_template_purchase_id',
                    $purchase->id
                )->orWhere(
                    'source_key',
                    $sourceKey
                );
            })
            ->orderBy('id')
            ->lockForUpdate()
            ->get();

        if ($licenses->count() > 1) {
            throw ValidationException::withMessages([
                'license' =>
                    'Duplicate or conflicting purchased licences require manual reconciliation.',
            ]);
        }

        $license = $licenses->first();

        if ($license !== null) {
            $this->ensurePurchasedLicenseAssociation(
                $purchase,
                $license
            );
        }

        return $license;
    }

    /*
    |--------------------------------------------------------------------------
    | Purchased Licence Policy Verification
    |--------------------------------------------------------------------------
    |
    | Existing licences are never automatically
    | reactivated or restored by repeated settlement.
    |
    */

    protected function ensureIssuedPurchasedLicensePolicy(
        WebsiteTemplatePurchase $purchase,
        WebsiteTemplateLicense $license,
        array $attributes
    ): void {
        $this->ensurePurchasedLicenseAssociation(
            $purchase,
            $license
        );

        if (
            !$license->hasValidSourceReferences()
            || !$license->hasValidPeriod()
            || !$license->hasConsistentSource()
            || $license->includes_updates !== false
            || $license->expires_at !== null
            || $license->granted_by !== null
            || $license->granted_at === null
            || $license->granted_at->isFuture()
            || $license->starts_at === null
        ) {
            throw ValidationException::withMessages([
                'license' =>
                    'The purchased licence does not match the approved licence policy.',
            ]);
        }

        if (
            $license->status !== self::STATUS_ACTIVE
            || $license->suspended_at !== null
            || $license->revoked_at !== null
        ) {
            throw ValidationException::withMessages([
                'license' =>
                    'The existing licence requires lifecycle review and cannot be automatically restored.',
            ]);
        }

        $metadata = $license->metadata ?? [];

        foreach ($attributes['metadata'] as $key => $value) {
            if (
                !array_key_exists($key, $metadata)
                || $metadata[$key] !== $value
            ) {
                throw ValidationException::withMessages([
                    'metadata' =>
                        'The purchased licence metadata requires reconciliation.',
                ]);
            }
        }
    }

    /*
    |--------------------------------------------------------------------------
    | Internal Purchased Licence Issuance
    |--------------------------------------------------------------------------
    |
    | This method is deliberately protected.
    |
    | It must only be connected through the trusted
    | payment settlement workflow.
    |
    | A seller request, checkout redirect or locally
    | supplied payment status cannot issue a licence.
    |
    */

    protected function issueSettledPurchasedLicense(
        int $purchaseId,
        array $evidence
    ): WebsiteTemplateLicense {
        if (!$this->isPurchasedLicenseIssuanceEnabled()) {
            throw ValidationException::withMessages([
                'license' =>
                    'Purchased licence issuance is not enabled.',
            ]);
        }

        $this->ensurePurchasedLicenseTransaction();

        /*
        |--------------------------------------------------------------------------
        | Consistent Parent Lock Ordering
        |--------------------------------------------------------------------------
        */

        $existingPurchase = WebsiteTemplatePurchase::query()
            ->findOrFail($purchaseId);

        $template = $this->lockTemplate(
            $existingPurchase->website_template_id
        );

        $store = $this->lockStore(
            $existingPurchase->store_id
        );

        $purchase = WebsiteTemplatePurchase::query()
            ->lockForUpdate()
            ->findOrFail($purchaseId);

        if (
            (int) $purchase->store_id
                !== (int) $store->id
            || (int) $purchase->website_template_id
                !== (int) $template->id
        ) {
            throw ValidationException::withMessages([
                'purchase' =>
                    'The purchase association has changed.',
            ]);
        }

        /*
        |--------------------------------------------------------------------------
        | Verify Settled Payment
        |--------------------------------------------------------------------------
        */

        $this->ensureSettledPurchaseForLicense(
            $purchase,
            $evidence
        );

        $invoice = $this->requirePurchasedLicenseInvoice(
            $purchase
        );

        $financialRecords =
            $this->requirePurchasedLicenseFinancialRecords(
                $purchase,
                $evidence
            );

        /*
        |--------------------------------------------------------------------------
        | Validate Original Purchased Version
        |--------------------------------------------------------------------------
        */

        $version = $this->requirePurchasedTemplateVersion(
            $purchase
        );

        /*
        |--------------------------------------------------------------------------
        | Prepare Permanent Purchased Licence
        |--------------------------------------------------------------------------
        */

        $attributes = $this->buildPurchasedLicenseAttributes(
            $purchase,
            $version
        );

        $attributes['metadata'] = array_merge(
            $attributes['metadata'],
            [
                'platform_invoice_id' =>
                    $invoice->id,

                'revenue_transaction_id' =>
                    $financialRecords['revenue_transaction_id'],

                'settlement_schema_version' =>
                    1,

                'stripe_payment_intent_id' =>
                    $purchase->stripe_payment_intent_id,

                'stripe_charge_id' =>
                    $purchase->stripe_charge_id,
            ]
        );

        /*
        |--------------------------------------------------------------------------
        | Idempotent Licence Reuse
        |--------------------------------------------------------------------------
        */

        $existingLicense =
            $this->findLockedPurchasedLicense(
                $purchase
            );

        if ($existingLicense !== null) {
            $this->ensureIssuedPurchasedLicensePolicy(
                $purchase,
                $existingLicense,
                $attributes
            );

            return $existingLicense;
        }

        /*
        |--------------------------------------------------------------------------
        | Business Eligibility
        |--------------------------------------------------------------------------
        |
        | An inactive business requires manual review.
        | No payment is automatically refunded here.
        |
        */

        if ($store->status !== 'active') {
            throw ValidationException::withMessages([
                'store' =>
                    'The purchasing business requires review before licence issuance.',
            ]);
        }

        /*
        |--------------------------------------------------------------------------
        | Create Purchased Licence
        |--------------------------------------------------------------------------
        */

        $sourceKey =
            $this->getPurchasedLicenseSourceKey(
                $purchase
            );

        $license = $this->createLicense(
            $store,
            $template,
            self::SOURCE_PURCHASE,
            $sourceKey,
            false,
            $attributes
        );

        /*
        |--------------------------------------------------------------------------
        | Final Licence Consistency Verification
        |--------------------------------------------------------------------------
        */

        $this->ensureIssuedPurchasedLicensePolicy(
            $purchase,
            $license,
            $attributes
        );

        $confirmedLicense =
            $this->findLockedPurchasedLicense(
                $purchase
            );

        if (
            $confirmedLicense === null
            || (int) $confirmedLicense->id
                !== (int) $license->id
        ) {
            throw ValidationException::withMessages([
                'license' =>
                    'The final purchased licence record is inconsistent.',
            ]);
        }

        return $confirmedLicense;
    }

    /*
    |--------------------------------------------------------------------------
    | Purchased Licence Activation Integration Status
    |--------------------------------------------------------------------------
    */

    public function getPurchasedLicenseActivationStatus(): array
    {
        return [
            'service' =>
                self::class,

            'source_type' =>
                self::SOURCE_PURCHASE,

            'internal_licence_issuance_method_implemented' =>
                true,

            'existing_licence_creation_method_reused' =>
                true,

            'database_transaction_required' =>
                true,

            'settled_purchase_validation_implemented' =>
                true,

            'settled_invoice_validation_implemented' =>
                true,

            'financial_transaction_validation_implemented' =>
                true,

            'original_purchased_version_preserved' =>
                true,

            'permanent_licence_policy_implemented' =>
                true,

            'automatic_future_upgrades_enabled' =>
                false,

            'deterministic_source_key_implemented' =>
                true,

            'duplicate_licence_detection_implemented' =>
                true,

            'existing_licence_reuse_implemented' =>
                true,

            'automatic_suspended_licence_reactivation' =>
                false,

            'automatic_revoked_licence_restoration' =>
                false,

            'test_mode_isolation_implemented' =>
                true,

            'trusted_settlement_orchestrator_connected' =>
                false,

            'independent_stripe_verification_connected' =>
                false,

            'purchased_licence_usage_enabled' =>
                false,

            'database_uniqueness_review_complete' =>
                false,

            'refund_lifecycle_integration_complete' =>
                false,

            'dispute_lifecycle_integration_complete' =>
                false,

            'financial_audit_integration_complete' =>
                false,

            'automated_integration_tests_passed' =>
                false,

            'licence_issuance_enabled' =>
                $this->isPurchasedLicenseIssuanceEnabled(),

            'live_payments_enabled' =>
                false,

            'production_ready' =>
                false,
        ];
    }



    /*
    |--------------------------------------------------------------------------
    | IVISION Purchased Licence Settlement Context Validation
    |--------------------------------------------------------------------------
    |
    | The settlement context represents the original purchase
    | and independently retrieved payment evidence.
    |
    | The context itself is not an authorisation token.
    |
    */

    protected function ensureLicenseSettlementContext(
        \App\Services\Finance\WebsiteTemplateSettlementContext $context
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
                'license' =>
                    'The purchased licence settlement context is invalid.',
            ]);
        }

        if (
            config(
                'website_templates.livemode',
                false
            ) !== false
        ) {
            throw new \LogicException(
                'Purchased licence settlement requires test mode.'
            );
        }

        $context->ensureActiveTransaction();

        $this->ensurePurchasedLicenseTransaction();

        /*
        |--------------------------------------------------------------------------
        | Database Connection Consistency
        |--------------------------------------------------------------------------
        */

        $connection = DB::connection()->getName();

        $models = [
            new WebsiteTemplatePurchase(),
            new WebsiteTemplateLicense(),
            new \App\Models\WebsiteTemplate(),
            new \App\Models\WebsiteTemplateVersion(),
            new \App\Models\WebsiteTemplatePrice(),
            new \App\Models\Store(),
            new \App\Models\PlatformInvoice(),
            new \App\Models\PlatformInvoiceItem(),
            new \App\Models\PlatformTransaction(),
        ];

        foreach ($models as $model) {
            if (
                $model->getConnection()->getName()
                    !== $connection
            ) {
                throw new \LogicException(
                    'Purchased licence settlement models must share the same database connection.'
                );
            }
        }
    }

    /*
    |--------------------------------------------------------------------------
    | Lock Original Purchased Licence Settlement
    |--------------------------------------------------------------------------
    |
    | Preserve the common settlement lock ordering:
    |
    | 1. Website template.
    | 2. Purchasing business.
    | 3. Original purchase.
    | 4. Platform invoice.
    | 5. Financial transaction records.
    | 6. Purchased licence.
    |
    */

    protected function lockLicenseSettlementPurchase(
        \App\Services\Finance\WebsiteTemplateSettlementContext $context
    ): WebsiteTemplatePurchase {
        $this->ensureLicenseSettlementContext(
            $context
        );

        $template = $this->lockTemplate(
            $context->templateId
        );

        $store = $this->lockStore(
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
                    'The original licence purchase association has changed.',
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

        $this->ensureSettledPurchaseForLicense(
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
                    'A consistent fully settled purchase is required before licence issuance.',
            ]);
        }

        /*
        |--------------------------------------------------------------------------
        | Verify Associated Paid Platform Invoice
        |--------------------------------------------------------------------------
        */

        $invoice = $this->requirePurchasedLicenseInvoice(
            $purchase
        );

        if (
            (int) $invoice->id
                !== (int) $purchase->platform_invoice_id

            || (int) $invoice->store_id
                !== $context->storeId

            || $invoice->currency
                !== $context->currency

            || $invoice->livemode
                !== $context->livemode

            || $invoice->status !== 'paid'

            || $invoice->total_minor
                !== $context->totalMinor

            || $invoice->amount_paid_minor
                !== $context->amountPaidMinor()

            || $invoice->amount_due_minor !== 0

            || $invoice->paid_at === null

            || $invoice->paid_at->getTimestamp()
                !== $context->settlementAt->getTimestamp()
        ) {
            throw ValidationException::withMessages([
                'invoice' =>
                    'The paid invoice does not match the licence settlement context.',
            ]);
        }

        /*
        |--------------------------------------------------------------------------
        | Verify Platform Financial Records
        |--------------------------------------------------------------------------
        */

        $financialRecords =
            $this->requirePurchasedLicenseFinancialRecords(
                $purchase,
                $context->paymentEvidence()
            );

        if (
            !isset(
                $financialRecords['revenue_transaction_id']
            )
            || (int) $financialRecords['revenue_transaction_id'] <= 0
        ) {
            throw ValidationException::withMessages([
                'financial_records' =>
                    'A verified platform revenue record is required.',
            ]);
        }

        /*
        |--------------------------------------------------------------------------
        | Verify Original Purchased Version
        |--------------------------------------------------------------------------
        */

        $version = $this->requirePurchasedTemplateVersion(
            $purchase
        );

        if (
            (int) $version->id
                !== $context->versionId

            || (int) $version->website_template_id
                !== $context->templateId
        ) {
            throw ValidationException::withMessages([
                'version' =>
                    'The original purchased template version is inconsistent.',
            ]);
        }

        return $purchase;
    }

    /*
    |--------------------------------------------------------------------------
    | Verify Final Purchased Licence
    |--------------------------------------------------------------------------
    */

    protected function ensureFinalContextPurchasedLicense(
        \App\Services\Finance\WebsiteTemplateSettlementContext $context,
        WebsiteTemplatePurchase $purchase,
        WebsiteTemplateLicense $license
    ): void {
        $this->ensurePurchasedLicenseTransaction();

        $context->assertMatchesPurchase(
            $purchase
        );

        $this->ensurePurchasedLicenseAssociation(
            $purchase,
            $license
        );

        /*
        |--------------------------------------------------------------------------
        | Revalidate Financial Associations
        |--------------------------------------------------------------------------
        */

        $invoice = $this->requirePurchasedLicenseInvoice(
            $purchase
        );

        $financialRecords =
            $this->requirePurchasedLicenseFinancialRecords(
                $purchase,
                $context->paymentEvidence()
            );

        $version = $this->requirePurchasedTemplateVersion(
            $purchase
        );

        /*
        |--------------------------------------------------------------------------
        | Rebuild Expected Licence Policy
        |--------------------------------------------------------------------------
        */

        $attributes = $this->buildPurchasedLicenseAttributes(
            $purchase,
            $version
        );

        $attributes['metadata'] = array_merge(
            $attributes['metadata'],
            [
                'platform_invoice_id' =>
                    $invoice->id,

                'revenue_transaction_id' =>
                    $financialRecords['revenue_transaction_id'],

                'settlement_schema_version' =>
                    \App\Services\Finance\WebsiteTemplateSettlementContext::SCHEMA_VERSION,

                'stripe_payment_intent_id' =>
                    $context->paymentIntentId(),

                'stripe_charge_id' =>
                    $context->chargeId(),
            ]
        );

        /*
        |--------------------------------------------------------------------------
        | Preserve Existing Purchased Licence Policy
        |--------------------------------------------------------------------------
        */

        $this->ensureIssuedPurchasedLicensePolicy(
            $purchase,
            $license,
            $attributes
        );

        /*
        |--------------------------------------------------------------------------
        | Validate Final Licence Identity
        |--------------------------------------------------------------------------
        */

        if (
            !$license->exists

            || (int) $license->id <= 0

            || (int) $license->store_id
                !== $context->storeId

            || (int) $license->website_template_id
                !== $context->templateId

            || (int) $license->website_template_purchase_id
                !== $context->purchaseId

            || $license->source_type
                !== self::SOURCE_PURCHASE

            || $license->livemode
                !== $context->livemode

            || $license->status
                !== self::STATUS_ACTIVE

            || $license->store_subscription_id !== null

            || $license->subscription_plan_template_id !== null

            || $license->includes_updates !== false

            || $license->expires_at !== null

            || $license->suspended_at !== null

            || $license->revoked_at !== null

            || $license->granted_by !== null

            || $license->granted_at === null

            || $license->granted_at->isFuture()

            || $license->starts_at === null

            || $license->starts_at->isFuture()
        ) {
            throw ValidationException::withMessages([
                'license' =>
                    'The final purchased licence is inconsistent.',
            ]);
        }

        /*
        |--------------------------------------------------------------------------
        | Verify Purchased Version And Payment Metadata
        |--------------------------------------------------------------------------
        */

        $metadata = $license->metadata ?? [];

        if (
            ($metadata['granted_version_id'] ?? null)
                !== $context->versionId

            || ($metadata['purchase_reference'] ?? null)
                !== $context->purchaseReference

            || ($metadata['website_template_price_id'] ?? null)
                !== $context->priceId

            || ($metadata['purchase_total_minor'] ?? null)
                !== $context->totalMinor

            || ($metadata['currency'] ?? null)
                !== $context->currency

            || ($metadata['stripe_payment_intent_id'] ?? null)
                !== $context->paymentIntentId()

            || ($metadata['stripe_charge_id'] ?? null)
                !== $context->chargeId()

            || ($metadata['licence_policy'] ?? null)
                !== 'purchased_version_only'

            || ($metadata['ownership_type'] ?? null)
                !== 'permanent'

            || ($metadata['payment_provider'] ?? null)
                !== 'stripe'
        ) {
            throw ValidationException::withMessages([
                'metadata' =>
                    'The purchased licence metadata does not match the settlement context.',
            ]);
        }

        /*
        |--------------------------------------------------------------------------
        | Verify Unique Purchased Licence
        |--------------------------------------------------------------------------
        */

        $licenses = WebsiteTemplateLicense::query()
            ->where(function ($query) use ($purchase) {
                $query->where(
                    'website_template_purchase_id',
                    $purchase->id
                )->orWhere(
                    'source_key',
                    $this->getPurchasedLicenseSourceKey(
                        $purchase
                    )
                );
            })
            ->orderBy('id')
            ->lockForUpdate()
            ->get();

        if (
            $licenses->count() !== 1

            || (int) $licenses->first()->id
                !== (int) $license->id
        ) {
            throw ValidationException::withMessages([
                'license' =>
                    'The purchased licence records require manual reconciliation.',
            ]);
        }
    }

    /*
    |--------------------------------------------------------------------------
    | Purchased Licence Settlement Interface Safety Gate
    |--------------------------------------------------------------------------
    |
    | Keep this interface disabled independently of the
    | existing purchased licence issuance safety gate.
    |
    | Do not enable until trusted payment verification,
    | atomic orchestration, duplicate protection and
    | integration testing are complete.
    |
    */

    public function isPurchasedLicenseSettlementInterfaceEnabled(): bool
    {
        return false;
    }

    /*
    |--------------------------------------------------------------------------
    | Context-Based Purchased Licence Issuance
    |--------------------------------------------------------------------------
    |
    | Internal IVISION settlement service interface.
    |
    | Never expose this method directly as a controller
    | action or accept a settlement context from HTTP input.
    |
    | A settlement context alone cannot authorise
    | purchased licence issuance.
    |
    */

    public function issueFromVerifiedContext(
        \App\Services\Finance\WebsiteTemplateSettlementContext $context
    ): WebsiteTemplateLicense {

        /*
        |--------------------------------------------------------------------------
        | Mandatory Trusted Purchased Licence Provenance
        |--------------------------------------------------------------------------
        |
        | A purchased licence must originate from independently
        | verified Stripe payment evidence.
        |
        | Matching payment references, amounts and pricing
        | fingerprints alone cannot authorise licence issuance.
        |
        */

        $this->ensureTrustedPurchasedLicenseContext(
            $context
        );

        if (
            !$this->isPurchasedLicenseSettlementInterfaceEnabled()

            || !$this->isPurchasedLicenseIssuanceEnabled()
        ) {
            throw ValidationException::withMessages([
                'license' =>
                    'The purchased licence settlement interface is not enabled.',
            ]);
        }

        /*
        |--------------------------------------------------------------------------
        | Validate And Lock Original Purchase
        |--------------------------------------------------------------------------
        */

        $purchase = $this->lockLicenseSettlementPurchase(
            $context
        );

        /*
        |--------------------------------------------------------------------------
        | Revalidate Trusted Context After Purchase Locking
        |--------------------------------------------------------------------------
        */

        $this->ensureTrustedPurchasedLicenseContext(
            $context
        );

        $context->assertMatchesPurchase(
            $purchase
        );


        /*
        |--------------------------------------------------------------------------
        | Reuse Existing Purchased Licence Issuance
        |--------------------------------------------------------------------------
        */

        $license = $this->issueSettledPurchasedLicense(
            $purchase->id,
            $context->paymentEvidence()
        );

        /*
        |--------------------------------------------------------------------------
        | Refresh Original Purchase
        |--------------------------------------------------------------------------
        */

        $purchase->refresh();

        $context->assertMatchesPurchase(
            $purchase
        );

        $this->ensureSettledPurchaseForLicense(
            $purchase,
            $context->paymentEvidence()
        );

        /*
        |--------------------------------------------------------------------------
        | Lock Final Purchased Licence
        |--------------------------------------------------------------------------
        */

        $license = WebsiteTemplateLicense::query()
            ->lockForUpdate()
            ->findOrFail(
                $license->id
            );

        /*
        |--------------------------------------------------------------------------
        | Verify Final Purchased Licence
        |--------------------------------------------------------------------------
        */

        $this->ensureFinalContextPurchasedLicense(
            $context,
            $purchase,
            $license
        );

        /*
        |--------------------------------------------------------------------------
        | Final Trusted Purchased Licence Validation
        |--------------------------------------------------------------------------
        |
        | If trusted payment provenance becomes invalid,
        | the outer settlement coordinator must roll back
        | the licence and all associated financial changes.
        |
        */

        $this->ensureTrustedPurchasedLicenseContext(
            $context
        );

        $context->assertMatchesPurchase(
            $purchase
        );


        /*
        |--------------------------------------------------------------------------
        | Return Licence To Atomic Settlement Coordinator
        |--------------------------------------------------------------------------
        |
        | The outer settlement transaction remains
        | responsible for financial audit logging and
        | committing all associated records.
        |
        | No website assignment or publication is performed.
        |
        */

        return $license;
    }

    /*
    |--------------------------------------------------------------------------
    | Purchased Licence Settlement Interface Readiness
    |--------------------------------------------------------------------------
    */

    public function getPurchasedLicenseSettlementInterfaceReadiness(): array
    {
        return [
            'service' =>
                self::class,

            'source_type' =>
                self::SOURCE_PURCHASE,

            'context_class_available' =>
                class_exists(
                    \App\Services\Finance\WebsiteTemplateSettlementContext::class
                ),

            'context_based_interface_implemented' =>
                true,

            'existing_purchased_license_method_reused' =>
                true,

            'existing_entitlement_validation_preserved' =>
                true,

            'database_transaction_required' =>
                true,

            'database_connection_validation_implemented' =>
                true,

            'purchase_row_locking_implemented' =>
                true,

            'original_purchase_revalidation_implemented' =>
                true,

            'original_pricing_revalidation_implemented' =>
                true,

            'settled_purchase_validation_implemented' =>
                true,

            'paid_invoice_validation_implemented' =>
                true,

            'financial_record_validation_implemented' =>
                true,

            'purchased_version_validation_implemented' =>
                true,

            'permanent_licence_policy_preserved' =>
                true,

            'purchased_version_restriction_preserved' =>
                true,

            'duplicate_licence_detection_implemented' =>
                true,

            'existing_licence_reuse_supported' =>
                true,

            'automatic_suspended_licence_reactivation' =>
                false,

            'automatic_revoked_licence_restoration' =>
                false,

            'automatic_future_version_upgrades' =>
                false,

            'automatic_website_assignment' =>
                false,

            'automatic_website_publication' =>
                false,

            'outer_transaction_commit_required' =>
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

            'refund_lifecycle_integration_complete' =>
                false,

            'dispute_lifecycle_integration_complete' =>
                false,

            'automated_integration_tests_passed' =>
                false,

            'internal_purchased_license_issuance_enabled' =>
                $this->isPurchasedLicenseIssuanceEnabled(),

            'context_interface_enabled' =>
                $this->isPurchasedLicenseSettlementInterfaceEnabled(),

            'live_payments_enabled' =>
                false,

            'production_ready' =>
                false,
        ];
    }



    /*
    |--------------------------------------------------------------------------
    | Trusted Purchased Licence Settlement Provenance
    |--------------------------------------------------------------------------
    |
    | Reuse the existing WebsiteTemplatePurchaseService
    | trusted settlement context registry.
    |
    | The entitlement service must never independently
    | register caller-supplied payment evidence.
    |
    | This validation applies only to purchased template
    | settlement and does not modify other entitlement
    | sources or existing website assignments.
    |
    */

    protected function ensureTrustedPurchasedLicenseContext(
        \App\Services\Finance\WebsiteTemplateSettlementContext $context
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
        | Validate Trusted Context Identity
        |--------------------------------------------------------------------------
        |
        | The purchase service also revalidates context
        | fingerprints, verification expiry and the
        | original administrator's permission.
        |
        */

        $purchaseService
            ->assertTrustedSettlementContext(
                $context
            );

        /*
        |--------------------------------------------------------------------------
        | Require Active Settlement Transaction
        |--------------------------------------------------------------------------
        */

        $context->ensureActiveTransaction();

        /*
        |--------------------------------------------------------------------------
        | Enforce Test Payment Environment
        |--------------------------------------------------------------------------
        */

        if (
            $context->livemode !== false

            || config(
                'website_templates.livemode',
                false
            ) !== false
        ) {
            throw \Illuminate\Validation\ValidationException::withMessages([
                'license' =>
                    'Purchased licence issuance requires a consistent test payment environment.',
            ]);
        }

        /*
        |--------------------------------------------------------------------------
        | Enforce Supported Settlement Currency
        |--------------------------------------------------------------------------
        */

        if ($context->currency !== 'gbp') {
            throw \Illuminate\Validation\ValidationException::withMessages([
                'currency' =>
                    'The purchased licence settlement currency is not supported.',
            ]);
        }

        /*
        |--------------------------------------------------------------------------
        | Validate Original Purchase Identifiers
        |--------------------------------------------------------------------------
        */

        if (
            $context->purchaseId <= 0

            || $context->storeId <= 0

            || $context->templateId <= 0

            || $context->versionId <= 0

            || $context->priceId <= 0
        ) {
            throw \Illuminate\Validation\ValidationException::withMessages([
                'license' =>
                    'The original purchased licence identifiers are invalid.',
            ]);
        }

        /*
        |--------------------------------------------------------------------------
        | Validate Verified Purchase Amount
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
                    'The verified purchased licence payment amount is inconsistent.',
            ]);
        }

        /*
        |--------------------------------------------------------------------------
        | Validate Settlement Database Connections
        |--------------------------------------------------------------------------
        |
        | All financial and entitlement records must use
        | the same database connection as the active
        | settlement transaction.
        |
        */

        $connection =
            \Illuminate\Support\Facades\DB::connection();

        $models = [
            new \App\Models\User(),
            new \App\Models\Store(),
            new \App\Models\WebsiteTemplate(),
            new \App\Models\WebsiteTemplateVersion(),
            new \App\Models\WebsiteTemplatePrice(),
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
                    'Purchased licence settlement requires a shared database connection.'
                );
            }
        }
    }

    /*
    |--------------------------------------------------------------------------
    | Purchased Licence Provenance Readiness
    |--------------------------------------------------------------------------
    */

    public function getPurchasedLicenseProvenanceStatus(): array
    {
        return [
            'service' =>
                self::class,

            'source_type' =>
                self::SOURCE_PURCHASE,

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

            'pre_issuance_provenance_validation_connected' =>
                true,

            'post_lock_provenance_validation_connected' =>
                true,

            'post_issuance_provenance_validation_connected' =>
                true,

            'locked_purchase_validation_connected' =>
                true,

            'original_purchase_identifiers_validated' =>
                true,

            'verified_purchase_amount_validated' =>
                true,

            'database_connection_validation_connected' =>
                true,

            'existing_invoice_validation_preserved' =>
                true,

            'existing_financial_validation_preserved' =>
                true,

            'existing_duplicate_detection_preserved' =>
                true,

            'existing_entitlement_sources_preserved' =>
                true,

            'permanent_licence_policy_preserved' =>
                true,

            'purchased_version_restriction_preserved' =>
                true,

            'automatic_future_version_upgrades' =>
                false,

            'automatic_suspended_licence_reactivation' =>
                false,

            'automatic_revoked_licence_restoration' =>
                false,

            'automatic_website_assignment' =>
                false,

            'automatic_website_publication' =>
                false,

            'test_mode_required' =>
                true,

            'currency' =>
                'gbp',

            'unregistered_context_accepted' =>
                false,

            'coordinator_transaction_ownership_enforced' =>
                false,

            'purchased_license_settlement_interface_enabled' =>
                $this->isPurchasedLicenseSettlementInterfaceEnabled(),

            'purchased_license_issuance_enabled' =>
                $this->isPurchasedLicenseIssuanceEnabled(),

            'database_uniqueness_review_complete' =>
                false,

            'financial_audit_integration_complete' =>
                false,

            'refund_lifecycle_integration_complete' =>
                false,

            'dispute_lifecycle_integration_complete' =>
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


    /*
    |--------------------------------------------------------------------------
    | Subscription Template Entitlement Synchronisation
    |--------------------------------------------------------------------------
    */

    public function synchroniseSubscriptionEntitlements(
        StoreSubscription $subscription
    ): array {
        $subscription->refresh();

        $store = Store::query()
            ->findOrFail($subscription->store_id);

        $access = app(
            SubscriptionLifecycleService::class
        )->dashboardAccess($store);

        if (
            $store->is_main
            || $access['allowed'] !== true
            || $subscription->status !== 'active'
            || !$subscription->current_period_end
            || $subscription->current_period_end->isPast()
            || !$this->getPaymentMode()
        ) {
            return [];
        }

        $latestSubscription = StoreSubscription::query()
            ->where('store_id', $store->id)
            ->latest('id')
            ->first();

        if ($latestSubscription?->id !== $subscription->id) {
            return [];
        }

        $owner = User::query()
            ->findOrFail($store->user_id);

        $inclusions = SubscriptionPlanTemplate::query()
            ->where(
                'subscription_plan_id',
                $subscription->subscription_plan_id
            )
            ->where('is_active', true)
            ->where('is_included', true)
            ->get();

        $licenses = [];

        foreach ($inclusions as $inclusion) {
            if (!$inclusion->isAvailable()) {
                continue;
            }

            $license = $this->grantSubscriptionLicense(
                $store->id,
                $inclusion->website_template_id,
                $subscription->id,
                $owner
            );

            $licenses[] = $license->id;
        }

        return $licenses;
    }

}
