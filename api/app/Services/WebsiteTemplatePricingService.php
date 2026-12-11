<?php

namespace App\Services;

use App\Models\User;
use App\Models\WebsiteTemplate;
use App\Models\WebsiteTemplatePrice;
use App\Models\WebsiteTemplatePriceHistory;
use Carbon\CarbonInterface;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;

class WebsiteTemplatePricingService
{
    /*
    |--------------------------------------------------------------------------
    | Administrative Permissions
    |--------------------------------------------------------------------------
    */

    public const PERMISSION_VIEW =
        'website_templates.pricing.view';

    public const PERMISSION_MANAGE =
        'website_templates.pricing.manage';

    public const PERMISSION_ACTIVATE =
        'website_templates.pricing.activate';

    public const PERMISSION_HISTORY =
        'website_templates.pricing.history';

    /*
    |--------------------------------------------------------------------------
    | Pricing History Actions
    |--------------------------------------------------------------------------
    */

    public const ACTION_CREATED = 'created';

    public const ACTION_UPDATED = 'updated';

    public const ACTION_ACTIVATED = 'activated';

    public const ACTION_DEACTIVATED = 'deactivated';

    public const ACTION_REPLACED = 'replaced';

    /*
    |--------------------------------------------------------------------------
    | Pagination Configuration
    |--------------------------------------------------------------------------
    */

    public const DEFAULT_PER_PAGE = 20;

    public const MAX_PER_PAGE = 100;

    /*
    |--------------------------------------------------------------------------
    | Monetary Limits
    |--------------------------------------------------------------------------
    |
    | All monetary amounts are stored in minor currency units.
    |
    | GBP examples:
    |
    | 0     = £0.00
    | 1999  = £19.99
    | 4999  = £49.99
    | 9999  = £99.99
    |
    | The payment provider may impose additional limits.
    |
    */

    public const MAX_PRICE_MINOR = 99999999;

    /*
    |--------------------------------------------------------------------------
    | Authorisation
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
    | Currency Normalisation
    |--------------------------------------------------------------------------
    */

    public function normaliseCurrency(
        string $currency
    ): string {
        $currency = strtolower(trim($currency));

        if (
            preg_match(
                '/^[a-z]{3}$/D',
                $currency
            ) !== 1
        ) {
            throw ValidationException::withMessages([
                'currency' =>
                    'A valid three-letter currency code is required.',
            ]);
        }

        return $currency;
    }

    /*
    |--------------------------------------------------------------------------
    | Supported Currency Validation
    |--------------------------------------------------------------------------
    |
    | Supported currencies must be configured on the server.
    |
    | GBP is the initial default currency.
    |
    */

    protected function ensureCurrencyIsSupported(
        string $currency
    ): void {
        $supportedCurrencies = config(
            'website_templates.supported_currencies',
            ['gbp']
        );

        if (
            !is_array($supportedCurrencies)
            || !in_array(
                $currency,
                $supportedCurrencies,
                true
            )
        ) {
            throw ValidationException::withMessages([
                'currency' =>
                    'The selected currency is not currently supported.',
            ]);
        }
    }

    /*
    |--------------------------------------------------------------------------
    | Pricing Input Validation
    |--------------------------------------------------------------------------
    |
    | Activation status and administrator identifiers
    | are controlled internally by the service.
    |
    */

