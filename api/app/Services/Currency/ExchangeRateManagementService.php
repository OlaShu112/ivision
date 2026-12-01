<?php

namespace App\Services\Currency;

use App\Models\User;
use App\Models\Currency;
use App\Models\ExchangeRate;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;

class ExchangeRateManagementService
{
    public function __construct(
        private readonly InternationalPermissionService $permissions,
        private readonly InternationalAuditService $audit,
        private readonly ExchangeRateService $exchangeRates
    ) {
    }

    /*
    |--------------------------------------------------------------------------
    | Create Manual Exchange Rate
    |--------------------------------------------------------------------------
    */

    public function create(
        User $administrator,
        array $data
    ): ExchangeRate {
        $this->permissions->authorize(
            $administrator,
            'international.exchange_rates.manage'
        );

        if (!config(
            'international.management.allow_manual_exchange_rates',
            false
        )) {
            throw ValidationException::withMessages([
                'rate' =>
                    'Manual exchange rate creation is disabled.',
            ]);
        }

        $validated = Validator::make($data, [
            'base_currency_id' => [
                'required',
                'integer',
                'exists:currencies,id',
            ],

            'target_currency_id' => [
                'required',
                'integer',
                'different:base_currency_id',
                'exists:currencies,id',
            ],

            'rate' => [
                'required',
                'string',
                'max:25',
            ],

            'source_reference' => [
                'required',
                'string',
                'min:3',
                'max:255',
            ],

            'effective_at' => [
                'nullable',
                'date',
                'before_or_equal:now',
            ],

            'expires_at' => [
                'nullable',
                'date',
            ],

            'reason' => [
                'required',
                'string',
                'min:5',
                'max:1000',
            ],
        ])->validate();

        $this->exchangeRates->validateRate(
            $validated['rate']
        );

        $effectiveAt = isset(
            $validated['effective_at']
        )
            ? Carbon::parse(
                $validated['effective_at']
            )
            : now();

        $maximumAge = max(
            1,
            (int) config(
                'currencies.exchange_rates.maximum_age_hours',
                24
            )
        );

        $maximumExpiry = $effectiveAt
            ->copy()
            ->addHours($maximumAge);

        $expiresAt = isset(
            $validated['expires_at']
        )
            ? Carbon::parse(
                $validated['expires_at']
            )
            : $maximumExpiry->copy();

        if ($effectiveAt->gt(now())) {
            throw ValidationException::withMessages([
                'effective_at' =>
                    'The exchange rate cannot have a future effective date.',
            ]);
        }

        if (
            $expiresAt->lte($effectiveAt)
            || $expiresAt->lte(now())
            || $expiresAt->gt($maximumExpiry)
        ) {
            throw ValidationException::withMessages([
                'expires_at' =>
                    'The exchange rate expiry must be within the configured validity period.',
            ]);
        }

        $source = trim(
            $validated['source_reference']
        );

        $reason = trim(
            $validated['reason']
        );

        if (mb_strlen($source) < 3) {
            throw ValidationException::withMessages([
                'source_reference' =>
                    'A valid exchange rate source is required.',
            ]);
        }

        return DB::transaction(function () use (
            $administrator,
            $validated,
            $effectiveAt,
            $expiresAt,
            $source,
            $reason
        ) {
            $currencies = Currency::query()
                ->whereIn('id', [
                    $validated['base_currency_id'],
                    $validated['target_currency_id'],
                ])
                ->orderBy('id')
                ->lockForUpdate()
                ->get()
                ->keyBy('id');

            $baseCurrency = $currencies->get(
                $validated['base_currency_id']
            );

            $targetCurrency = $currencies->get(
                $validated['target_currency_id']
            );

            if (
                !$baseCurrency
                || !$targetCurrency
                || !$baseCurrency->is_active
                || !$targetCurrency->is_active
            ) {
                throw ValidationException::withMessages([
                    'currency' =>
                        'Both currencies must be active.',
                ]);
            }

            if (
                $baseCurrency->id
                === $targetCurrency->id
            ) {
                throw ValidationException::withMessages([
                    'target_currency_id' =>
                        'Base and target currencies must be different.',
                ]);
            }

            /*
             * Prevent duplicate manual rate records
             * for the same pair and effective time.
             */

            $duplicate = ExchangeRate::query()
                ->where(
                    'base_currency_id',
                    $baseCurrency->id
                )
                ->where(
                    'target_currency_id',
                    $targetCurrency->id
                )
                ->where('provider', 'manual')
                ->where('effective_at', $effectiveAt)
                ->exists();

            if ($duplicate) {
                throw ValidationException::withMessages([
                    'effective_at' =>
                        'A manual exchange rate already exists for this currency pair and effective time.',
                ]);
            }

            /*
             * Create a new historical rate.
             * Existing rates are never overwritten.
             */

            $rate = ExchangeRate::create([
                'base_currency_id' =>
                    $baseCurrency->id,

                'target_currency_id' =>
                    $targetCurrency->id,

                'rate' => $validated['rate'],

                'provider' => 'manual',

                'source_reference' => $source,

                'is_manual' => true,

                'effective_at' => $effectiveAt,

                'expires_at' => $expiresAt,

                'created_by' => $administrator->id,
            ]);

            $rate->refresh();

            $this->audit->record(
                administrator: $administrator,

                action:
                    'international.exchange_rate.created',

                record: $rate,

                before: null,

                reason: $reason
            );

            return $rate->load([
                'baseCurrency',
                'targetCurrency',
            ]);

        }, 3);
    }
}