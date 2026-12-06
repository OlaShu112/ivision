<?php

namespace App\Http\Requests\MarketplaceManagement;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class CreateStorefrontRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->isAdmin() === true;
    }

    protected function prepareForValidation(): void
    {
        if (is_string($this->input('name'))) {

            $this->merge([
                'name' => trim($this->input('name')),
            ]);
        }
    }

    public function rules(): array
    {
        return [
            'user_id' => [
                'required',
                'integer',

                Rule::exists('users', 'id')
                    ->where('role', 'customer'),

                Rule::unique('stores', 'user_id'),
            ],

            'name' => [
                'required',
                'string',
                'min:2',
                'max:120',
                'unique:stores,name',
                'unique:brands,name',
            ],

            'business_category_id' => [
                'required',
                'integer',

                Rule::exists(
                    'business_categories',
                    'id'
                )->where('is_active', true),
            ],

            'tagline' => [
                'nullable',
                'string',
                'max:255',
            ],

            'accent' => [
                'nullable',
                'regex:/^#[0-9a-fA-F]{6}$/',
            ],

            'payment_mode' => [
                'required',

                Rule::in([
                    'platform',
                    'independent',
                    'not_configured',
                ]),
            ],

            'status' => ['prohibited'],

            'is_main' => ['prohibited'],

            'slug' => ['prohibited'],

            'brand_id' => ['prohibited'],

            'type' => ['prohibited'],

            'logo' => ['prohibited'],

            'approved_at' => ['prohibited'],

            'approved_by' => ['prohibited'],

            'status_version' => ['prohibited'],

            'checkout_enabled' => ['prohibited'],
        ];
    }
}
