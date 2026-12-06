<?php

namespace App\Http\Requests\MarketplaceManagement;

use Illuminate\Foundation\Http\FormRequest;

class UpdateMerchantRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->isAdmin() === true;
    }

    protected function prepareForValidation(): void
    {
        $fields = [
            'legal_business_name',
            'business_registration_number',
            'business_email',
            'business_phone',
            'country_code',
        ];

        $normalised = [];

        foreach ($fields as $field) {

            if (
                $this->has($field) &&
                is_string($this->input($field))
            ) {
                $value = trim($this->input($field));

                if ($field === 'country_code') {
                    $value = strtoupper($value);
                }

                $normalised[$field] =
                    $value === '' ? null : $value;
            }
        }

        $this->merge($normalised);
    }

    public function rules(): array
    {
        return [

            'legal_business_name' => [
                'sometimes',
                'nullable',
                'string',
                'min:2',
                'max:255',
            ],

            'business_registration_number' => [
                'sometimes',
                'nullable',
                'string',
                'max:100',
            ],

            'business_email' => [
                'sometimes',
                'nullable',
                'email:rfc',
                'max:255',
            ],

            'business_phone' => [
                'sometimes',
                'nullable',
                'string',
                'max:50',
                'regex:/^[0-9+().\s\-]+$/',
            ],

            'country_code' => [
                'sometimes',
                'nullable',
                'string',
                'size:2',
                'regex:/^[A-Z]{2}$/',
            ],

            /*
            |--------------------------------------------------------------------------
            | Protected Identity Fields
            |--------------------------------------------------------------------------
            */

            'id' => ['prohibited'],
            'user_id' => ['prohibited'],
            'store_id' => ['prohibited'],
            'merchant_reference' => ['prohibited'],

            'name' => ['prohibited'],
            'email' => ['prohibited'],
            'phone' => ['prohibited'],
            'password' => ['prohibited'],
            'role' => ['prohibited'],
            'email_verified_at' => ['prohibited'],

            /*
            |--------------------------------------------------------------------------
            | Protected Governance Fields
            |--------------------------------------------------------------------------
            */

            'status' => ['prohibited'],
            'verification_status' => ['prohibited'],
            'verified_at' => ['prohibited'],
            'verified_by' => ['prohibited'],
            'suspended_at' => ['prohibited'],
            'suspended_by' => ['prohibited'],
            'suspension_reason' => ['prohibited'],
            'reactivated_at' => ['prohibited'],
            'reactivated_by' => ['prohibited'],
            'status_version' => ['prohibited'],
            'verification_version' => ['prohibited'],

            /*
            |--------------------------------------------------------------------------
            | Protected Financial Fields
            |--------------------------------------------------------------------------
            */

            'stripe_account_id' => ['prohibited'],
            'charges_enabled' => ['prohibited'],
            'payouts_enabled' => ['prohibited'],
            'details_submitted' => ['prohibited'],
            'currency' => ['prohibited'],

        ];
    }
}