    protected function validatePricingData(
        array $data,
        bool $updating = false
    ): array {
        if (
            isset($data['currency'])
            && is_string($data['currency'])
        ) {
            $data['currency'] =
                $this->normaliseCurrency(
                    $data['currency']
                );
        }

        $required = $updating
            ? 'sometimes'
            : 'required';

        $validated = Validator::make(
            $data,
            [
                'name' => [
                    'sometimes',
                    'nullable',
                    'string',
                    'max:255',
                ],

                'currency' => [
                    $required,
                    'required',
                    'string',
                    'size:3',
                    'regex:/^[a-z]{3}$/D',
                ],

                'price_minor' => [
                    $required,
                    'required',
                    'integer',
                    'min:0',
                    'max:' . self::MAX_PRICE_MINOR,
                ],

                'sale_price_minor' => [
                    'sometimes',
                    'nullable',
                    'integer',
                    'min:0',
                    'max:' . self::MAX_PRICE_MINOR,
                ],

                'sale_starts_at' => [
                    'sometimes',
                    'nullable',
                    'date',
                ],

                'sale_ends_at' => [
                    'sometimes',
                    'nullable',
                    'date',
                ],

                'starts_at' => [
                    'sometimes',
                    'nullable',
                    'date',
                ],

                'ends_at' => [
                    'sometimes',
                    'nullable',
                    'date',
                ],

                'stripe_product_id' => [
                    'sometimes',
                    'nullable',
                    'string',
                    'max:255',
                    'regex:/^prod_[a-zA-Z0-9]+$/D',
                ],

                'stripe_price_id' => [
                    'sometimes',
                    'nullable',
                    'string',
                    'max:255',
                    'regex:/^price_[a-zA-Z0-9]+$/D',
                ],

                'stripe_sale_price_id' => [
                    'sometimes',
                    'nullable',
                    'string',
                    'max:255',
                    'regex:/^price_[a-zA-Z0-9]+$/D',
                ],

                'livemode' => [
                    $required,
                    'required',
                    'boolean',
                ],
            ]
        )->validate();

        if (isset($validated['currency'])) {
            $this->ensureCurrencyIsSupported(
                $validated['currency']
            );
        }

        return $validated;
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
    | Complete Pricing Configuration Validation
    |--------------------------------------------------------------------------
    |
    | Validation is performed against the complete model,
    | including existing values when a draft is updated.
    |
    */

    protected function validatePriceConfiguration(
        WebsiteTemplatePrice $price
    ): void {
        $this->ensureCurrencyIsSupported(
            $price->currency
        );

        if (
            $price->price_minor === null
            || $price->price_minor < 0
            || $price->price_minor > self::MAX_PRICE_MINOR
        ) {
            throw ValidationException::withMessages([
                'price_minor' =>
                    'The template price is invalid.',
            ]);
        }

        if (
            $price->pricing_type
                !== WebsiteTemplatePrice::TYPE_ONE_TIME
        ) {
            throw ValidationException::withMessages([
                'pricing_type' =>
                    'Only one-time template pricing is currently supported.',
            ]);
        }

        /*
        |--------------------------------------------------------------------------
        | Validate Base Pricing Period
        |--------------------------------------------------------------------------
        */

        if (
            $price->starts_at !== null
            && $price->ends_at !== null
            && $price->ends_at->lte($price->starts_at)
        ) {
            throw ValidationException::withMessages([
                'ends_at' =>
                    'The pricing end date must be after its start date.',
            ]);
        }

        /*
        |--------------------------------------------------------------------------
        | Validate Promotional Pricing
        |--------------------------------------------------------------------------
        */

        if ($price->sale_price_minor !== null) {
            if (
                $price->sale_price_minor < 0
                || $price->sale_price_minor
                    >= $price->price_minor
            ) {
                throw ValidationException::withMessages([
                    'sale_price_minor' =>
                        'The promotional price must be lower than the original price.',
                ]);
            }

            if (
                $price->sale_starts_at !== null
                && $price->sale_ends_at !== null
                && $price->sale_ends_at->lte(
                    $price->sale_starts_at
                )
            ) {
                throw ValidationException::withMessages([
                    'sale_ends_at' =>
                        'The promotion end date must be after its start date.',
                ]);
            }

            if (
                $price->starts_at !== null
                && $price->sale_starts_at !== null
                && $price->sale_starts_at->lt(
                    $price->starts_at
                )
            ) {
                throw ValidationException::withMessages([
                    'sale_starts_at' =>
                        'The promotion cannot begin before the pricing period.',
                ]);
            }

            if (
                $price->ends_at !== null
                && $price->sale_ends_at !== null
                && $price->sale_ends_at->gt(
                    $price->ends_at
                )
            ) {
                throw ValidationException::withMessages([
                    'sale_ends_at' =>
                        'The promotion cannot end after the pricing period.',
                ]);
            }

            if (
                $price->ends_at !== null
                && $price->sale_starts_at !== null
                && $price->sale_starts_at->gte(
                    $price->ends_at
                )
            ) {
                throw ValidationException::withMessages([
                    'sale_starts_at' =>
                        'The promotion must begin before the pricing period ends.',
                ]);
            }

            if (
                $price->starts_at !== null
                && $price->sale_ends_at !== null
                && $price->sale_ends_at->lte(
                    $price->starts_at
                )
            ) {
                throw ValidationException::withMessages([
                    'sale_ends_at' =>
                        'The promotion must overlap the pricing period.',
                ]);
            }
        } else {
            if (
                $price->sale_starts_at !== null
                || $price->sale_ends_at !== null
                || $price->stripe_sale_price_id !== null
            ) {
                throw ValidationException::withMessages([
                    'sale_price_minor' =>
                        'A promotional price is required before configuring promotional dates or Stripe references.',
                ]);
            }
        }

        /*
        |--------------------------------------------------------------------------
        | Validate Stripe Reference Consistency
        |--------------------------------------------------------------------------
        |
        | These checks validate local configuration only.
        | They do not verify the references with Stripe.
        |
        */

        if (
            $price->price_minor === 0
            && $price->stripe_price_id !== null
        ) {
            throw ValidationException::withMessages([
                'stripe_price_id' =>
                    'Free templates do not require a Stripe payment price.',
            ]);
        }

        if (
            $price->sale_price_minor === 0
            && $price->stripe_sale_price_id !== null
        ) {
            throw ValidationException::withMessages([
                'stripe_sale_price_id' =>
                    'A free promotion does not require a Stripe payment price.',
            ]);
        }

        if (
            (
                $price->stripe_price_id !== null
                || $price->stripe_sale_price_id !== null
            )
            && $price->stripe_product_id === null
        ) {
            throw ValidationException::withMessages([
                'stripe_product_id' =>
                    'A Stripe product reference is required.',
            ]);
        }

        if (
            $price->stripe_price_id !== null
            && $price->stripe_sale_price_id !== null
            && $price->stripe_price_id
                === $price->stripe_sale_price_id
        ) {
            throw ValidationException::withMessages([
                'stripe_sale_price_id' =>
                    'The original and promotional Stripe prices must be different.',
            ]);
        }
    }

    /*
    |--------------------------------------------------------------------------
    | Database Locking
    |--------------------------------------------------------------------------
    |
    | Always lock the parent template before locking
    | or modifying its pricing records.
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

    protected function lockPrice(
        int $templateId,
        int $priceId
    ): WebsiteTemplatePrice {
        return WebsiteTemplatePrice::query()
            ->where(
                'website_template_id',
                $templateId
            )
            ->whereKey($priceId)
            ->lockForUpdate()
            ->firstOrFail();
    }

    /*
    |--------------------------------------------------------------------------
    | Archived Template Protection
    |--------------------------------------------------------------------------
    */

    protected function ensureTemplateIsEditable(
        WebsiteTemplate $template
    ): void {
        if (
            $template->status
                === WebsiteTemplate::STATUS_ARCHIVED
            || $template->archived_at !== null
        ) {
            throw ValidationException::withMessages([
                'template' =>
                    'Pricing cannot be configured for an archived template.',
            ]);
        }
    }

    /*
    |--------------------------------------------------------------------------
    | Historical Pricing Protection
    |--------------------------------------------------------------------------
    |
    | Once a price has been activated or referenced by
    | a purchase, its financial configuration must not
    | be edited.
    |
    | A replacement price must be created instead.
    |
    */

    protected function ensurePriceIsEditable(
        WebsiteTemplatePrice $price
    ): void {
        if ($price->is_active) {
            throw ValidationException::withMessages([
                'price' =>
                    'Active prices cannot be edited. Create a replacement price instead.',
            ]);
        }

        if ($price->purchases()->exists()) {
            throw ValidationException::withMessages([
                'price' =>
                    'This price is referenced by purchase records and cannot be edited.',
            ]);
        }

        $previouslyActivated =
            WebsiteTemplatePriceHistory::query()
                ->where(
                    'website_template_price_id',
                    $price->id
                )
                ->whereIn(
                    'action',
                    [
                        self::ACTION_ACTIVATED,
                        self::ACTION_DEACTIVATED,
                        self::ACTION_REPLACED,
                    ]
                )
                ->exists();

        if ($previouslyActivated) {
            throw ValidationException::withMessages([
                'price' =>
                    'Previously activated prices are historical financial records and cannot be edited.',
            ]);
        }
    }

    /*
    |--------------------------------------------------------------------------
    | Pricing Snapshot
    |--------------------------------------------------------------------------
    |
    | This snapshot is used for internal administrative
    | pricing history.
    |
    | Purchase-specific snapshots will be generated
    | separately by the purchase service.
    |
    */

    public function getPriceSnapshot(
        WebsiteTemplatePrice $price
    ): array {
        return [
            'website_template_price_id' =>
                $price->id,

            'website_template_id' =>
                $price->website_template_id,

            'name' =>
                $price->name,

            'pricing_type' =>
                $price->pricing_type,

            'currency' =>
                $price->currency,

            'price_minor' =>
                $price->price_minor,

            'sale_price_minor' =>
                $price->sale_price_minor,

            'sale_starts_at' =>
                $price->sale_starts_at?->toIso8601String(),

            'sale_ends_at' =>
                $price->sale_ends_at?->toIso8601String(),

            'stripe_product_id' =>
                $price->stripe_product_id,

            'stripe_price_id' =>
                $price->stripe_price_id,

            'stripe_sale_price_id' =>
                $price->stripe_sale_price_id,

            'livemode' =>
                (bool) $price->livemode,

            'is_active' =>
                (bool) $price->is_active,

            'starts_at' =>
                $price->starts_at?->toIso8601String(),

            'ends_at' =>
                $price->ends_at?->toIso8601String(),

            'created_by' =>
                $price->created_by,

            'updated_by' =>
                $price->updated_by,

            'created_at' =>
                $price->created_at?->toIso8601String(),

            'updated_at' =>
                $price->updated_at?->toIso8601String(),
        ];
    }

    /*
    |--------------------------------------------------------------------------
    | Record Pricing History
    |--------------------------------------------------------------------------
    |
    | History is written inside the same database
    | transaction as the corresponding price change.
    |
    | If history creation fails, the price change
    | must also be rolled back.
    |
    */

    protected function recordHistory(
        WebsiteTemplatePrice $price,
        string $action,
        ?array $previousValues,
        ?array $newValues,
        User $administrator,
        string $reason
    ): WebsiteTemplatePriceHistory {
        return WebsiteTemplatePriceHistory::query()
            ->create([
                'website_template_id' =>
                    $price->website_template_id,

                'website_template_price_id' =>
                    $price->id,

                'action' =>
                    $action,

                'currency' =>
                    $price->currency,

                'previous_price_minor' =>
                    $previousValues['price_minor']
                        ?? null,

                'new_price_minor' =>
                    $newValues['price_minor']
                        ?? null,

                'previous_sale_price_minor' =>
                    $previousValues['sale_price_minor']
                        ?? null,

                'new_sale_price_minor' =>
                    $newValues['sale_price_minor']
                        ?? null,

                'previous_values' =>
                    $previousValues,

                'new_values' =>
                    $newValues,

                'reason' =>
                    $reason,

                'livemode' =>
                    (bool) $price->livemode,

                'changed_by' =>
                    $administrator->id,
            ]);
    }

    /*
    |--------------------------------------------------------------------------
    | Overlapping Pricing Period Detection
    |--------------------------------------------------------------------------
    |
    | Pricing periods use inclusive start dates and
    | exclusive end dates.
    |
    | A price ending at midnight can be replaced by
    | another price beginning at that exact time.
    |
    | Null dates represent open-ended periods.
    |
    */

    protected function overlappingPricesQuery(
        WebsiteTemplatePrice $candidate
    ): Builder {
        $query = WebsiteTemplatePrice::query()
            ->where(
                'website_template_id',
                $candidate->website_template_id
            )
            ->where(
                'currency',
                $candidate->currency
            )
            ->where(
                'livemode',
                $candidate->livemode
            )
            ->where(
                'pricing_type',
                $candidate->pricing_type
            )
            ->where('is_active', true);

        if ($candidate->exists) {
            $query->where(
                'id',
                '!=',
                $candidate->id
            );
        }

        if ($candidate->ends_at !== null) {
            $query->where(
                function (
                    Builder $query
                ) use ($candidate) {
                    $query
                        ->whereNull('starts_at')
                        ->orWhere(
                            'starts_at',
                            '<',
                            $candidate->ends_at
                        );
                }
            );
        }

        if ($candidate->starts_at !== null) {
            $query->where(
                function (
                    Builder $query
                ) use ($candidate) {
                    $query
                        ->whereNull('ends_at')
                        ->orWhere(
                            'ends_at',
                            '>',
                            $candidate->starts_at
                        );
                }
            );
        }

        return $query;
    }

    protected function ensureNoOverlappingPrices(
        WebsiteTemplatePrice $candidate
    ): void {
        $conflict = $this
            ->overlappingPricesQuery($candidate)
            ->lockForUpdate()
            ->first();

        if ($conflict !== null) {
            throw ValidationException::withMessages([
                'pricing_period' =>
                    'Another active price overlaps this pricing period for the same currency and payment environment.',
            ]);
        }
    }

    /*
    |--------------------------------------------------------------------------
    | Activation Validation
    |--------------------------------------------------------------------------
    */

    protected function ensurePriceCanBeActivated(
        WebsiteTemplatePrice $price,
        CarbonInterface $at
    ): void {
        $this->validatePriceConfiguration(
            $price
        );

        if (
            $price->ends_at !== null
            && $price->ends_at->lte($at)
        ) {
            throw ValidationException::withMessages([
                'ends_at' =>
                    'An expired pricing record cannot be activated.',
            ]);
        }

        if (
            $price->price_minor > 0
            && (
                $price->stripe_product_id === null
                || $price->stripe_price_id === null
            )
        ) {
            throw ValidationException::withMessages([
                'stripe_price_id' =>
                    'Premium templates require Stripe product and price references before activation.',
            ]);
        }

        if (
            $price->sale_price_minor !== null
            && $price->sale_price_minor > 0
            && $price->stripe_sale_price_id === null
        ) {
            throw ValidationException::withMessages([
                'stripe_sale_price_id' =>
                    'A paid promotion requires a separate Stripe price reference.',
            ]);
        }
    }

    /*
    |--------------------------------------------------------------------------
    | Create Draft Price
    |--------------------------------------------------------------------------
    |
    | New prices are always inactive.
    |
    | Creation does not activate a price, create a
    | Stripe product or charge any customer.
    |
    */

    public function createPrice(
        int $templateId,
        array $data,
        User $administrator,
        string $reason
    ): WebsiteTemplatePrice {
        $this->authorise(
            $administrator,
            self::PERMISSION_MANAGE
        );

        $validated = $this->validatePricingData(
            $data
        );

        $reason = $this->validateReason(
            $reason
        );

        return DB::transaction(
            function () use (
                $templateId,
                $validated,
                $administrator,
                $reason
            ) {
                $template = $this->lockTemplate(
                    $templateId
                );

                $this->ensureTemplateIsEditable(
                    $template
                );

                $price = new WebsiteTemplatePrice();

                $price->fill(
                    array_merge(
                        $validated,
                        [
                            'website_template_id' =>
                                $template->id,

                            'pricing_type' =>
                                WebsiteTemplatePrice::TYPE_ONE_TIME,

                            'is_active' =>
                                false,

                            'created_by' =>
                                $administrator->id,

                            'updated_by' =>
                                $administrator->id,
                        ]
                    )
                );

                $this->validatePriceConfiguration(
                    $price
                );

                $price->save();

                $price->refresh();

                $this->recordHistory(
                    $price,
                    self::ACTION_CREATED,
                    null,
                    $this->getPriceSnapshot($price),
                    $administrator,
                    $reason
                );

                return $price;
            },
            3
        );
    }

    /*
    |--------------------------------------------------------------------------
    | Update Draft Price
    |--------------------------------------------------------------------------
    |
    | Only unused, never-activated pricing records
    | can be edited.
    |
    */

    public function updatePrice(
        int $templateId,
        int $priceId,
        array $data,
        User $administrator,
        string $reason
    ): WebsiteTemplatePrice {
        $this->authorise(
            $administrator,
            self::PERMISSION_MANAGE
        );

        $validated = $this->validatePricingData(
            $data,
            true
        );

        $reason = $this->validateReason(
            $reason
        );

        return DB::transaction(
            function () use (
                $templateId,
                $priceId,
                $validated,
                $administrator,
                $reason
            ) {
                $template = $this->lockTemplate(
                    $templateId
                );

                $this->ensureTemplateIsEditable(
                    $template
                );

                $price = $this->lockPrice(
                    $templateId,
                    $priceId
                );

                $this->ensurePriceIsEditable(
                    $price
                );

                /*
                |--------------------------------------------------------------------------
                | Preserve Currency and Payment Environment
                |--------------------------------------------------------------------------
                |
                | Changing either requires a new pricing record.
                |
                */

                if (
                    isset($validated['currency'])
                    && $validated['currency']
                        !== $price->currency
                ) {
                    throw ValidationException::withMessages([
                        'currency' =>
                            'Create a new price to change the currency.',
                    ]);
                }

                if (
                    isset($validated['livemode'])
                    && (bool) $validated['livemode']
                        !== (bool) $price->livemode
                ) {
                    throw ValidationException::withMessages([
                        'livemode' =>
                            'Create a new price to change the payment environment.',
                    ]);
                }

                $previousValues =
                    $this->getPriceSnapshot($price);

                if (
                    $price->hasStripeProduct()
                    || $price->hasStripePrice()
                    || $price->hasStripeSalePrice()
                ) {
                    throw ValidationException::withMessages([
                        'price' =>
                            'Create a replacement for a synchronised Stripe price.',
                    ]);
                }

                $price->fill(
                    $validated
                );

                $this->validatePriceConfiguration(
                    $price
                );

                if (!$price->isDirty()) {
                    return $price;
                }

                $price->updated_by =
                    $administrator->id;

                $price->save();

                $price->refresh();

                $this->recordHistory(
                    $price,
                    self::ACTION_UPDATED,
                    $previousValues,
                    $this->getPriceSnapshot($price),
                    $administrator,
                    $reason
                );

                return $price;
            },
            3
        );
    }

    /*
    |--------------------------------------------------------------------------
    | Activate Price
    |--------------------------------------------------------------------------
    |
    | A future start date creates a scheduled price.
    |
    | A price without a start date becomes effective
    | immediately upon activation.
    |
    | Stripe verification remains a separate requirement
    | before a customer can initiate payment.
    |
    */

    public function activatePrice(
        int $templateId,
        int $priceId,
        User $administrator,
        string $reason
    ): WebsiteTemplatePrice {
        $this->authorise(
            $administrator,
            self::PERMISSION_ACTIVATE
        );

        $reason = $this->validateReason(
            $reason
        );

        return DB::transaction(
            function () use (
                $templateId,
                $priceId,
                $administrator,
                $reason
            ) {
                $template = $this->lockTemplate(
                    $templateId
                );

                $this->ensureTemplateIsEditable(
                    $template
                );

                $price = $this->lockPrice(
                    $templateId,
                    $priceId
                );

                if ($price->is_active) {
                    return $price;
                }

                $this->ensurePriceIsEditable(
                    $price
                );

                $at = now();

                $previousValues =
                    $this->getPriceSnapshot($price);

                if ($price->starts_at === null) {
                    $price->starts_at = $at;
                }

                if ($price->starts_at->lt($at)) {
                    throw ValidationException::withMessages([
                        'starts_at' =>
                            'New pricing cannot be activated retrospectively.',
                    ]);
                }

                if ($price->price_minor > 0) {
                    app(
                        \App\Services\Payments\StripeTemplatePricingService::class
                    )->synchronise($price);
                }

                $this->ensurePriceCanBeActivated(
                    $price,
                    $at
                );

                $this->ensureNoOverlappingPrices(
                    $price
                );

                $price->forceFill([
                    'is_active' =>
                        true,

                    'updated_by' =>
                        $administrator->id,
                ]);

                $price->save();

                $price->refresh();

                $this->recordHistory(
                    $price,
                    self::ACTION_ACTIVATED,
                    $previousValues,
                    $this->getPriceSnapshot($price),
                    $administrator,
                    $reason
                );

                return $price;
            },
            3
        );
    }

    /*
    |--------------------------------------------------------------------------
    | Deactivate Price
    |--------------------------------------------------------------------------
    |
    | Deactivation prevents future purchases using
    | the selected pricing record.
    |
    | Existing purchases, licences and invoices
    | remain unchanged.
    |
    */

    public function deactivatePrice(
        int $templateId,
        int $priceId,
        User $administrator,
        string $reason
    ): WebsiteTemplatePrice {
        $this->authorise(
            $administrator,
            self::PERMISSION_ACTIVATE
        );

        $reason = $this->validateReason(
            $reason
        );

        return DB::transaction(
            function () use (
                $templateId,
                $priceId,
                $administrator,
                $reason
            ) {
                $this->lockTemplate(
                    $templateId
                );

                $price = $this->lockPrice(
                    $templateId,
                    $priceId
                );

                if (!$price->is_active) {
                    return $price;
                }

                $previousValues =
                    $this->getPriceSnapshot($price);

                $price->forceFill([
                    'is_active' =>
                        false,

                    'updated_by' =>
                        $administrator->id,
                ]);

                $price->save();

                $price->refresh();

                $this->recordHistory(
                    $price,
                    self::ACTION_DEACTIVATED,
                    $previousValues,
                    $this->getPriceSnapshot($price),
                    $administrator,
                    $reason
                );

                return $price;
            },
            3
        );
    }

    /*
    |--------------------------------------------------------------------------
    | Replace Current Price
    |--------------------------------------------------------------------------
    |
    | Replaces an effective price with a new pricing
    | record immediately or at a scheduled future date.
    |
    | The previous financial amounts and Stripe
    | references remain unchanged.
    |
    | Only the previous pricing period is shortened.
    |
    */

    public function replacePrice(
        int $templateId,
        int $currentPriceId,
        array $data,
        User $administrator,
        string $reason,
        ?CarbonInterface $effectiveAt = null
    ): WebsiteTemplatePrice {
        $this->authorise(
            $administrator,
            self::PERMISSION_MANAGE
        );

        $this->authorise(
            $administrator,
            self::PERMISSION_ACTIVATE
        );

        $validated = $this->validatePricingData(
            $data
        );

        $reason = $this->validateReason(
            $reason
        );

        if (array_key_exists('starts_at', $validated)) {
            throw ValidationException::withMessages([
                'starts_at' =>
                    'Use the replacement effective date to schedule the new price.',
            ]);
        }

        return DB::transaction(
            function () use (
                $templateId,
                $currentPriceId,
                $validated,
                $administrator,
                $reason,
                $effectiveAt
            ) {
                $template = $this->lockTemplate(
                    $templateId
                );

                $this->ensureTemplateIsEditable(
                    $template
                );

                $currentPrice = $this->lockPrice(
                    $templateId,
                    $currentPriceId
                );

                $at = now();

                $replacementDate =
                    $effectiveAt ?? $at;

                if (
                    !$currentPrice->isEffective($at)
                ) {
                    throw ValidationException::withMessages([
                        'price' =>
                            'Only a currently effective price can be replaced through this operation.',
                    ]);
                }

                if ($replacementDate->lt($at)) {
                    throw ValidationException::withMessages([
                        'effective_at' =>
                            'The replacement date cannot be in the past.',
                    ]);
                }

                if (
                    $currentPrice->starts_at !== null
                    && $replacementDate->lte(
                        $currentPrice->starts_at
                    )
                ) {
                    throw ValidationException::withMessages([
                        'effective_at' =>
                            'The replacement must begin after the current pricing period starts.',
                    ]);
                }

                if (
                    $currentPrice->ends_at !== null
                    && $replacementDate->gt(
                        $currentPrice->ends_at
                    )
                ) {
                    throw ValidationException::withMessages([
                        'effective_at' =>
                            'The replacement date cannot be after the current pricing period ends.',
                    ]);
                }

                if (
                    $validated['currency']
                        !== $currentPrice->currency
                    || (bool) $validated['livemode']
                        !== (bool) $currentPrice->livemode
                ) {
                    throw ValidationException::withMessages([
                        'price' =>
                            'Replacement prices must use the same currency and payment environment.',
                    ]);
                }

                $previousValues =
                    $this->getPriceSnapshot(
                        $currentPrice
                    );

                /*
                |--------------------------------------------------------------------------
                | Close Previous Pricing Period
                |--------------------------------------------------------------------------
                */

                $currentPrice->forceFill([
                    'ends_at' =>
                        $replacementDate,

                    'updated_by' =>
                        $administrator->id,
                ]);

                /*
                |--------------------------------------------------------------------------
                | Preserve Promotion History
                |--------------------------------------------------------------------------
                |
                | Existing promotional dates and amounts
                | are retained for historical purposes.
                |
                | The effective base pricing period prevents
                | the old promotion from being used after
                | the replacement date.
                |
                */

                $currentPrice->save();

                $currentPrice->refresh();

                $this->recordHistory(
                    $currentPrice,
                    self::ACTION_REPLACED,
                    $previousValues,
                    $this->getPriceSnapshot(
                        $currentPrice
                    ),
                    $administrator,
                    $reason
                );

                /*
                |--------------------------------------------------------------------------
                | Create Replacement Price
                |--------------------------------------------------------------------------
                */

                $replacement =
                    new WebsiteTemplatePrice();

                $replacement->fill(
                    array_merge(
                        $validated,
                        [
                            'website_template_id' =>
                                $templateId,

                            'pricing_type' =>
                                WebsiteTemplatePrice::TYPE_ONE_TIME,

                            'starts_at' =>
                                $replacementDate,

                            'is_active' =>
                                false,

                            'created_by' =>
                                $administrator->id,

                            'updated_by' =>
                                $administrator->id,
                        ]
                    )
                );

                $this->ensurePriceCanBeActivated(
                    $replacement,
                    $at
                );

                $this->ensureNoOverlappingPrices(
                    $replacement
                );

                $replacement->save();

                $replacement->refresh();

                $this->recordHistory(
                    $replacement,
                    self::ACTION_CREATED,
                    null,
                    $this->getPriceSnapshot(
                        $replacement
                    ),
                    $administrator,
                    $reason
                );

                $beforeActivation =
                    $this->getPriceSnapshot(
                        $replacement
                    );

                $replacement->forceFill([
                    'is_active' => true,
                ]);

                $replacement->save();

                $replacement->refresh();

                $this->recordHistory(
                    $replacement,
                    self::ACTION_ACTIVATED,
                    $beforeActivation,
                    $this->getPriceSnapshot(
                        $replacement
                    ),
                    $administrator,
                    $reason
                );

                return $replacement;
            },
            3
        );
    }

    /*
    |--------------------------------------------------------------------------
    | Effective Price Retrieval
    |--------------------------------------------------------------------------
    |
    | Returns null when no effective price exists
    | or multiple conflicting prices are detected.
    |
    */

    public function getCurrentPrice(
        int $templateId,
        string $currency = 'gbp',
        bool $livemode = false,
        ?CarbonInterface $at = null
    ): ?WebsiteTemplatePrice {
        $at ??= now();

        $currency = $this->normaliseCurrency(
            $currency
        );

        $prices = WebsiteTemplatePrice::query()
            ->where(
                'website_template_id',
                $templateId
            )
            ->where('currency', $currency)
            ->where('livemode', $livemode)
            ->where(
                'pricing_type',
                WebsiteTemplatePrice::TYPE_ONE_TIME
            )
            ->where('is_active', true)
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
                        ->whereNull('ends_at')
                        ->orWhere(
                            'ends_at',
                            '>',
                            $at
                        );
                }
            )
            ->limit(2)
            ->get();

