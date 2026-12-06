<?php

namespace App\Http\Requests\MarketplaceManagement;

use Illuminate\Foundation\Http\FormRequest;

class UpdateStorefrontRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->isAdmin() === true;
    }

    public function rules(): array
    {
        return [
            'tagline' => [
                'sometimes',
                'nullable',
                'string',
                'max:255',
            ],

            'accent' => [
                'sometimes',
                'required',
                'regex:/^#[0-9a-fA-F]{6}$/',
            ],

            'user_id' => ['prohibited'],

            'brand_id' => ['prohibited'],

            'business_category_id' => ['prohibited'],

            'name' => ['prohibited'],

            'slug' => ['prohibited'],

            'type' => ['prohibited'],

            'status' => ['prohibited'],

            'is_main' => ['prohibited'],

            'logo' => ['prohibited'],

            'approved_by' => ['prohibited'],

            'status_version' => ['prohibited'],
        ];
    }
}
