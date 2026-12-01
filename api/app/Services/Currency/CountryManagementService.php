<?php

namespace App\Services\Currency;

use App\Models\User;
use App\Models\Country;
use App\Models\Currency;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;

class CountryManagementService
{
    public function __construct(
        private readonly InternationalPermissionService $permissions,
        private readonly InternationalAuditService $audit
    ) {
    }

    /*
    |--------------------------------------------------------------------------
    | Update Country Configuration
    |--------------------------------------------------------------------------
    */

    public function update(
        User $administrator,
        Country $country,
        array $data
    ): Country {
        $this->permissions->authorize(
            $administrator,
            'international.countries.manage'
        );

        $validated = Validator::make($data, [
            'name' => [
                'sometimes',
                'required',
                'string',
                'max:150',
            ],

            'currency_id' => [
                'sometimes',
                'required',
                'integer',
                'exists:currencies,id',
            ],

            'region' => [
                'sometimes',
                'nullable',
                'string',
                'max:100',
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

            'registration_enabled' => [
                'sometimes',
                'required',
                'boolean',
            ],

            'payments_enabled' => [
                'sometimes',
                'required',
                'boolean',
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
            $country,
            $validated,
            $reason
        ) {
            /*
             * Lock currency records before the
             * country record to coordinate updates.
             */

            $currencyIds = array_unique([
                (int) $country->currency_id,

                (int) (
                    $validated['currency_id']
                    ?? $country->currency_id
                ),
            ]);

            $currencies = Currency::query()
                ->whereIn('id', $currencyIds)
                ->orderBy('id')
                ->lockForUpdate()
                ->get()
                ->keyBy('id');

            $record = Country::query()
                ->lockForUpdate()
                ->findOrFail($country->id);

            if (
                (int) $record->currency_id
                !== (int) $country->currency_id
            ) {
                throw ValidationException::withMessages([
                    'currency_id' =>
                        'The country configuration has changed. Refresh and try again.',
                ]);
            }

            $before = $this->audit->snapshot($record);

            $record->fill($validated);

            $currency = $currencies->get(
                $record->currency_id
            );

            if (!$currency) {
                throw ValidationException::withMessages([
                    'currency_id' =>
                        'The selected currency is unavailable.',
                ]);
            }

            $this->validateConfiguration(
                $record,
                $currency,
                $before
            );

            if (!$record->isDirty()) {
                return $record->load('currency');
            }

            $record->save();

            $record->refresh();

            $this->audit->record(
                administrator: $administrator,

                action: 'international.country.updated',

                record: $record,

                before: $before,

                reason: $reason
            );

            return $record->load('currency');

        }, 3);
    }

    /*
    |--------------------------------------------------------------------------
    | Validate Country Configuration
    |--------------------------------------------------------------------------
    */

    private function validateConfiguration(
        Country $country,
        Currency $currency,
        array $before
    ): void {
        /*
         * Active countries require active currencies.
         */

        if (
            $country->is_active
            && !$currency->is_active
        ) {
            throw ValidationException::withMessages([
                'currency_id' =>
                    'An active country must use an active currency.',
            ]);
        }

        /*
         * Inactive countries cannot accept
         * registrations or payments.
         */

        if (
            !$country->is_active
            && (
                $country->registration_enabled
                || $country->payments_enabled
            )
        ) {
            throw ValidationException::withMessages([
                'is_active' =>
                    'Disable registration and payments before deactivating this country.',
            ]);
        }

        /*
         * Restrict new registration markets.
         */

        if (
            $country->registration_enabled
            && !$before['registration_enabled']
            && !config(
                'international.management.allow_registration_activation',
                false
            )
        ) {
            throw ValidationException::withMessages([
                'registration_enabled' =>
                    'New international registration markets are currently restricted.',
            ]);
        }

        /*
         * Validate payment availability.
         */

        if (
            $country->payments_enabled
            && !$currency->supportsPayments()
        ) {
            throw ValidationException::withMessages([
                'payments_enabled' =>
                    'The assigned currency does not support payments.',
            ]);
        }

        if (
            $country->payments_enabled
            && !$before['payments_enabled']
            && !config(
                'international.management.allow_payment_activation',
                false
            )
        ) {
            throw ValidationException::withMessages([
                'payments_enabled' =>
                    'International payment activation is currently restricted.',
            ]);
        }

        /*
         * Prevent changing the currency of an
         * existing payment-enabled market.
         */

        if (
            (int) $before['currency_id']
                !== (int) $country->currency_id

            && (
                $before['payments_enabled']
                || $country->payments_enabled
            )
        ) {
            throw ValidationException::withMessages([
                'currency_id' =>
                    'Disable country payments before changing its assigned currency.',
            ]);
        }
    }
}