        if ($prices->count() !== 1) {
            return null;
        }

        return $prices->first();
    }

    /*
    |--------------------------------------------------------------------------
    | Require Effective Price
    |--------------------------------------------------------------------------
    */

    public function requireCurrentPrice(
        int $templateId,
        string $currency = 'gbp',
        bool $livemode = false,
        ?CarbonInterface $at = null
    ): WebsiteTemplatePrice {
        $price = $this->getCurrentPrice(
            $templateId,
            $currency,
            $livemode,
            $at
        );

        if ($price === null) {
            throw ValidationException::withMessages([
                'price' =>
                    'A unique effective price is not currently available for this template.',
            ]);
        }

        return $price;
    }

    /*
    |--------------------------------------------------------------------------
    | Pricing Status
    |--------------------------------------------------------------------------
    */

    public function getPricingStatus(
        WebsiteTemplatePrice $price,
        ?CarbonInterface $at = null
    ): string {
        $at ??= now();

        if (
            $price->ends_at !== null
            && $price->ends_at->lte($at)
        ) {
            return 'expired';
        }

        if (!$price->is_active) {
            return 'inactive';
        }

        if (
            $price->starts_at !== null
            && $price->starts_at->gt($at)
        ) {
            return 'scheduled';
        }

        if ($price->isOnSale($at)) {
            return 'on_sale';
        }

        if ($price->isEffective($at)) {
            return 'effective';
        }

        return 'unavailable';
    }

    /*
    |--------------------------------------------------------------------------
    | Discount Calculation
    |--------------------------------------------------------------------------
    |
    | This method performs calculations only.
    | It does not create or modify a pricing record.
    |
    */

    public function calculateDiscount(
        int $originalPriceMinor,
        int $salePriceMinor
    ): array {
        if (
            $originalPriceMinor <= 0
            || $originalPriceMinor
                > self::MAX_PRICE_MINOR
            || $salePriceMinor < 0
            || $salePriceMinor
                >= $originalPriceMinor
        ) {
            throw ValidationException::withMessages([
                'sale_price_minor' =>
                    'The promotional price must be lower than a valid positive original price.',
            ]);
        }

        $discountMinor =
            $originalPriceMinor - $salePriceMinor;

        $discountPercentage = round(
            (
                $discountMinor
                / $originalPriceMinor
            ) * 100,
            2
        );

        return [
            'original_price_minor' =>
                $originalPriceMinor,

            'sale_price_minor' =>
                $salePriceMinor,

            'discount_minor' =>
                $discountMinor,

            'discount_percentage' =>
                $discountPercentage,

            'is_free_promotion' =>
                $salePriceMinor === 0,
        ];
    }

    /*
    |--------------------------------------------------------------------------
    | Calculate Promotional Price
    |--------------------------------------------------------------------------
    |
    | The discount percentage is expressed in basis
    | points to avoid floating-point monetary calculations.
    |
    | Examples:
    |
    | 1000  = 10%
    | 2500  = 25%
    | 5000  = 50%
    | 10000 = 100%
    |
    */

    public function calculatePromotionalPrice(
        int $originalPriceMinor,
        int $discountBasisPoints
    ): int {
        if (
            $originalPriceMinor <= 0
            || $originalPriceMinor
                > self::MAX_PRICE_MINOR
        ) {
            throw ValidationException::withMessages([
                'price_minor' =>
                    'A valid positive original price is required.',
            ]);
        }

        if (
            $discountBasisPoints <= 0
            || $discountBasisPoints > 10000
        ) {
            throw ValidationException::withMessages([
                'discount' =>
                    'The discount must be greater than zero and no more than 100%.',
            ]);
        }

        $discountMinor = intdiv(
            (
                $originalPriceMinor
                * $discountBasisPoints
            ) + 5000,
            10000
        );

        if ($discountMinor === 0) {
            throw ValidationException::withMessages([
                'discount' =>
                    'The selected discount is too small to reduce this price.',
            ]);
        }

        return max(
            0,
            $originalPriceMinor - $discountMinor
        );
    }

    /*
    |--------------------------------------------------------------------------
    | Administrative Pricing Listing
    |--------------------------------------------------------------------------
    */

    public function getPrices(
        int $templateId,
        User $administrator,
        array $filters = []
    ): LengthAwarePaginator {
        $this->authorise(
            $administrator,
            self::PERMISSION_VIEW
        );

        WebsiteTemplate::query()
            ->findOrFail($templateId);

        if (
            isset($filters['currency'])
            && is_string($filters['currency'])
        ) {
            $filters['currency'] =
                $this->normaliseCurrency(
                    $filters['currency']
                );
        }

        $filters = Validator::make(
            $filters,
            [
                'currency' => [
                    'nullable',
                    'string',
                    'size:3',
                ],

                'livemode' => [
                    'nullable',
                    'boolean',
                ],

                'is_active' => [
                    'nullable',
                    'boolean',
                ],

                'per_page' => [
                    'nullable',
                    'integer',
                    'min:1',
                    'max:' . self::MAX_PER_PAGE,
                ],
            ]
        )->validate();

        $query = WebsiteTemplatePrice::query()
            ->where(
                'website_template_id',
                $templateId
            )
            ->withCount([
                'purchases',
            ]);

        foreach (
            [
                'currency',
                'livemode',
                'is_active',
            ] as $field
        ) {
            if (isset($filters[$field])) {
                $query->where(
                    $field,
                    $filters[$field]
                );
            }
        }

        return $query
            ->orderByDesc('is_active')
            ->orderByDesc('starts_at')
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
    | Administrative Pricing Details
    |--------------------------------------------------------------------------
    */

    public function getPrice(
        int $templateId,
        int $priceId,
        User $administrator
    ): array {
        $this->authorise(
            $administrator,
            self::PERMISSION_VIEW
        );

        $price = WebsiteTemplatePrice::query()
            ->where(
                'website_template_id',
                $templateId
            )
            ->findOrFail($priceId);

        $at = now();

        return array_merge(
            $this->getPriceSnapshot($price),
            [
                'pricing_status' =>
                    $this->getPricingStatus(
                        $price,
                        $at
                    ),

                'formatted_price' =>
                    $price->getFormattedPrice(),

                'effective_price_minor' =>
                    $price->isEffective($at)
                        ? $price->getEffectivePriceMinor($at)
                        : null,

                'formatted_effective_price' =>
                    $price->isEffective($at)
                        ? $price->getFormattedEffectivePrice($at)
                        : null,

                'is_effective' =>
                    $price->isEffective($at),

                'is_on_sale' =>
                    $price->isOnSale($at),

                'purchase_count' =>
                    $price->purchases()->count(),

                'history_count' =>
                    WebsiteTemplatePriceHistory::query()
                        ->where(
                            'website_template_price_id',
                            $price->id
                        )
                        ->count(),
            ]
        );
    }

    /*
    |--------------------------------------------------------------------------
    | Administrative Pricing History
    |--------------------------------------------------------------------------
    */

    public function getPricingHistory(
        int $templateId,
        User $administrator,
        array $filters = []
    ): LengthAwarePaginator {
        $this->authorise(
            $administrator,
            self::PERMISSION_HISTORY
        );

        WebsiteTemplate::query()
            ->findOrFail($templateId);

        if (
            isset($filters['currency'])
            && is_string($filters['currency'])
        ) {
            $filters['currency'] =
                $this->normaliseCurrency(
                    $filters['currency']
                );
        }

        $filters = Validator::make(
            $filters,
            [
                'price_id' => [
                    'nullable',
                    'integer',
                    'min:1',
                ],

                'action' => [
                    'nullable',
                    'string',
                    'in:created,updated,activated,deactivated,replaced',
                ],

                'currency' => [
                    'nullable',
                    'string',
                    'size:3',
                ],

                'livemode' => [
                    'nullable',
                    'boolean',
                ],

                'changed_by' => [
                    'nullable',
                    'integer',
                    'min:1',
                ],

                'from' => [
                    'nullable',
                    'date',
                ],

                'to' => [
                    'nullable',
                    'date',
                ],

                'per_page' => [
                    'nullable',
                    'integer',
                    'min:1',
                    'max:' . self::MAX_PER_PAGE,
                ],
            ]
        )->validate();

        if (
            isset($filters['from'], $filters['to'])
            && \Illuminate\Support\Carbon::parse(
                $filters['to']
            )->lt(
                \Illuminate\Support\Carbon::parse(
                    $filters['from']
                )
            )
        ) {
            throw ValidationException::withMessages([
                'to' =>
                    'The end date must not be before the start date.',
            ]);
        }

        $query = WebsiteTemplatePriceHistory::query()
            ->where(
                'website_template_id',
                $templateId
            );

        if (isset($filters['price_id'])) {
            $query->where(
                'website_template_price_id',
                $filters['price_id']
            );
        }

        foreach (
            [
                'action',
                'currency',
                'livemode',
                'changed_by',
            ] as $field
        ) {
            if (isset($filters[$field])) {
                $query->where(
                    $field,
                    $filters[$field]
                );
            }
        }

        if (isset($filters['from'])) {
            $query->where(
                'created_at',
                '>=',
                $filters['from']
            );
        }

        if (isset($filters['to'])) {
            $query->where(
                'created_at',
                '<=',
                $filters['to']
            );
        }

        return $query
            ->orderByDesc('created_at')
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
    | Administrative Pricing Statistics
    |--------------------------------------------------------------------------
    |
    | Statistics are separated by currency and
    | payment environment.
    |
    | Historical pricing records are not revenue.
    | Actual revenue will be calculated from verified
    | purchases and financial transactions.
    |
    */

    public function getPricingStatistics(
        int $templateId,
        User $administrator,
        string $currency = 'gbp',
        bool $livemode = false
    ): array {
        $this->authorise(
            $administrator,
            self::PERMISSION_VIEW
        );

        WebsiteTemplate::query()
            ->findOrFail($templateId);

        $currency = $this->normaliseCurrency(
            $currency
        );

        $at = now();

        $query = WebsiteTemplatePrice::query()
            ->where(
                'website_template_id',
                $templateId
            )
            ->where('currency', $currency)
            ->where('livemode', $livemode);

        $current = $this->getCurrentPrice(
            $templateId,
            $currency,
            $livemode,
            $at
        );

        $effectiveCount = (clone $query)
            ->where('is_active', true)
            ->where(
                'pricing_type',
                WebsiteTemplatePrice::TYPE_ONE_TIME
            )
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
                        ->whereNull('ends_at')
                        ->orWhere(
                            'ends_at',
                            '>',
                            $at
                        );
                }
            )
            ->count();

        return [
            'website_template_id' =>
                $templateId,

            'currency' =>
                $currency,

            'livemode' =>
                $livemode,

            'total_prices' =>
                (clone $query)->count(),

            'active_prices' =>
                (clone $query)
                    ->where('is_active', true)
                    ->count(),

            'inactive_prices' =>
                (clone $query)
                    ->where('is_active', false)
                    ->count(),

            'scheduled_prices' =>
                (clone $query)
                    ->where('is_active', true)
                    ->where('starts_at', '>', $at)
                    ->count(),

            'expired_prices' =>
                (clone $query)
                    ->whereNotNull('ends_at')
                    ->where('ends_at', '<=', $at)
                    ->count(),

            'effective_price_count' =>
                $effectiveCount,

            'has_pricing_conflict' =>
                $effectiveCount > 1,

            'current_price_id' =>
                $current?->id,

            'current_price_minor' =>
                $current?->price_minor,

            'current_effective_price_minor' =>
                $current?->getEffectivePriceMinor($at),

            'current_formatted_price' =>
                $current?->getFormattedEffectivePrice($at),

            'is_free' =>
                $current !== null
                && $current->getEffectivePriceMinor($at) === 0,

            'is_on_sale' =>
                $current?->isOnSale($at) ?? false,

            'pricing_history_count' =>
                WebsiteTemplatePriceHistory::query()
                    ->where(
                        'website_template_id',
                        $templateId
                    )
                    ->where('currency', $currency)
                    ->where('livemode', $livemode)
                    ->count(),
        ];
    }

    /*
    |--------------------------------------------------------------------------
    | Internal Checkout Pricing Snapshot
    |--------------------------------------------------------------------------
    |
    | This snapshot is not proof of payment.
    |
    | The purchase service must independently verify
    | the Stripe price, currency, amount, payment mode,
    | template availability and business entitlement.
    |
    */

    public function getCheckoutPricingSnapshot(
        int $templateId,
        string $currency = 'gbp',
        bool $livemode = false,
        ?CarbonInterface $at = null
    ): array {
        $at ??= now();

        $price = $this->requireCurrentPrice(
            $templateId,
            $currency,
            $livemode,
            $at
        );

        $effectivePrice =
            $price->getEffectivePriceMinor($at);

        $stripePriceId =
            $price->getEffectiveStripePriceId($at);

        if (
            $effectivePrice > 0
            && (
                $stripePriceId === null
                || $price->stripe_product_id === null
            )
        ) {
            throw ValidationException::withMessages([
                'price' =>
                    'The selected premium template is not configured for checkout.',
            ]);
        }

        return [
            'website_template_id' =>
                $templateId,

            'website_template_price_id' =>
                $price->id,

            'pricing_type' =>
                $price->pricing_type,

            'currency' =>
                $price->currency,

            'livemode' =>
                (bool) $price->livemode,

            'original_price_minor' =>
                $price->price_minor,

            'effective_price_minor' =>
                $effectivePrice,

            'discount_minor' =>
                $price->getDiscountMinor($at),

            'discount_percentage' =>
                $price->getDiscountPercentage($at),

            'is_free' =>
                $effectivePrice === 0,

            'is_on_sale' =>
                $price->isOnSale($at),

            'stripe_product_id' =>
                $price->stripe_product_id,

            'stripe_price_id' =>
                $stripePriceId,

            'requires_payment' =>
                $effectivePrice > 0,

            'requires_provider_verification' =>
                $effectivePrice > 0,

            'pricing_snapshot' =>
                $price->getPricingSnapshot($at),

            'captured_at' =>
                $at->toIso8601String(),
        ];
    }
}