<?php

namespace App\Http\Requests\MarketplaceManagement;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class MerchantIndexRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->isAdmin() === true;
    }

    protected function prepareForValidation(): void
    {
        if (is_string($this->input('search'))) {
            $this->merge([
                'search' => trim($this->input('search')),
            ]);
        }
    }

    public function rules(): array
    {
        return [

            'search' => [
                'nullable',
                'string',
                'max:150',
            ],

            'status' => [
                'nullable',
                Rule::in([
                    'pending',
                    'active',
                    'suspended',
                    'rejected',
                ]),
            ],

            'merchant_status' => [
                'nullable',
                Rule::in([
                    'active',
                    'suspended',
                    'not_initialised',
                ]),
            ],

            'verification_status' => [
                'nullable',
                Rule::in([
                    'unverified',
                    'pending',
                    'verified',
                    'rejected',
                    'not_initialised',
                ]),
            ],

            'business_category_id' => [
                'nullable',
                'integer',
                'min:1',
                'exists:business_categories,id',
            ],

            'email_verification' => [
                'nullable',
                Rule::in([
                    'verified',
                    'unverified',
                ]),
            ],

            'payment_status' => [
                'nullable',
                Rule::in([
                    'enabled',
                    'disabled',
                    'not_configured',
                ]),
            ],

            'payout_status' => [
                'nullable',
                Rule::in([
                    'enabled',
                    'disabled',
                    'not_configured',
                ]),
            ],

            'date_from' => [
                'nullable',
                'date_format:Y-m-d',
            ],

            'date_to' => [
                'nullable',
                'date_format:Y-m-d',

                Rule::when(
                    $this->filled('date_from'),
                    ['after_or_equal:date_from']
                ),
            ],

            'sort_by' => [
                'nullable',
                Rule::in([
                    'id',
                    'name',
                    'email',
                    'business_name',
                    'status',
                    'created_at',
                ]),
            ],

            'sort_direction' => [
                'nullable',
                Rule::in(['asc', 'desc']),
            ],

            'page' => [
                'nullable',
                'integer',
                'min:1',
            ],

            'per_page' => [
                'nullable',
                'integer',
                'min:1',
                'max:100',
            ],

        ];
    }
}
