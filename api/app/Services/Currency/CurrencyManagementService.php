<?php

namespace App\Services\Currency;

use App\Models\User;
use App\Models\Currency;
use App\Models\Country;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;

class CurrencyManagementService
{
    public function __construct(
        private readonly InternationalPermissionService $permissions,
        private readonly InternationalAuditService $audit
    ) {
    }

    /*
    |--------------------------------------------------------------------------
    | Update Currency Configuration
    |--------------------------------------------------------------------------
    */

    public function update(
        User $administrator,
        Currency $currency,
        array $data
    ): Currency {
        $this->permissions->authorize(
            $administrator,
            'international.currencies.manage'
        );

        $validated = Validator::make($data, [
            'name' => [
                'sometimes',
                'required',
                'string',
                'max:100',
            ],

            'symbol' => [
                'sometimes',
                'required',
                'string',
                'max:20',
            ],

            'locale' => [
                'sometimes',
                'nullable',
                'string',
                'max:20',
            ],

            'is_active' => [
                'sometimes',
                'required',
                'boolean',
            ],

            'payments_enabled' => [
                'sometimes',
                'required',
                'boolean',
            ],

            'automatic_conversion_enabled' => [
                'sometimes',
                'required',
                'boolean',
            ],

            'sort_order' => [
                'sometimes',
                'integer',
                'min:0',
                'max:100000',
            ],

            'reason' => [
                'required',
                'string',
                'min:5',
                'max:1000',
            ],
        ])->validate();

        $reason = trim($validated['reason']);

        unset($validated['reason']);

        return DB::transaction(function () use (
            $administrator,
            $currency,
            $validated,
            $reason
        ) {
            $record = Currency::query()
                ->lockForUpdate()
                ->findOrFail($currency->id);

            $before = $this->audit->snapshot($record);

            $record->fill($validated);

            $this->validateConfiguration(
                $record,
                $before
            );

            if (!$record->isDirty()) {
                return $record;
            }

            $record->save();

            $record->refresh();

            $this->audit->record(
                administrator: $administrator,

                action: 'international.currency.updated',

                record: $record,

                before: $before,

                reason: $reason
            );

            return $record;

        }, 3);
    }

    /*
    |--------------------------------------------------------------------------
    | Validate Currency Configuration
    |--------------------------------------------------------------------------
    */

    private function validateConfiguration(
        Currency $currency,
        array $before
    ): void {
        $defaultCurrency = strtoupper(
            config('currencies.default', 'GBP')
        );

        $reportingCurrency = strtoupper(
            config('currencies.reporting_currency', 'GBP')
        );

        $fallbackCurrency = strtoupper(
            config(
                'currencies.resolution.fallback_currency',
                'GBP'
            )
        );

        /*
         * Protect essential platform currencies.
         */

        if (
            !$currency->is_active
            && in_array(
                $currency->code,
                [
                    $defaultCurrency,
                    $reportingCurrency,
                    $fallbackCurrency,
                ],
                true
            )
        ) {
            throw ValidationException::withMessages([
                'is_active' =>
                    'Default, reporting and fallback currencies cannot be deactivated.',
            ]);
        }

        /*
         * Inactive currencies cannot support
         * payments or automatic conversion.
         */

        if (
            !$currency->is_active
            && (
                $currency->payments_enabled
                || $currency->automatic_conversion_enabled
            )
        ) {
            throw ValidationException::withMessages([
                'is_active' =>
                    'Disable payments and automatic conversion before deactivating this currency.',
            ]);
        }

        /*
         * Protect countries currently using
         * this currency.
         */

        if (
            !$currency->is_active
            && Country::query()
                ->where('currency_id', $currency->id)
                ->where('is_active', true)
                ->exists()
        ) {
            throw ValidationException::withMessages([
                'is_active' =>
                    'This currency is assigned to active countries.',
            ]);
        }

        /*
         * Prevent unsupported payment activation.
         */

        if (
            $currency->payments_enabled
            && !$before['payments_enabled']
        ) {
            if (!config(
                'international.management.allow_payment_activation',
                false
            )) {
                throw ValidationException::withMessages([
                    'payments_enabled' =>
                        'International payment activation is currently restricted.',
                ]);
            }

            $supported = array_map(
                'strtoupper',
                config('currencies.payment_currencies', [])
            );

            if (!in_array(
                $currency->code,
                $supported,
                true
            )) {
                throw ValidationException::withMessages([
                    'payments_enabled' =>
                        'This currency has not been approved for payment processing.',
                ]);
            }
        }

        /*
         * Prevent disabling payments while
         * countries depend on this currency.
         */

        if (
            !$currency->payments_enabled
            && $before['payments_enabled']
            && Country::query()
                ->where('currency_id', $currency->id)
                ->where('payments_enabled', true)
                ->exists()
        ) {
            throw ValidationException::withMessages([
                'payments_enabled' =>
                    'Disable payments for dependent countries first.',
            ]);
        }

        /*
         * Automatic conversion safety.
         */

        if (
            $currency->automatic_conversion_enabled
            && !$before['automatic_conversion_enabled']
            && !config(
                'currencies.exchange_rates.enabled',
                false
            )
        ) {
            throw ValidationException::withMessages([
                'automatic_conversion_enabled' =>
                    'The platform exchange rate service is currently disabled.',
            ]);
        }
    }
}